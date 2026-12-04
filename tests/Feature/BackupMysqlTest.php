<?php

namespace Tests\Feature;

use App\Services\Operations\PrivateBackup;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\TestDatabaseGuard;
use Tests\TestCase;

class BackupMysqlTest extends TestCase
{
    public function test_mysql_snapshot_restores_in_an_independent_test_database(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Restauration SQL couverte par le job MySQL de la CI.');
        }
        TestDatabaseGuard::assertSafe($connection->getConfig(), app()->environment(), getenv('PHARMANET_TEST_MYSQL') === '1');
        // No transaction: a second SQL client must see committed fixture data.
        $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
        RefreshDatabaseState::$migrated = false;
        DB::statement('CREATE TABLE backup_recovery_fixture (id INT PRIMARY KEY, value VARCHAR(100) NOT NULL) ENGINE=InnoDB');
        DB::table('backup_recovery_fixture')->insert(['id' => 1, 'value' => 'confirmed-test-value']);
        $root = str_replace('\\', '/', sys_get_temp_dir()).'/pharmanet-mysql-backup-test-'.Str::random(16);
        File::ensureDirectoryExists($root.'/documents');
        config(['backup.directory' => $root.'/backups', 'filesystems.disks.private_documents' => [
            'driver' => 'local', 'root' => $root.'/documents', 'visibility' => 'private',
        ]]);
        $target = 'pharmanet_test_'.bin2hex(random_bytes(12));
        $created = false;
        $input = null;
        try {
            $result = app(PrivateBackup::class)->create();
            $this->assertSame('mysql', app(PrivateBackup::class)->verify($result['path'])['driver']);
            $this->assertMatchesRegularExpression('/\Apharmanet_test_[a-f0-9]{24}\z/', $target);
            $this->assertNotSame($connection->getDatabaseName(), $target);
            $connection->statement('CREATE DATABASE `'.$target.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $created = true;
            $config = $connection->getConfig();
            $escape = static fn ($value) => '"'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], (string) $value).'"';
            $ini = "[client]\n";
            foreach (['host' => 'host', 'port' => 'port', 'user' => 'username', 'password' => 'password'] as $option => $key) {
                $ini .= $option.'='.$escape($config[$key])."\n";
            }
            $iniPath = $root.'/restore-client.cnf';
            File::put($iniPath, $ini);
            if (PHP_OS_FAMILY !== 'Windows') {
                chmod($iniPath, 0600);
            }
            $input = fopen($result['path'].'/database.sql', 'rb');
            $process = new Process([getenv('PHARMANET_MYSQL') ?: 'mysql', '--defaults-extra-file='.$iniPath, '--database='.$target], null, ['MYSQL_PWD' => false]);
            $process->setInput($input)->setTimeout(120);
            $process->disableOutput();
            $process->run();
            $this->assertTrue($process->isSuccessful(), 'Isolated test import failed.');
            $this->assertSame('confirmed-test-value', $connection->selectOne('SELECT value FROM `'.$target.'`.backup_recovery_fixture WHERE id = 1')->value);
            $this->assertSame('confirmed-test-value', DB::table('backup_recovery_fixture')->value('value'));
            $sourceTables = $connection->select('SHOW TABLES');
            $restoredTables = $connection->select('SHOW TABLES FROM `'.$target.'`');
            $this->assertCount(count($sourceTables), $restoredTables);
        } finally {
            if (is_resource($input)) {
                fclose($input);
            }
            if ($created && preg_match('/\Apharmanet_test_[a-f0-9]{24}\z/', $target) && $target !== $connection->getDatabaseName()) {
                $connection->statement('DROP DATABASE `'.$target.'`');
            }
            $connection->statement('DROP TABLE IF EXISTS backup_recovery_fixture');
            if (str_starts_with($root, str_replace('\\', '/', sys_get_temp_dir()).'/pharmanet-mysql-backup-test-')) {
                File::deleteDirectory($root);
            }
            RefreshDatabaseState::$migrated = false;
        }
    }
}
