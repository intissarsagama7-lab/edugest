<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Eleve extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'eleves';

    protected $fillable = ['ecole_id', 'user_id', 'classe_id', 'matricule', 'nom', 'prenom', 'date_naissance', 'sexe', 'ville_origine', 'photo_path', 'antecedents_medicaux', 'annee_entree', 'statut'];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function depots(): HasMany
    {
        return $this->hasMany(Depot::class);
    }
        /** Parents / tuteurs de l'élève */
    public function parents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_eleve', 'eleve_id', 'parent_id')
            ->withPivot('lien')->withTimestamps();
    }

    /** Nom complet */
    public function getNomCompletAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }
}
