<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Item extends Model
{
    use HasUuid;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'members' => 'boolean',
        'tradeable' => 'boolean',
        'equipable' => 'boolean',
        'stackable' => 'boolean',
        'noteable' => 'boolean',
        'bankable' => 'boolean',
        'alchable' => 'boolean',
        'is_quest_item' => 'boolean',
        'grand_exchange' => 'boolean',
        'edible' => 'boolean',
        'release_date' => 'date',
        'removal_date' => 'date',
        'aka' => 'array',
        'options' => 'array',
        'worn_options' => 'array',
        'all_ids' => 'array',
    ];

    /**
     * Eager load the equipment stats relationship by default.
     * This is highly efficient for an API.
     *
     * @var array
     */
    protected $with = ['equipmentStat'];

    protected static function booted()
    {
        static::creating(function (Item $item) {
            $item->update(['uuid' => Str::uuid()->toString()]);
        });
    }

    /**
     * Get the equipment stats associated with the item.
     */
    public function equipmentStat(): HasOne
    {
        return $this->hasOne(EquipmentStat::class);
    }

    /**
     * Get the skill requirements for the item.
     */
    public function itemRequirements(): HasMany
    {
        return $this->hasMany(ItemRequirement::class);
    }
}
