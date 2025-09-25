<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemRequirement extends Model
{
    protected $guarded = ['id'];

    /**
     * Get the item that this requirement belongs to.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
