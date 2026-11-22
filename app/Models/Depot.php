<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Depot extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'depots';

    protected $fillable = ['devoir_id', 'eleve_id', 'fichiers', 'date_depot', 'note', 'commentaire', 'vu_parent_at'];

    protected function casts(): array
    {
        return [
            'fichiers' => 'array',
            'date_depot' => 'datetime',
            'vu_parent_at' => 'datetime',
        ];
    }

    public function devoir(): BelongsTo
    {
        return $this->belongsTo(Devoir::class);
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }
}
