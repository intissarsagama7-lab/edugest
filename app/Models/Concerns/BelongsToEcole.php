<?php

namespace App\Models\Concerns;

use App\Models\Ecole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Multi-école (multi-tenant) :
 *  - filtre automatiquement toutes les requêtes sur l'école de l'utilisateur connecté ;
 *  - remplit automatiquement ecole_id à la création.
 * Pour désactiver le filtre (ex. seeder) : Model::withoutGlobalScope('ecole').
 */
trait BelongsToEcole
{
    public static function bootBelongsToEcole(): void
    {
        static::addGlobalScope('ecole', function (Builder $builder) {
            // hasUser() évite une boucle infinie pendant le chargement de l'utilisateur
            if (Auth::hasUser() && Auth::user()->ecole_id) {
                $builder->where($builder->getModel()->getTable() . '.ecole_id', Auth::user()->ecole_id);
            }
        });

        static::creating(function ($model) {
            if (empty($model->ecole_id) && Auth::hasUser()) {
                $model->ecole_id = Auth::user()->ecole_id;
            }
        });
    }

    public function ecole(): BelongsTo
    {
        return $this->belongsTo(Ecole::class);
    }
}
