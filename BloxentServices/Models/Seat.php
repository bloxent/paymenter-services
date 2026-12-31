<?php

namespace Paymenter\Extensions\Others\BloxentServices\Models;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Somebody the owner lets into one service. */
class Seat extends Model
{
    protected $table = 'ext_bloxent_services_seats';

    protected $guarded = [];

    protected $casts = ['rights' => 'array', 'dies_at' => 'datetime'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
