<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentStat extends Model
{
    protected $guarded = ['id'];

    /**
     * Get the item that these stats belong to.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
