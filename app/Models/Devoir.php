<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Devoir extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'devoirs';

    protected $fillable = ['ecole_id', 'classe_id', 'matiere_id', 'enseignant_id', 'titre', 'description', 'date_remise', 'pieces_jointes', 'correction_path', 'bareme'];

    protected function casts(): array
    {
        return [
            'date_remise' => 'datetime',
            'pieces_jointes' => 'array',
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

    public function depots(): HasMany
    {
        return $this->hasMany(Depot::class);
    }
}
