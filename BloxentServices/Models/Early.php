<?php

namespace Paymenter\Extensions\Others\BloxentServices\Models;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A bill somebody asked for before its time. */
class Early extends Model
{
    protected $table = 'ext_bloxent_services_early';

    protected $primaryKey = 'invoice_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = [];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
