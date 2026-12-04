<?php

namespace App\Console\Commands;

use App\Services\Operations\ReadinessReport;
use Illuminate\Console\Command;

class CheckReadiness extends Command
{
    protected $signature = 'pharmanet:check {--production : Vérifier les prérequis de production} {--json : Produire un rapport JSON sans secrets}';

    protected $description = 'Contrôler en lecture seule la configuration, les données et le planificateur';

    public function handle(ReadinessReport $report): int
    {
        $result = $report->collect((bool) $this->option('production'));
        if ($this->option('json')) {
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        } else {
            $this->table(['Contrôle', 'État', 'Résultat'], array_map(fn ($check) => array_values($check), $result['checks']));
        }

        return $result['status'] === 'error' ? self::FAILURE : self::SUCCESS;
    }
}
