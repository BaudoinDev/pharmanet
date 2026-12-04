<?php

namespace App\Console\Commands;

use App\Services\Operations\PrivateBackup;
use Illuminate\Console\Command;

class CreateBackup extends Command
{
    protected $signature = 'pharmanet:backup';

    protected $description = 'Sauvegarder la base et les documents privés dans un nouveau lot vérifié';

    public function handle(PrivateBackup $backup): int
    {
        try {
            $result = $backup->create();
            $this->info('Sauvegarde vérifiée : '.$result['path']);
            $this->line('Documents copiés : '.$result['documents'].'. SHA-256 du manifeste : '.$result['manifest_sha256']);
            if (! $result['maintenance']) {
                $this->warn('Copie hors maintenance : cohérence entre base et documents non garantie si des écritures ont lieu.');
            }
            $this->warn('Conserver une copie chiffrée hors du serveur et la clé applicative séparément. Les documents déjà absents ne sont pas recréés.');

            return self::SUCCESS;
        } catch (\Throwable) {
            $this->error('Sauvegarde refusée ou incomplète. Vérifier la maintenance en production, les chemins privés, les permissions et le client SQL. Aucun ancien lot supprimé.');

            return self::FAILURE;
        }
    }
}
