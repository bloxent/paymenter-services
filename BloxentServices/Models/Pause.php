<?php

namespace Paymenter\Extensions\Others\BloxentServices\Models;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A service that rests: its server is off and its paid days wait. */
class Pause extends Model
{
    protected $table = 'ext_bloxent_services_pauses';

    protected $guarded = [];

    protected $casts = ['until' => 'datetime', 'held_to' => 'date', 'ended_at' => 'datetime', 'is_locked' => 'boolean'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
