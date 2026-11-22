<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Annonce extends Model
{
    use BelongsToEcole;

    protected $table = 'annonces';

    protected $fillable = ['ecole_id', 'auteur_id', 'cible_role', 'titre', 'contenu'];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    /** Une annonce publiée est immuable (cahier des charges §10.3) */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Une annonce publiée ne peut pas être modifiée.'));
        static::deleting(fn () => throw new \LogicException('Une annonce publiée ne peut pas être supprimée.'));
    }
}
