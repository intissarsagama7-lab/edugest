<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes, Auditable;

    // Les 6 rôles demandés dans l'énoncé
    public const ADMIN      = 'admin';
    public const DIRECTEUR  = 'directeur';
    public const ENSEIGNANT = 'enseignant';
    public const COMPTABLE  = 'comptable';
    public const PARENT     = 'parent';
    public const ELEVE      = 'eleve';

    public const ROLES = [
        self::ADMIN      => 'Administrateur',
        self::DIRECTEUR  => 'Directeur',
        self::ENSEIGNANT => 'Enseignant',
        self::COMPTABLE  => 'Comptable',
        self::PARENT     => 'Parent',
        self::ELEVE      => 'Élève',
    ];

    protected $fillable = ['ecole_id', 'name', 'email', 'telephone', 'role', 'actif', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed', // bcrypt automatique
            'actif'             => 'boolean',
        ];
    }

    public function ecole(): BelongsTo
    {
        return $this->belongsTo(Ecole::class);
    }

    public function enseignant(): HasOne
    {
        return $this->hasOne(Enseignant::class);
    }

    public function eleve(): HasOne
    {
        return $this->hasOne(Eleve::class);
    }

    /** Enfants d'un parent */
    public function enfants(): BelongsToMany
    {
        return $this->belongsToMany(Eleve::class, 'parent_eleve', 'parent_id', 'eleve_id')
            ->withPivot('lien')->withTimestamps();
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }
}
