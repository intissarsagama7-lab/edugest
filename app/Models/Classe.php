<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classe extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'classes';

    protected $fillable = ['ecole_id', 'niveau', 'section', 'capacite', 'annee_scolaire', 'titulaire_id'];

    public function titulaire(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'titulaire_id');
    }

    public function eleves(): HasMany
    {
        return $this->hasMany(Eleve::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function creneaux(): HasMany
    {
        return $this->hasMany(Creneau::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function devoirs(): HasMany
    {
        return $this->hasMany(Devoir::class);
    }
}
