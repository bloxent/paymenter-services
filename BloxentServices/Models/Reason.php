<?php

namespace Paymenter\Extensions\Others\BloxentServices\Models;

use Illuminate\Database\Eloquent\Model;

/** Why somebody goes, and what the shop offers then. */
class Reason extends Model
{
    public const array OFFERS = ['none' => 'Nothing', 'percent' => 'Less on the next bills', 'pause' => 'A pause instead', 'ticket' => 'Write to us'];

    protected $table = 'ext_bloxent_services_reasons';

    protected $guarded = [];

    protected $casts = ['is_on' => 'boolean', 'percent' => 'integer', 'bills' => 'integer'];

    /** In the shop's own words, or in ours in the language of the page. */
    public function said(): string
    {
        return $this->name ?: ($this->key ? __('bxservices::t.why_'.$this->key) : '?');
    }
}
