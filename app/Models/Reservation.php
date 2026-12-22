<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $table = 'reservations';

    protected $primaryKey = 'id_reservation';

    public $timestamps = false;

    protected $fillable = [
        'id_ouvrage',
        'id_adherent',
        'date_reservation',
        'statut',
        'duree_demandee',
        'duree_approuvee',
        'reponse_staff',
        'date_reponse',
        'id_pret',
    ];

    protected $casts = [
        'date_reservation' => 'datetime',
        'date_reponse' => 'datetime',
        'duree_demandee' => 'integer',
        'duree_approuvee' => 'integer',
    ];

    public function ouvrage()
    {
        return $this->belongsTo(Books::class, 'id_ouvrage', 'id');
    }

    public function adherent()
    {
        return $this->belongsTo(Adherent::class, 'id_adherent', 'id_adherent');
    }

    public function pret()
    {
        return $this->belongsTo(Pret::class, 'id_pret', 'id_pret');
    }
}
