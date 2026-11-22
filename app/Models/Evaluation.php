<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'evaluations';

    protected $fillable = ['ecole_id', 'classe_id', 'matiere_id', 'enseignant_id', 'titre', 'trimestre', 'type', 'date_eval', 'bareme', 'annee_scolaire'];

    protected function casts(): array
    {
        return [
            'date_eval' => 'date',
            'bareme' => 'decimal:2',
        ];
    }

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

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}
