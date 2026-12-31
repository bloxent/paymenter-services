<?php

namespace Paymenter\Extensions\Others\BloxentServices\Models;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Somebody wanted to go: why, and what came of it. */
class Leaving extends Model
{
    protected $table = 'ext_bloxent_services_leavings';

    protected $guarded = [];

    protected $casts = [];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(Reason::class);
    }
}
