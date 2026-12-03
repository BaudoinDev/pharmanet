<?php

namespace App\Http\Controllers;

use App\Models\Ordonnance;
use App\Models\Pharmacie;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function ordonnance(Ordonnance $ordonnance)
    {
        Gate::authorize('view', $ordonnance);

        return $this->download($ordonnance->fichier_path, 'ordonnances/');
    }

    public function pharmacie(Pharmacie $pharmacie, int $index)
    {
        Gate::authorize('viewDocuments', $pharmacie);
        $path = $pharmacie->documents[$index] ?? null;
        abort_unless(is_string($path), 404);

        return $this->download($path, 'documents/');
    }

    private function download(string $path, string $prefix)
    {
        abort_unless(str_starts_with($path, $prefix) && ! str_contains($path, '..') && ! str_contains($path, '\\'), 404);
        $disk = Storage::disk('private_documents');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
