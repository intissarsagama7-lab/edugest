<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Creneau extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'creneaux';

    protected $fillable = ['ecole_id', 'classe_id', 'matiere_id', 'enseignant_id', 'salle_id', 'jour', 'heure_debut', 'heure_fin', 'annee_scolaire'];

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }
}
