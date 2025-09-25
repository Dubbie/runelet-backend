<?php

namespace App\Http\Controllers\Api\V1;

use App\Filters\AbbreviationSearchFilter;
use App\Http\Controllers\Controller;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ItemController extends Controller
{
    /**
     * A hardcoded list of all relevant rune item IDs.
     * This ensures we only ever return the items we want for the rune pouch.
     * The order here will be respected in the API response.
     */
    private const RUNE_IDS = [
        // Elemental Runes
        556, // Air rune
        555, // Water rune
        554, // Fire rune
        557, // Earth rune
        558, // Mind rune
        559, // Body rune
        562, // Chaos rune
        560, // Death rune
        565, // Blood rune
        566, // Soul rune
        561, // Nature rune
        563, // Law rune
        564, // Cosmic rune
        9075, // Astral rune
        4695, // Mist rune
        4696, // Dust rune
        4698, // Mud rune
        4697, // Smoke rune
        4694, // Steam rune
        4699, // Lava rune
        21880, // Wrath rune
        30843 // Aether Rune
    ];

    /**
     * Display a paginated list of items, with support for searching and sorting.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = QueryBuilder::for(Item::class)
            ->with(['equipmentStat', 'itemRequirements']) // Eager-load relationships
            ->allowedFilters([
                AllowedFilter::custom('search', new AbbreviationSearchFilter()),

                // We can easily add more filters later if needed
                // AllowedFilter::exact('is_members', 'members'),
            ])
            ->allowedSorts(['name'])
            ->paginate(25)
            ->appends($request->query());

        return ItemResource::collection($items);
    }

    /**
     * Display a specific list of all available runes for the rune pouch modal.
     */
    public function runes(): AnonymousResourceCollection
    {
        $runeIds = self::RUNE_IDS;

        // Use a raw order by statement to enforce the specific order of the RUNE_IDS array.
        // This ensures the frontend gets a consistent, predictable order every time.
        $order = 'FIELD(id, ' . implode(',', $runeIds) . ')';

        $runes = Item::whereIn('item_id', $runeIds)
            ->orderByRaw($order)
            ->get();

        return ItemResource::collection($runes);
    }
}
