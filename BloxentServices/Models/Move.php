<?php

namespace Paymenter\Extensions\Others\BloxentServices\Models;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Days somebody pays for, so that a service ends on another day. A line of a bill points at it. */
class Move extends Model
{
    protected $table = 'ext_bloxent_services_moves';

    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
