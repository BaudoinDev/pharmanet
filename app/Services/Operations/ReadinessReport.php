<?php

namespace App\Services\Operations;

use App\Models\Ordonnance;
use App\Models\Pharmacie;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReadinessReport
{
    public function collect(bool $production): array
    {
        $checks = [];
        $add = function (string $name, string $status, string $message) use (&$checks): void {
            $checks[] = compact('name', 'status', 'message');
        };
        $dbReady = false;
        try {
            DB::select('SELECT 1');
            $dbReady = true;
            $add('database', 'ok', 'Connexion à la base disponible.');
        } catch (\Throwable) {
            $add('database', 'error', 'Connexion à la base indisponible. Vérifier la configuration.');
        }
        $migrated = false;
        if ($dbReady) {
            try {
                $migrator = app('migrator');
                $repository = $migrator->getRepository();
                $pending = $repository->repositoryExists() ? count(array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $repository->getRan())) : null;
                $migrated = $pending === 0;
                $add('migrations', $migrated ? 'ok' : 'error', $pending === null ? 'Table des migrations absente.' : $pending.' migration(s) en attente.');
            } catch (\Throwable) {
                $add('migrations', 'error', 'État des migrations indisponible.');
            }
        }
        if ($migrated) {
            try {
                $inventory = $this->documents();
                $healthy = ! $inventory['missing'] && ! $inventory['public'] && ! $inventory['invalid'];
                $add('documents', $healthy ? 'ok' : 'error', $inventory['missing'].' référence(s) absente(s), '.$inventory['public'].' fichier(s) public(s), '.$inventory['invalid'].' chemin(s) invalide(s).');
            } catch (\Throwable) {
                $add('documents', 'error', 'Inventaire des documents indisponible.');
            }
        }
        $disk = config('filesystems.disks.private_documents', []);
        $privateRoot = $this->normalizedPath($disk['root'] ?? '');
        $publicRoots = [$this->normalizedPath(public_path()), $this->normalizedPath(storage_path('app/public'))];
        $isPrivate = ($disk['driver'] ?? null) === 'local' && ($disk['visibility'] ?? null) === 'private' && empty($disk['serve']) && $privateRoot !== '';
        foreach ($publicRoots as $publicRoot) {
            if ($privateRoot === $publicRoot || str_starts_with($privateRoot, $publicRoot.'/')) {
                $isPrivate = false;
            }
        }
        $add('private_storage', $isPrivate ? 'ok' : 'error', $isPrivate ? 'Stockage privé configuré hors des répertoires publics.' : 'La configuration des documents ne garantit pas un stockage privé.');

        $hasKey = is_string(config('app.key')) && trim(config('app.key')) !== '';
        $appSafe = $hasKey && (! $production || (config('app.env') === 'production' && ! config('app.debug') && parse_url(config('app.url'), PHP_URL_SCHEME) === 'https' && config('session.secure') === true));
        $add('application', $appSafe ? 'ok' : 'error', $appSafe ? 'Configuration applicative conforme au mode demandé.' : 'Vérifier la clé applicative, le mode production, le debug, HTTPS et les cookies sécurisés.');

        $configured = true;
        foreach (['public_key', 'private_key', 'secret_key', 'webhook_secret'] as $key) {
            if (! is_string(config('services.kkiapay.'.$key)) || trim(config('services.kkiapay.'.$key)) === '') {
                $configured = false;
            }
        }
        $live = ! config('services.kkiapay.sandbox');
        $paymentsReady = $configured && (! $production || $live);
        $add('payments', $paymentsReady ? 'ok' : ($production ? 'error' : 'warning'), $paymentsReady ? 'Configuration de paiement présente. Une recette réelle reste nécessaire.' : 'Paiement non prêt pour le mode demandé : clés ou mode sandbox à vérifier.');

        try {
            $lastRun = Cache::get(SchedulerHeartbeat::KEY);
            $age = is_int($lastRun) ? now()->timestamp - $lastRun : null;
            $persistentCache = ! in_array(config('cache.default'), ['array', 'null'], true);
            $fresh = $persistentCache && $age !== null && $age >= 0 && $age <= 180;
            $add('scheduler', $fresh ? 'ok' : ($production ? 'error' : 'warning'), $fresh ? 'Passage du planificateur observé depuis moins de trois minutes.' : 'Aucun passage récent vérifiable : démarrer le planificateur et utiliser un cache persistant.');
        } catch (\Throwable) {
            $add('scheduler', 'error', 'Cache ou signal du planificateur indisponible.');
        }
        if ($production) {
            $mailReady = ! in_array(config('mail.default'), ['array', 'log', null], true);
            $add('mail', $mailReady ? 'ok' : 'error', $mailReady ? 'Transport de courrier configuré ; vérifier sa délivrabilité séparément.' : 'Configurer un transport de courrier pour les messages de compte.');
        }
        $assetsReady = ! $production && is_file(public_path('hot'));
        if (! $assetsReady) {
            try {
                $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
                $assetsReady = true;
                foreach (['resources/css/app.css', 'resources/js/app.js', 'resources/css/pharmanet.css', 'resources/js/pharmanet.js'] as $entry) {
                    $file = $manifest[$entry]['file'] ?? null;
                    if (! is_string($file) || str_contains($file, '..') || ! is_file(public_path('build/'.$file))) {
                        $assetsReady = false;
                    }
                }
            } catch (\Throwable) {
                $assetsReady = false;
            }
        }
        if ($production && is_file(public_path('hot'))) {
            $assetsReady = false;
        }
        $add('assets', $assetsReady ? 'ok' : 'error', $assetsReady ? 'Entrées frontend disponibles pour le mode demandé.' : 'Compiler le frontend et supprimer le marqueur Vite de développement avant production.');

        $statuses = array_column($checks, 'status');

        return ['status' => in_array('error', $statuses, true) ? 'error' : (in_array('warning', $statuses, true) ? 'warning' : 'ok'), 'checks' => $checks];
    }

    private function documents(): array
    {
        $counts = ['missing' => 0, 'invalid' => 0, 'public' => 0];
        $private = Storage::disk('private_documents');
        $inspect = function ($path, string $prefix) use (&$counts, $private): void {
            if (! is_string($path) || ! str_starts_with($path, $prefix) || str_contains($path, '..') || str_contains($path, '\\')) {
                $counts['invalid']++;

                return;
            }
            if (! $private->exists($path)) {
                $counts['missing']++;
            }
        };
        Ordonnance::select('id', 'fichier_path')->chunkById(200, function ($rows) use ($inspect) {
            foreach ($rows as $row) {
                $inspect($row->fichier_path, 'ordonnances/');
            }
        });
        Pharmacie::select('id', 'documents')->chunkById(200, function ($rows) use ($inspect, &$counts) {
            foreach ($rows as $row) {
                if ($row->documents !== null && ! is_array($row->documents)) {
                    $counts['invalid']++;

                    continue;
                }
                foreach (($row->documents ?? []) as $path) {
                    $inspect($path, 'documents/');
                }
            }
        });
        foreach (['ordonnances', 'documents'] as $prefix) {
            $counts['public'] += count(Storage::disk('public')->allFiles($prefix));
        }

        return $counts;
    }

    private function normalizedPath(string $path): string
    {
        if ($path === '') {
            return '';
        }

        return rtrim(strtolower(str_replace('\\', '/', realpath($path) ?: $path)), '/');
    }
}
