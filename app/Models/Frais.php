<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Frais extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'frais';

    protected $fillable = ['ecole_id', 'annee_scolaire', 'niveau', 'type', 'libelle', 'montant', 'echeance'];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:3',
            'echeance' => 'date',
        ];
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }
}
