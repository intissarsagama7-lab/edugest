<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inscription extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'inscriptions';

    protected $fillable = ['ecole_id', 'eleve_id', 'classe_id', 'annee_scolaire', 'type', 'statut', 'date_inscription'];

    protected function casts(): array
    {
        return [
            'date_inscription' => 'date',
        ];
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }
}
