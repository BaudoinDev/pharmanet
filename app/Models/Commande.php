<?php

namespace App\Models;

// Modèle de compatibilité — pointe vers la table renommée 'reservations'
class Commande extends Reservation
{
    protected $table = 'reservations';
}
