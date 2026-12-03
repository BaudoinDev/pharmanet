<?php

namespace App\Models;

// Modèle de compatibilité — pointe vers la table renommée 'detail_reservations'
class LigneCommande extends DetailReservation
{
    protected $table = 'detail_reservations';
}
