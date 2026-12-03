<?php

namespace App\Console\Commands;

use App\Models\Ordonnance;
use App\Models\Pharmacie;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PrivatizeDocuments extends Command
{
    protected $signature = 'documents:privatize {--apply : Déplacer les fichiers après vérification de leur copie privée}';

    protected $description = 'Inventorier ou privatiser les ordonnances et justificatifs existants';

    public function handle(): int
    {
        $paths = [];
        Ordonnance::select('id', 'fichier_path')->chunkById(200, function ($rows) use (&$paths) {
            foreach ($rows as $row) {
                $paths[$row->fichier_path] = 'ordonnances/';
            }
        });
        Pharmacie::select('id', 'documents')->chunkById(200, function ($rows) use (&$paths) {
            foreach ($rows as $row) {
                foreach (($row->documents ?? []) as $path) {
                    $paths[$path] = 'documents/';
                }
            }
        });
        $public = Storage::disk('public');
        $private = Storage::disk('private_documents');
        foreach (['ordonnances/', 'documents/'] as $prefix) {
            foreach ($public->allFiles($prefix) as $path) {
                $paths[$path] = $prefix;
            }
        }
        $moved = 0;
        $errors = 0;
        $missing = 0;
        foreach ($paths as $path => $prefix) {
            try {
                if (! is_string($path) || ! str_starts_with($path, $prefix) || str_contains($path, '..') || str_contains($path, '\\')) {
                    throw new \RuntimeException;
                }
                if (! $public->exists($path)) {
                    if (! $private->exists($path)) {
                        $missing++;
                    }

                    continue;
                }
                if (! $this->option('apply')) {
                    $moved++;

                    continue;
                }
                $contents = $public->get($path);
                if (! $private->exists($path)) {
                    $private->put($path, $contents);
                }
                if (! hash_equals(hash('sha256', $contents), hash('sha256', $private->get($path)))) {
                    throw new \RuntimeException;
                }
                if (! $public->delete($path)) {
                    throw new \RuntimeException;
                }
                $moved++;
            } catch (\Throwable $exception) {
                $errors++;
            }
        }
        $this->info(($this->option('apply') ? 'Fichiers privatisés : ' : 'Fichiers publics à privatiser : ').$moved.'. Fichiers absents : '.$missing.'. Erreurs : '.$errors.'.');

        return ($errors || $missing) ? self::FAILURE : self::SUCCESS;
    }
}
