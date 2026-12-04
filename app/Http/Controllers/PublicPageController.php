<?php

namespace App\Http\Controllers;

use App\Models\Medicament;
use App\Models\Pharmacie;
use Illuminate\Http\Request;

class PublicPageController extends Controller
{
    public function home()
    {
        $pharmacies = Pharmacie::where('statut', 'acceptee')->whereHas('user', fn ($user) => $user->where('status', 'actif'));
        $stats = ['pharmacies' => (clone $pharmacies)->count(), 'garde' => (clone $pharmacies)->where('garde', true)->count(), 'medicaments' => Medicament::count()];

        return view('welcome', ['stats' => $stats, 'searchPage' => false, 'initialQuery' => '']);
    }

    public function search(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        return view('welcome', ['searchPage' => true, 'initialQuery' => trim($data['q'] ?? '')]);
    }
}
