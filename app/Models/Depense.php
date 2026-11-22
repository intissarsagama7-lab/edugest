<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Depense extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'depenses';

    protected $fillable = ['ecole_id', 'categorie', 'libelle', 'montant', 'date_depense', 'annee_scolaire'];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:3',
            'date_depense' => 'date',
        ];
    }
}
