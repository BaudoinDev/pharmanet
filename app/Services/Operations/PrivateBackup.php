<?php

namespace App\Services\Operations;

use Illuminate\Support\Facades\DB;
use Pdo\Mysql;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class PrivateBackup
{
    public function create(): array
    {
        if (app()->environment('production') && ! app()->isDownForMaintenance()) {
            throw new RuntimeException('Activer la maintenance et arrêter les tâches qui écrivent avant la sauvegarde de production.');
        }

        $documents = config('filesystems.disks.private_documents');
        if (($documents['driver'] ?? null) !== 'local' || ($documents['visibility'] ?? null) !== 'private' || ! empty($documents['serve'])) {
            throw new RuntimeException('Un disque local privé est requis pour sauvegarder les documents.');
        }
        $source = $this->canonical($documents['root'] ?? '');
        $root = $this->canonical(config('backup.directory', ''));
        foreach ([public_path(), storage_path('app/public')] as $public) {
            if ($this->within($root, $this->canonical($public)) || $this->within($source, $this->canonical($public))) {
                throw new RuntimeException('La sauvegarde et les documents doivent rester hors des répertoires publics.');
            }
        }
        if ($this->within($root, $source) || $this->within($source, $root)) {
            throw new RuntimeException('La sauvegarde et le stockage des documents doivent être distincts.');
        }
        if ($this->within($root, $this->canonical(base_path())) && ! $this->within($root, $this->canonical(storage_path('app/backups')))) {
            throw new RuntimeException('Dans le projet, utiliser uniquement storage/app/backups pour les sauvegardes.');
        }
        if (! is_dir($source) || ! is_readable($source)) {
            throw new RuntimeException('Le répertoire des documents privés doit exister et être lisible.');
        }

        $this->directory($root);
        $name = 'pharmanet-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(8));
        $partial = $root.'/.partial-'.$name;
        $complete = $root.'/'.$name;
        $this->directory($partial);
        try {
            $connection = DB::connection();
            $driver = $connection->getDriverName();
            if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
                throw new RuntimeException('Seuls SQLite, MySQL et MariaDB sont pris en charge.');
            }
            $database = $driver === 'sqlite' ? 'database.sqlite' : 'database.sql';
            $this->snapshot($driver, $partial.'/'.$database);
            $files = [$database => $this->fingerprint($partial.'/'.$database)];
            $this->directory($partial.'/documents');
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isLink() || ! $file->isFile()) {
                    throw new RuntimeException('Un lien ou fichier spécial empêche la sauvegarde des documents.');
                }
                $relative = 'documents/'.str_replace('\\', '/', substr($file->getPathname(), strlen($source) + 1));
                $this->validRelative($relative);
                $target = $partial.'/'.$relative;
                $this->directory(dirname($target));
                $before = $this->fingerprint($file->getPathname());
                if (! copy($file->getPathname(), $target)) {
                    throw new RuntimeException('Copie des documents impossible.');
                }
                $this->privateFile($target);
                $copied = $this->fingerprint($target);
                if ($before !== $copied || $before !== $this->fingerprint($file->getPathname())) {
                    throw new RuntimeException('Un document a changé pendant la sauvegarde. Recommencer sans écritures concurrentes.');
                }
                $files[$relative] = $copied;
            }
            ksort($files);
            $manifest = ['format' => 1, 'created_at' => gmdate(DATE_ATOM), 'driver' => $driver,
                'maintenance' => app()->isDownForMaintenance(), 'files' => $files];
            $this->write($partial.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
            $this->verify($partial);
            if (! rename($partial, $complete)) {
                throw new RuntimeException('Finalisation de la sauvegarde impossible.');
            }

            return ['path' => $complete, 'driver' => $driver, 'documents' => count($files) - 1,
                'maintenance' => $manifest['maintenance'], 'manifest_sha256' => hash_file('sha256', $complete.'/manifest.json')];
        } catch (Throwable $exception) {
            // Keep an incomplete copy private for diagnosis; never report it as a backup.
            throw new RuntimeException('Sauvegarde incomplète : aucun lot finalisé. Vérifier le stockage, le client SQL et les écritures concurrentes.', 0, $exception);
        }
    }

    public function verify(string $directory): array
    {
        if (is_link($directory) || ! is_dir($directory)) {
            throw new RuntimeException('Répertoire de sauvegarde absent ou invalide.');
        }
        $root = $this->canonical($directory);
        $manifestPath = $root.'/manifest.json';
        if (is_link($manifestPath) || ! is_file($manifestPath) || filesize($manifestPath) > 16777216) {
            throw new RuntimeException('Manifeste absent ou invalide.');
        }
        $manifest = json_decode(file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['format'] ?? null) !== 1 || ! in_array($manifest['driver'] ?? null, ['sqlite', 'mysql', 'mariadb'], true) || ! is_array($manifest['files'] ?? null)) {
            throw new RuntimeException('Format de sauvegarde non reconnu.');
        }
        $database = $manifest['driver'] === 'sqlite' ? 'database.sqlite' : 'database.sql';
        if (! isset($manifest['files'][$database])) {
            throw new RuntimeException('Base absente du manifeste.');
        }
        foreach ($manifest['files'] as $relative => $expected) {
            if (! is_string($relative)) {
                throw new RuntimeException('Entrée de manifeste invalide.');
            }
            $this->validRelative($relative);
            if ($relative !== $database && ! str_starts_with($relative, 'documents/')) {
                throw new RuntimeException('Fichier non reconnu dans le manifeste.');
            }
            $path = $root.'/'.$relative;
            if (! $this->within($this->canonical($path), $root) || is_link($path) || ! is_file($path)) {
                throw new RuntimeException('Un fichier est absent ou sort du lot de sauvegarde.');
            }
            if (! is_array($expected) || ! is_int($expected['bytes'] ?? null) || ! is_string($expected['sha256'] ?? null) || ! preg_match('/\A[a-f0-9]{64}\z/', $expected['sha256'])) {
                throw new RuntimeException('Empreinte de manifeste invalide.');
            }
            if ($this->fingerprint($path) !== ['bytes' => $expected['bytes'], 'sha256' => $expected['sha256']]) {
                throw new RuntimeException('Un fichier manque ou son empreinte ne correspond plus au manifeste.');
            }
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $file) {
            if ($file->isLink() || (! $file->isDir() && ! $file->isFile())) {
                throw new RuntimeException('Les liens et fichiers spéciaux sont interdits dans une sauvegarde.');
            }
            if ($file->isFile()) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                if ($relative !== 'manifest.json' && ! isset($manifest['files'][$relative])) {
                    throw new RuntimeException('La sauvegarde contient un fichier non déclaré.');
                }
            }
        }
        if ($manifest['files'][$database]['bytes'] === 0) {
            throw new RuntimeException('La sauvegarde de base est vide.');
        }
        if ($manifest['driver'] === 'sqlite') {
            $uriPath = str_replace(['%', '?', '#'], ['%25', '%3F', '%23'], $root.'/'.$database);
            $pdo = new \PDO('sqlite:file:'.$uriPath.'?mode=ro');
            if ($pdo->query('PRAGMA integrity_check')->fetchColumn() !== 'ok' || $pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
                throw new RuntimeException('La copie SQLite présente une incohérence.');
            }
        }

        return ['driver' => $manifest['driver'], 'documents' => count($manifest['files']) - 1,
            'maintenance' => $manifest['maintenance'] ?? false, 'manifest_sha256' => hash_file('sha256', $manifestPath)];
    }

    private function snapshot(string $driver, string $target): void
    {
        if ($driver === 'sqlite') {
            if (DB::connection()->transactionLevel() !== 0) {
                throw new RuntimeException('La copie SQLite exige une connexion hors transaction.');
            }
            DB::connection()->getPdo()->exec('VACUUM INTO '.DB::connection()->getPdo()->quote($target));
            $this->privateFile($target);

            return;
        }
        $config = DB::connection()->getConfig();
        $ini = dirname($target).'/.mysql-client-'.bin2hex(random_bytes(8)).'.cnf';
        $escape = static fn ($value) => '"'.str_replace(['\\', '"', "\n", "\r", "\0"], ['\\\\', '\\"', '\\n', '\\r', ''], (string) $value).'"';
        $contents = "[client]\n";
        foreach (['host' => 'host', 'port' => 'port', 'user' => 'username', 'password' => 'password', 'socket' => 'unix_socket'] as $option => $key) {
            if (isset($config[$key]) && $config[$key] !== '') {
                $contents .= $option.'='.$escape($config[$key])."\n";
            }
        }
        $caOption = PHP_VERSION_ID >= 80500 ? Mysql::ATTR_SSL_CA : \PDO::MYSQL_ATTR_SSL_CA;
        if (! empty($config['options'][$caOption])) {
            $contents .= 'ssl-ca='.$escape($config['options'][$caOption])."\n";
        }
        try {
            $this->write($ini, $contents);
            // Argument arrays avoid shell interpolation; the password exists only in a private temporary file.
            $process = new Process([(string) config('backup.mysqldump'), '--defaults-extra-file='.$ini,
                '--single-transaction', '--skip-lock-tables', '--hex-blob', '--routines', '--events', '--triggers',
                '--no-tablespaces', '--default-character-set=utf8mb4', '--result-file='.$target, '--', (string) $config['database']], null, ['MYSQL_PWD' => false]);
            $process->setTimeout((float) config('backup.timeout', 600));
            $process->disableOutput();
            $process->run();
            if (! $process->isSuccessful() || ! is_file($target) || filesize($target) === 0) {
                throw new RuntimeException('Export SQL impossible.');
            }
            $this->privateFile($target);
        } finally {
            if (is_file($ini)) {
                unlink($ini);
            }
        }
    }

    private function fingerprint(string $path): array
    {
        clearstatcache(true, $path);
        $bytes = filesize($path);
        $hash = hash_file('sha256', $path);
        if ($bytes === false || $hash === false) {
            throw new RuntimeException('Lecture du fichier impossible.');
        }

        return ['bytes' => $bytes, 'sha256' => $hash];
    }

    private function validRelative(string $path): void
    {
        if ($path === '' || str_contains($path, '\\') || str_contains($path, "\0") || str_contains($path, ':') || str_starts_with($path, '/') || preg_match('~(?:^|/)\.{1,2}(?:/|$)|//~', $path)) {
            throw new RuntimeException('Chemin de sauvegarde invalide.');
        }
    }

    private function canonical(string $path): string
    {
        if ($path === '' || str_contains($path, "\0") || (! str_starts_with($path, '/') && ! preg_match('~\A[A-Za-z]:[\\\\/]~', $path))) {
            throw new RuntimeException('Un chemin absolu est requis pour le stockage.');
        }
        $path = str_replace('\\', '/', $path);
        $suffix = [];
        while (! file_exists($path) && ! is_link($path)) {
            $part = basename($path);
            if ($part === '.' || $part === '..' || $part === '') {
                throw new RuntimeException('Chemin de stockage invalide.');
            }
            array_unshift($suffix, $part);
            $path = dirname($path);
        }
        $resolved = realpath($path);
        if ($resolved === false) {
            throw new RuntimeException('Chemin de stockage inaccessible.');
        }

        return rtrim(str_replace('\\', '/', $resolved), '/').($suffix ? '/'.implode('/', $suffix) : '');
    }

    private function within(string $path, string $root): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $path = strtolower($path);
            $root = strtolower($root);
        }

        return $path === $root || str_starts_with($path, $root.'/');
    }

    private function directory(string $path): void
    {
        $exists = is_dir($path);
        if (! $exists && ! mkdir($path, 0700, true) && ! is_dir($path)) {
            throw new RuntimeException('Création du répertoire privé impossible.');
        }
        if (PHP_OS_FAMILY !== 'Windows' && $exists && (fileperms($path) & 0077) !== 0) {
            throw new RuntimeException('Le répertoire existant doit être privé. Ajuster ses permissions avant la sauvegarde.');
        }
        if (PHP_OS_FAMILY !== 'Windows' && ! $exists && ! chmod($path, 0700)) {
            throw new RuntimeException('Permissions privées du répertoire indisponibles.');
        }
    }

    private function write(string $path, string $contents): void
    {
        $handle = fopen($path, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Création du fichier privé impossible.');
        }
        try {
            $this->privateFile($path);
            if (fwrite($handle, $contents) !== strlen($contents)) {
                throw new RuntimeException('Écriture du fichier privé incomplète.');
            }
        } finally {
            fclose($handle);
        }
    }

    private function privateFile(string $path): void
    {
        if (PHP_OS_FAMILY !== 'Windows' && ! chmod($path, 0600)) {
            throw new RuntimeException('Permissions privées du fichier indisponibles.');
        }
    }
}
