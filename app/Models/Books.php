<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Books extends Model
{
    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'titre',
        'image_path',
        'auteur',
        'ISBN',
    ];

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'id_categorie', 'id_categorie');
    }

    public function prets()
    {
        return $this->hasMany(Pret::class, 'id_ouvrage', 'id');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'id_ouvrage', 'id');
    }
}
