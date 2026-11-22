<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enseignant extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'enseignants';

    protected $fillable = ['ecole_id', 'user_id', 'specialite', 'heures_max', 'date_embauche'];

    protected function casts(): array
    {
        return [
            'date_embauche' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class);
    }

    public function creneaux(): HasMany
    {
        return $this->hasMany(Creneau::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(AbsenceEnseignant::class);
    }
}
