<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pret extends Model
{
    protected $table = 'prets';

    protected $primaryKey = 'id_pret';

    public $timestamps = false;

    protected $fillable = [
        'id_ouvrage',
        'id_adherent',
        'id_bibliothecaire',
        'date_emprunt',
        'date_retour_prevue',
        'date_retour_effective',
        'statut',
        'remarques',
    ];

    protected $casts = [
        'date_emprunt' => 'date',
        'date_retour_prevue' => 'date',
        'date_retour_effective' => 'date',
    ];

    public function ouvrage()
    {
        return $this->belongsTo(Books::class, 'id_ouvrage', 'id');
    }

    public function adherent()
    {
        return $this->belongsTo(Adherent::class, 'id_adherent', 'id_adherent');
    }

    public function bibliothecaire()
    {
        return $this->belongsTo(User::class, 'id_bibliothecaire', 'id_utilisateur');
    }
}
