<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Client\AuthController as ClientAuthController;
use App\Http\Controllers\Client\ClientController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\ReservationController as ClientReservationController;
use App\Http\Controllers\KkiapayWebhookController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Pharmacie\PharmacieController;
use App\Http\Controllers\Pharmacie\ReservationController as PharmacieReservationController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $stats = [
        'pharmacies' => \App\Models\Pharmacie::where('statut', 'acceptee')->count(),
        'medicaments' => \App\Models\Medicament::count(),
        'garde' => \App\Models\Pharmacie::where('statut', 'acceptee')->where('garde', true)->count(),
    ];
    $categories = \App\Models\Categorie::orderBy('nom')->take(8)->get();
    return view('welcome', compact('stats', 'categories'));
});

Route::get('/recherche', function (\Illuminate\Http\Request $request) {
    $q = trim($request->get('q', ''));

    if (strlen($q) < 2) {
        return response()->json(['results' => [], 'count' => 0]);
    }

    $medicaments = \App\Models\Medicament::where('nom', 'LIKE', "%{$q}%")
        ->with(['pharmacies' => function ($qb) {
            $qb->where('statut', 'acceptee');
        }, 'categorie'])
        ->take(5)
        ->get();

    $results = [];
    foreach ($medicaments as $med) {
        foreach ($med->pharmacies as $pharm) {
            $results[] = [
                'medicament_id'  => $med->id,
                'medicament_nom' => $med->nom,
                'categorie'      => $med->categorie?->nom,
                'prescription'   => (bool) $med->prescription_obligatoire,
                'pharmacie_id'   => $pharm->id,
                'pharmacie_nom'  => $pharm->nom,
                'adresse'        => $pharm->adresse,
                'telephone'      => $pharm->telephone,
                'garde'          => (bool) $pharm->garde,
                'logo'           => $pharm->logo ? asset('storage/' . $pharm->logo) : null,
                'stock'          => (int) $pharm->pivot->stock,
                'prix'           => (float) $pharm->pivot->prix,
                'disponible'     => $pharm->pivot->stock > 0,
                'lat'            => $pharm->latitude,
                'lng'            => $pharm->longitude,
            ];
        }
    }

    usort($results, fn($a, $b) =>
        ($b['disponible'] ? 1 : 0) - ($a['disponible'] ? 1 : 0) ?: $a['prix'] - $b['prix']
    );

    return response()->json(['results' => $results, 'count' => count($results)]);
})->name('recherche');

// ── Redirection générique post-login ─────────────────────────────────────────
Route::get('/dashboard', function () {
    $role = Auth::user()->role;
    if ($role === 'admin')     return redirect()->route('admin.dashboard');
    if ($role === 'pharmacie') return redirect()->route('pharmacie.dashboard');
    return redirect()->route('client.dashboard');
})->middleware(['auth'])->name('dashboard');

// ══ Espace Pharmacie ═════════════════════════════════════════════════════════
Route::middleware(['auth', 'pharmacie'])->prefix('pharmacie')->name('pharmacie.')->group(function () {
    Route::get('/en-attente',                [PharmacieController::class, 'enAttente'])->name('en-attente');
    Route::get('/dashboard',                 [PharmacieController::class, 'dashboard'])->name('dashboard');
    Route::get('/commandes',                 [PharmacieController::class, 'commandes'])->name('commandes');
    Route::get('/ordonnances',               [\App\Http\Controllers\PrescriptionController::class, 'pharmacyIndex'])->name('ordonnances');
    Route::get('/medicaments',               [PharmacieController::class, 'medicaments'])->name('medicaments');
    Route::get('/medicaments/modele',        [PharmacieController::class, 'telechargerModele'])->name('medicaments.modele');
    Route::post('/medicaments/importer',     [PharmacieController::class, 'importerCatalogue'])->name('medicaments.importer');
    Route::post('/medicaments',              [PharmacieController::class, 'storeMedicament'])->name('medicaments.store');
    Route::put('/medicaments/{medicament}',  [PharmacieController::class, 'updateMedicament'])->name('medicaments.update');
    Route::delete('/medicaments/{medicament}',[PharmacieController::class, 'destroyMedicament'])->name('medicaments.destroy');
    Route::get('/categories',                [PharmacieController::class, 'categories'])->name('categories');
    Route::post('/categories',               [PharmacieController::class, 'storeCategorie'])->name('categories.store');
    Route::put('/categories/{categorie}',    [PharmacieController::class, 'updateCategorie'])->name('categories.update');
    Route::delete('/categories/{categorie}', [PharmacieController::class, 'destroyCategorie'])->name('categories.destroy');
    Route::get('/parametres',                [PharmacieController::class, 'parametres'])->name('parametres');
    Route::put('/parametres',                [PharmacieController::class, 'updateParametres'])->name('parametres.update');
    Route::delete('/compte',                 [PharmacieController::class, 'supprimerCompte'])->name('compte.supprimer');

    Route::post('/ordonnances/{ordonnance}/decision', [\App\Http\Controllers\PrescriptionController::class, 'review'])->name('ordonnances.review');

    // Réservations
    Route::get('/reservations',                            [PharmacieReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/{reservation}',              [PharmacieReservationController::class, 'show'])->name('reservations.show');
    Route::post('/reservations/{reservation}/confirm',     [PharmacieReservationController::class, 'confirm'])->name('reservations.confirm');
    Route::post('/reservations/{reservation}/ready',       [PharmacieReservationController::class, 'markReady'])->name('reservations.ready');
    Route::post('/reservations/{reservation}/complete',    [PharmacieReservationController::class, 'complete'])->name('reservations.complete');
});

// ══ Espace Admin ══════════════════════════════════════════════════════════════
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard',                          [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/pharmacies',                         [AdminController::class, 'pharmacies'])->name('pharmacies');
    Route::get('/demandes-pharmacies',                [AdminController::class, 'demandesPharmacies'])->name('demandes.pharmacies');
    Route::get('/clients',                            [AdminController::class, 'clients'])->name('clients');
    Route::delete('/clients/{client}',                [AdminController::class, 'supprimerClient'])->name('clients.supprimer');
    Route::post('/pharmacies/{pharmacie}/approuver',  [AdminController::class, 'approuverPharmacie'])->name('pharmacies.approuver');
    Route::post('/pharmacies/{pharmacie}/refuser',    [AdminController::class, 'refuserPharmacie'])->name('pharmacies.refuser');
    Route::patch('/utilisateurs/{user}/statut', \App\Http\Controllers\AccountStatusController::class)->name('utilisateurs.status');
    Route::get('/administrateurs',                    [AdminController::class, 'administrateurs'])->name('administrateurs');
    Route::post('/administrateurs',                   [AdminController::class, 'storeAdministrateur'])->name('administrateurs.store');
    Route::delete('/administrateurs/{user}',          [AdminController::class, 'supprimerAdministrateur'])->name('administrateurs.supprimer');
});

// ══ Espace Client — auth publique (invités) ═══════════════════════════════════
Route::middleware('guest')->prefix('client')->name('client.')->group(function () {
    Route::get('/inscription',  [ClientAuthController::class, 'inscriptionForm'])->name('inscription');
    Route::post('/inscription', [ClientAuthController::class, 'inscription'])->name('inscription.store');
    Route::get('/connexion',    [ClientAuthController::class, 'connexionForm'])->name('connexion');
    Route::post('/connexion',   [ClientAuthController::class, 'connexion'])->name('connexion.store');
});

// ══ Espace Client — pages protégées ══════════════════════════════════════════
Route::middleware(['auth', 'client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard',   [ProfileController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil',      [ProfileController::class, 'profil'])->name('profil');
    Route::put('/profil',      [ProfileController::class, 'updateProfil'])->name('profil.update');
    Route::get('/commandes',   [ClientController::class, 'commandes'])->name('commandes');
    Route::post('/ordonnances', [\App\Http\Controllers\PrescriptionController::class, 'upload'])->name('ordonnances.upload');
    Route::get('/ordonnances', [\App\Http\Controllers\PrescriptionController::class, 'clientIndex'])->name('ordonnances');

    // Réservations
    Route::get('/reservations',                         [ClientReservationController::class, 'index'])->name('reservations.index');
    Route::post('/reservations',                        [ClientReservationController::class, 'store'])->name('reservations.store');
    Route::get('/reservations/{reservation}',           [ClientReservationController::class, 'show'])->name('reservations.show');
    Route::post('/reservations/{reservation}/cancel',   [ClientReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::post('/reservations/{reservation}/paiement', [ClientReservationController::class, 'preparePayment'])->middleware('throttle:20,1')->name('reservations.payment.prepare');
    Route::post('/reservations/{reservation}/payer',    [ClientReservationController::class, 'payer'])->middleware('throttle:20,1')->name('reservations.payer');
});

// ── Webhook KKiaPay (route publique, sans CSRF) ───────────────────────────────
Route::post('/webhooks/kkiapay', [KkiapayWebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('webhooks.kkiapay')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

Route::middleware('auth')->group(function () {
    Route::get('/documents/ordonnances/{ordonnance}', [DocumentController::class, 'ordonnance'])->name('documents.ordonnance');
    Route::get('/documents/pharmacies/{pharmacie}/{index}', [DocumentController::class, 'pharmacie'])->whereNumber('index')->name('documents.pharmacie');
});

require __DIR__.'/auth.php';
