<?php

namespace App\Console\Commands;

use App\Services\Operations\PrivateBackup;
use Illuminate\Console\Command;

class VerifyBackup extends Command
{
    protected $signature = 'pharmanet:backup-verify {directory : Chemin absolu du lot} {--sha256= : Empreinte du manifeste conservée séparément}';

    protected $description = 'Vérifier en lecture seule les fichiers, empreintes et la copie SQLite d’un lot';

    public function handle(PrivateBackup $backup): int
    {
        try {
            $result = $backup->verify((string) $this->argument('directory'));
            $expected = $this->option('sha256');
            if ($expected !== null && (! is_string($expected) || ! preg_match('/\A[a-f0-9]{64}\z/', $expected) || ! hash_equals($expected, $result['manifest_sha256']))) {
                $this->error('L’empreinte du manifeste ne correspond pas à celle conservée séparément.');

                return self::FAILURE;
            }
            $this->info('Intégrité vérifiée : '.$result['driver'].', '.$result['documents'].' document(s).');
            $this->line('SHA-256 du manifeste : '.$result['manifest_sha256']);
            $this->warn('Ce contrôle ne remplace pas une restauration isolée ni la vérification des documents déjà manquants.');

            return self::SUCCESS;
        } catch (\Throwable) {
            $this->error('Lot invalide ou illisible. Vérifier les fichiers et le manifeste sans modifier la base active.');

            return self::FAILURE;
        }
    }
}
