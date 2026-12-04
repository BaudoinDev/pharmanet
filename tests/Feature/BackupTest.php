<?php

namespace Tests\Feature;

use App\Services\Operations\PrivateBackup;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDO;
use Tests\TestCase;

class BackupTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = str_replace('\\', '/', sys_get_temp_dir()).'/pharmanet-backup-test-'.Str::random(16);
        File::ensureDirectoryExists($this->root.'/private/ordonnances');
        File::ensureDirectoryExists($this->root.'/public');
        File::put($this->root.'/private/ordonnances/patient-private.pdf', 'private-document-content');
        File::put($this->root.'/original.sqlite', '');
        $this->app->usePublicPath($this->root.'/public');
        config(['database.default' => 'backup_fixture', 'database.connections.backup_fixture' => [
            'driver' => 'sqlite', 'database' => $this->root.'/original.sqlite', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'backup.directory' => $this->root.'/backups', 'filesystems.disks.private_documents' => [
            'driver' => 'local', 'root' => $this->root.'/private', 'visibility' => 'private', 'throw' => true,
        ]]);
        DB::statement('CREATE TABLE recovery_fixture (id INTEGER PRIMARY KEY, value TEXT NOT NULL)');
        DB::table('recovery_fixture')->insert(['id' => 1, 'value' => 'data-before-backup']);
    }

    protected function tearDown(): void
    {
        DB::purge('backup_fixture');
        if (isset($this->root) && str_starts_with($this->root, str_replace('\\', '/', sys_get_temp_dir()).'/pharmanet-backup-test-')) {
            File::deleteDirectory($this->root);
        }
        parent::tearDown();
    }

    public function test_a_snapshot_can_be_restored_without_changing_the_active_database_or_documents(): void
    {
        $result = app(PrivateBackup::class)->create();
        $originalHash = hash_file('sha256', $this->root.'/original.sqlite');
        DB::table('recovery_fixture')->where('id', 1)->update(['value' => 'data-after-backup']);
        $this->assertTrue(copy($result['path'].'/database.sqlite', $this->root.'/restore.sqlite'));
        $restored = new PDO('sqlite:'.$this->root.'/restore.sqlite');
        $this->assertSame('data-before-backup', $restored->query('SELECT value FROM recovery_fixture')->fetchColumn());
        $this->assertSame('data-after-backup', DB::table('recovery_fixture')->value('value'));
        $this->assertSame('ok', $restored->query('PRAGMA integrity_check')->fetchColumn());
        $restored = null;
        $this->assertSame('private-document-content', File::get($result['path'].'/documents/ordonnances/patient-private.pdf'));
        $this->assertSame('private-document-content', File::get($this->root.'/private/ordonnances/patient-private.pdf'));
        $this->assertNotSame($originalHash, hash_file('sha256', $this->root.'/original.sqlite'));
        $this->assertSame(1, app(PrivateBackup::class)->verify($result['path'])['documents']);
        $this->assertFileDoesNotExist($result['path'].'/.env');
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->assertSame(0700, fileperms($result['path']) & 0777);
            $this->assertSame(0600, fileperms($result['path'].'/database.sqlite') & 0777);
        }
    }

    public function test_command_output_does_not_disclose_patient_names_or_document_contents(): void
    {
        $this->assertSame(0, Artisan::call('pharmanet:backup'));
        $output = Artisan::output();
        $this->assertStringNotContainsString('patient-private', $output);
        $this->assertStringNotContainsString('private-document-content', $output);
        $this->assertStringContainsString('hors maintenance', $output);
        $this->assertCount(1, glob($this->root.'/backups/pharmanet-*'));
    }

    public function test_sqlite_verification_handles_uri_characters_in_a_directory_name(): void
    {
        config(['backup.directory' => $this->root.'/backups#copy%23']);
        $result = app(PrivateBackup::class)->create();
        $this->assertSame('sqlite', app(PrivateBackup::class)->verify($result['path'])['driver']);
    }

    public function test_corruption_is_detected_without_repairing_or_changing_the_backup(): void
    {
        $result = app(PrivateBackup::class)->create();
        $file = $result['path'].'/documents/ordonnances/patient-private.pdf';
        File::put($file, 'altered');
        $this->assertSame(1, Artisan::call('pharmanet:backup-verify', ['directory' => $result['path']]));
        $this->assertSame('altered', File::get($file));
        $this->assertSame('data-before-backup', DB::table('recovery_fixture')->value('value'));
    }

    public function test_a_missing_file_or_undeclared_file_is_rejected(): void
    {
        $first = app(PrivateBackup::class)->create();
        File::delete($first['path'].'/database.sqlite');
        $this->assertSame(1, Artisan::call('pharmanet:backup-verify', ['directory' => $first['path']]));
        $second = app(PrivateBackup::class)->create();
        File::put($second['path'].'/undeclared', 'unexpected');
        $this->assertSame(1, Artisan::call('pharmanet:backup-verify', ['directory' => $second['path']]));
    }

    public function test_a_traversal_in_the_manifest_is_rejected_without_touching_the_target(): void
    {
        $result = app(PrivateBackup::class)->create();
        $manifest = json_decode(File::get($result['path'].'/manifest.json'), true);
        $manifest['files']['documents/../../../../original.sqlite'] = ['bytes' => 0, 'sha256' => str_repeat('a', 64)];
        File::put($result['path'].'/manifest.json', json_encode($manifest));
        $before = hash_file('sha256', $this->root.'/original.sqlite');
        $this->assertSame(1, Artisan::call('pharmanet:backup-verify', ['directory' => $result['path']]));
        $this->assertSame($before, hash_file('sha256', $this->root.'/original.sqlite'));
    }

    public function test_manifest_can_be_checked_against_a_separately_kept_fingerprint(): void
    {
        $result = app(PrivateBackup::class)->create();
        $this->assertSame(0, Artisan::call('pharmanet:backup-verify', ['directory' => $result['path'], '--sha256' => $result['manifest_sha256']]));
        $this->assertSame(1, Artisan::call('pharmanet:backup-verify', ['directory' => $result['path'], '--sha256' => str_repeat('0', 64)]));
    }

    public function test_public_or_nested_backup_directories_are_rejected_before_creating_a_copy(): void
    {
        foreach ([$this->root.'/public/backup', $this->root.'/private/backup', base_path('database/backups')] as $directory) {
            config(['backup.directory' => $directory]);
            $this->assertSame(1, Artisan::call('pharmanet:backup'));
            $this->assertDirectoryDoesNotExist($directory);
        }
    }

    public function test_public_documents_are_not_copied_even_to_a_private_destination(): void
    {
        config(['filesystems.disks.private_documents.root' => $this->root.'/public']);
        $this->assertSame(1, Artisan::call('pharmanet:backup'));
        $this->assertDirectoryDoesNotExist($this->root.'/backups');
    }

    public function test_production_backup_requires_maintenance_without_changing_its_state(): void
    {
        config(['app.env' => 'production']);
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertFalse($this->app->isDownForMaintenance());
        $this->assertSame(1, Artisan::call('pharmanet:backup'));
        $this->assertFalse($this->app->isDownForMaintenance());
        $this->assertDirectoryDoesNotExist($this->root.'/backups');
    }

    public function test_failed_sql_export_does_not_finalize_a_bundle_or_leave_credentials(): void
    {
        config(['database.connections.unreachable_backup' => ['driver' => 'mysql', 'host' => '127.0.0.1',
            'port' => 1, 'database' => 'pharmanet_test', 'username' => 'test', 'password' => 'DO-NOT-DISCLOSE', 'options' => []],
            'database.default' => 'unreachable_backup', 'backup.mysqldump' => $this->root.'/missing-dump-binary']);
        $this->assertSame(1, Artisan::call('pharmanet:backup'));
        $this->assertStringNotContainsString('DO-NOT-DISCLOSE', Artisan::output());
        $this->assertSame([], glob($this->root.'/backups/pharmanet-*'));
        $partials = glob($this->root.'/backups/.partial-*');
        $this->assertCount(1, $partials);
        $this->assertSame([], glob($partials[0].'/.mysql-client-*'));
    }

    public function test_documents_or_bundle_links_cannot_bypass_private_storage(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('La création de liens Windows exige un privilège système. Couvert sous Linux dans la CI.');
        }
        symlink($this->root.'/original.sqlite', $this->root.'/private/linked');
        $this->assertSame(1, Artisan::call('pharmanet:backup'));
        $this->assertSame([], glob($this->root.'/backups/pharmanet-*'));
        unlink($this->root.'/private/linked');
        $result = app(PrivateBackup::class)->create();
        symlink($this->root.'/private', $result['path'].'/external');
        $this->assertSame(1, Artisan::call('pharmanet:backup-verify', ['directory' => $result['path']]));
        unlink($result['path'].'/external');
    }

    public function test_sqlite_integrity_is_checked_even_when_the_manifest_matches_a_broken_file(): void
    {
        $result = app(PrivateBackup::class)->create();
        File::put($result['path'].'/database.sqlite', 'invalid-sqlite');
        $manifest = json_decode(File::get($result['path'].'/manifest.json'), true);
        $manifest['files']['database.sqlite'] = ['bytes' => 14, 'sha256' => hash('sha256', 'invalid-sqlite')];
        File::put($result['path'].'/manifest.json', json_encode($manifest));
        $this->assertSame(1, Artisan::call('pharmanet:backup-verify', ['directory' => $result['path']]));
    }
}
