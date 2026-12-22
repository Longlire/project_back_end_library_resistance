<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    protected $table = 'categories';
    protected $primaryKey = 'id_categorie';
    public $timestamps = false;

    protected $fillable = [
        'nom_categorie',
        'description',
    ];

    public function ouvrages()
    {
        return $this->hasMany(Ouvrage::class, 'id_categorie', 'id_categorie');
    }
}