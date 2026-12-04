<?php

namespace Tests\Feature;

use App\Models\Ordonnance;
use App\Services\Operations\ReadinessReport;
use App\Services\Operations\SchedulerHeartbeat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesReservationFixtures;
use Tests\TestCase;

class ReadinessTest extends TestCase
{
    use CreatesReservationFixtures, RefreshDatabase;

    private string $publicRoot;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('private_documents');
        $this->publicRoot = storage_path('framework/testing/readiness-'.Str::random(12));
        $this->app->usePublicPath($this->publicRoot);
        File::ensureDirectoryExists($this->publicRoot.'/build/assets');
        $manifest = [];
        foreach (['resources/css/app.css', 'resources/js/app.js', 'resources/css/pharmanet.css', 'resources/js/pharmanet.js'] as $i => $entry) {
            $manifest[$entry] = ['file' => 'assets/test-'.$i];
            File::put($this->publicRoot.'/build/assets/test-'.$i, 'test');
        }
        File::put($this->publicRoot.'/build/manifest.json', json_encode($manifest));
        config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://pharmanet.example.test', 'app.key' => 'secret-app-key-for-test', 'session.secure' => true, 'mail.default' => 'smtp', 'cache.default' => 'database', 'services.kkiapay' => ['public_key' => 'test-public', 'private_key' => 'test-private-secret', 'secret_key' => 'test-server-secret', 'webhook_secret' => 'test-webhook-secret', 'sandbox' => false]]);
        app(SchedulerHeartbeat::class)();
    }

    protected function tearDown(): void
    {
        if (isset($this->publicRoot) && str_starts_with(str_replace('\\', '/', $this->publicRoot), str_replace('\\', '/', storage_path('framework/testing/')))) {
            File::deleteDirectory($this->publicRoot);
        }
        parent::tearDown();
    }

    private function checks(bool $production = true): array
    {
        return collect(app(ReadinessReport::class)->collect($production)['checks'])->keyBy('name')->all();
    }

    public function test_a_healthy_configuration_passes_without_printing_secrets(): void
    {
        $this->assertSame(0, Artisan::call('pharmanet:check', ['--production' => true, '--json' => true]));
        $output = Artisan::output();
        $report = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('ok', $report['status']);
        foreach (['secret-app-key-for-test', 'test-private-secret', 'test-server-secret', 'test-webhook-secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }

    public function test_missing_and_public_documents_are_counted_without_modification_or_identifiers(): void
    {
        $client = $this->createClientProfile();
        $reservation = $this->createReservation($client, $this->createPharmacy());
        Ordonnance::create(['reservation_id' => $reservation->id, 'client_id' => $client->id, 'fichier_path' => 'ordonnances/SECRET-PATIENT-NAME.pdf']);
        Storage::disk('public')->put('ordonnances/orphan.pdf', 'public');
        $this->assertSame(1, Artisan::call('pharmanet:check', ['--json' => true]));
        $output = Artisan::output();
        $this->assertStringNotContainsString('SECRET-PATIENT-NAME', $output);
        $this->assertSame('error', $this->checks()['documents']['status']);
        $this->assertStringContainsString('1 référence(s) absente(s), 1 fichier(s) public(s)', $this->checks()['documents']['message']);
        Storage::disk('public')->assertExists('ordonnances/orphan.pdf');
        $this->assertDatabaseCount('ordonnances', 1);
    }

    public function test_a_stale_scheduler_signal_fails_production_readiness(): void
    {
        $this->travel(4)->minutes();
        $this->assertSame('error', $this->checks()['scheduler']['status']);
    }

    public function test_debug_sandbox_and_log_mail_cannot_be_reported_as_production_ready(): void
    {
        config(['app.debug' => true, 'services.kkiapay.sandbox' => true, 'mail.default' => 'log']);
        $checks = $this->checks();
        foreach (['application', 'payments', 'mail'] as $key) {
            $this->assertSame('error', $checks[$key]['status']);
        }
    }

    public function test_a_public_document_root_and_missing_assets_are_rejected(): void
    {
        config(['filesystems.disks.private_documents.root' => public_path('documents')]);
        File::delete($this->publicRoot.'/build/assets/test-3');
        $checks = $this->checks();
        $this->assertSame('error', $checks['private_storage']['status']);
        $this->assertSame('error', $checks['assets']['status']);
    }

    public function test_pending_migrations_are_detected_without_executing_them(): void
    {
        $name = '2026_12_04_000001_add_reservation_listing_indexes';
        DB::table('migrations')->where('migration', $name)->delete();
        $this->assertSame('error', $this->checks()['migrations']['status']);
        $this->assertDatabaseMissing('migrations', ['migration' => $name]);
    }

    public function test_local_development_does_not_require_live_payment_or_scheduler_configuration(): void
    {
        config(['app.env' => 'local', 'app.debug' => true, 'services.kkiapay.private_key' => '', 'cache.default' => 'array']);
        $this->assertSame(0, Artisan::call('pharmanet:check', ['--json' => true]));
        $this->assertSame('warning', json_decode(Artisan::output(), true)['status']);
    }
}
