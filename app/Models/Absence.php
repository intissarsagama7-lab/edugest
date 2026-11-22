<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absence extends Model
{
    use BelongsToEcole, Auditable, SoftDeletes;

    protected $table = 'absences';

    protected $fillable = ['ecole_id', 'eleve_id', 'creneau_id', 'date_abs', 'type', 'justifiee', 'motif', 'annee_scolaire'];

    protected function casts(): array
    {
        return [
            'date_abs' => 'date',
            'justifiee' => 'boolean',
        ];
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function creneau(): BelongsTo
    {
        return $this->belongsTo(Creneau::class);
    }
}
