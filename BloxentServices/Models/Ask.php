<?php

namespace Paymenter\Extensions\Others\BloxentServices\Models;

use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Something that does not happen at once: a pause that is paid first, another owner, or cancelling when the team looks at it first. */
class Ask extends Model
{
    /** open: waits for the customer or a friend. waits: for the team. */
    public const array ALIVE = ['open', 'waits'];

    protected $table = 'ext_bloxent_services_asks';

    protected $guarded = [];

    protected $casts = ['what' => 'array', 'dies_at' => 'datetime'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public static function of(Service $service, string $kind): ?self
    {
        return self::where(['service_id' => $service->id, 'kind' => $kind])->whereIn('state', self::ALIVE)->where(fn ($query) => $query->where('state', 'waits')->orWhereNull('dies_at')->orWhere('dies_at', '>', now()))->latest('id')->first();
    }
}
