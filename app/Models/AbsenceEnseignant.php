<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsenceEnseignant extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'absences_enseignants';

    protected $fillable = ['ecole_id', 'enseignant_id', 'date_abs', 'motif', 'remplacant_id'];

    protected function casts(): array
    {
        return [
            'date_abs' => 'date',
        ];
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }

    public function remplacant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'remplacant_id');
    }
}
