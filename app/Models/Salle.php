<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'salles';

    protected $fillable = ['ecole_id', 'nom', 'capacite', 'disponible'];

    protected function casts(): array
    {
        return [
            'disponible' => 'boolean',
        ];
    }

    public function creneaux(): HasMany
    {
        return $this->hasMany(Creneau::class);
    }
}
