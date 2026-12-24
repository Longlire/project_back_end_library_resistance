<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Adherent extends Model
{
    protected $table = 'adherents';
    protected $primaryKey = 'id_adherent';
    public $timestamps = false;

    protected $fillable = [
        'id_utilisateur',
        'matricule',
        'nom',
        'prenom',
        'telephone',
        'adresse',
        'date_inscription',
        'date_expiration',
        'statut',
        'image',
    ];

    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'id_utilisateur', 'id_utilisateur');
    }

    public function prets()
    {
        return $this->hasMany(Pret::class, 'id_adherent', 'id_adherent');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'id_adherent', 'id_adherent');
    }
}