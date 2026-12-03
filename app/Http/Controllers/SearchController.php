<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = trim($data['q'] ?? '');
        if (mb_strlen($query) < 2) {
            return response()->json(['results' => [], 'count' => 0, 'truncated' => false]);
        }
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query).'%';
        $rows = DB::table('medicament_pharmacie as inventory')
            ->join('medicaments as medicine', 'medicine.id', '=', 'inventory.medicament_id')
            ->join('pharmacies as pharmacy', 'pharmacy.id', '=', 'inventory.pharmacie_id')
            ->join('users as owner', 'owner.id', '=', 'pharmacy.user_id')
            ->leftJoin('categories as category', 'category.id', '=', 'medicine.categorie_id')
            ->where('pharmacy.statut', 'acceptee')->where('owner.status', 'actif')
            ->whereRaw("medicine.nom LIKE ? ESCAPE '!'", [$pattern])
            ->select([
                'medicine.id as medicament_id', 'medicine.nom as medicament_nom', 'medicine.prescription_obligatoire as prescription',
                'category.nom as categorie', 'pharmacy.id as pharmacie_id', 'pharmacy.nom as pharmacie_nom',
                'pharmacy.adresse', 'pharmacy.telephone', 'pharmacy.garde', 'pharmacy.logo',
                'pharmacy.latitude as lat', 'pharmacy.longitude as lng', 'inventory.stock', 'inventory.prix',
            ])
            ->orderByRaw('CASE WHEN inventory.stock > 0 THEN 0 ELSE 1 END')
            ->orderBy('inventory.prix')->orderBy('medicine.id')->orderBy('pharmacy.id')
            ->limit(41)->get();
        $results = $rows->take(40)->map(fn ($row) => [
            'medicament_id' => (int) $row->medicament_id, 'medicament_nom' => $row->medicament_nom,
            'categorie' => $row->categorie, 'prescription' => (bool) $row->prescription,
            'pharmacie_id' => (int) $row->pharmacie_id, 'pharmacie_nom' => $row->pharmacie_nom,
            'adresse' => $row->adresse, 'telephone' => $row->telephone, 'garde' => (bool) $row->garde,
            'logo' => $row->logo ? asset('storage/'.$row->logo) : null,
            'stock' => (int) $row->stock, 'prix' => (float) $row->prix, 'disponible' => $row->stock > 0,
            'lat' => $row->lat !== null ? (float) $row->lat : null,
            'lng' => $row->lng !== null ? (float) $row->lng : null,
        ])->values();

        return response()->json(['results' => $results, 'count' => $results->count(), 'truncated' => $rows->count() > 40]);
    }
}
