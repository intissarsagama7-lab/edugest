<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ecole extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'ecoles';

    protected $fillable = ['nom', 'ville', 'adresse', 'telephone', 'email', 'capacite_totale', 'annee_scolaire_courante'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    public function eleves(): HasMany
    {
        return $this->hasMany(Eleve::class);
    }

    public function enseignants(): HasMany
    {
        return $this->hasMany(Enseignant::class);
    }
}
