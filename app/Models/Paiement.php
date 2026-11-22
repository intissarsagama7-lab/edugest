<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'paiements';

    protected $fillable = ['ecole_id', 'eleve_id', 'frais_id', 'montant', 'date_paiement', 'mode', 'reference', 'recu_path', 'annee_scolaire', 'enregistre_par'];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:3',
            'date_paiement' => 'date',
        ];
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function frais(): BelongsTo
    {
        return $this->belongsTo(Frais::class);
    }

    public function enregistrePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enregistre_par');
    }
}
