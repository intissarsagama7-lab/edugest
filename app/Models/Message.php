<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToEcole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use BelongsToEcole;

    protected $table = 'messages';

    protected $fillable = ['ecole_id', 'sender_id', 'eleve_id', 'objet', 'corps', 'pieces_jointes', 'categorie', 'statut', 'sent_at'];

    protected function casts(): array
    {
        return [
            'pieces_jointes' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    /** Un message envoyé est immuable (cahier des charges §10.2) */
    protected static function booted(): void
    {
        static::updating(function (Message $m) {
            if ($m->getOriginal('statut') !== 'brouillon' && ! $m->isDirty('statut')) {
                throw new \LogicException('Un message envoyé ne peut pas être modifié.');
            }
        });
        static::deleting(function (Message $m) {
            if ($m->statut !== 'brouillon') {
                throw new \LogicException('Un message envoyé ne peut pas être supprimé.');
            }
        });
    }
}
