<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'item_id' => $this->item_id,
            'name' => $this->name,
            'examine' => $this->examine,
            'image_url' => $this->getImageUrl(),
            'flags' => [
                'is_members' => $this->members,
                'is_tradeable' => $this->tradeable,
                'is_equipable' => $this->equipable,
                'is_stackable' => $this->stackable,
                'is_noteable' => $this->noteable,
            ],
            'wiki_url' => $this->wiki_url,

            'equipment_stats' => EquipmentStatResource::make($this->whenLoaded('equipmentStat')),
            'requirements' => ItemRequirementResource::collection($this->whenLoaded('itemRequirements')),
        ];
    }

    /**
     * Constructs the full image URL for the item.
     *
     * @return string|null
     */
    private function getImageUrl(): ?string
    {
        // Return null if the item has no image filename.
        if (!$this->image) {
            return null;
        }

        $baseUrl = config('osrs_wiki.base_url');
        // Wiki URLs replace spaces with underscores.
        $encodedFilename = str_replace(' ', '_', $this->image);

        // The standard path for images on a MediaWiki site.
        return "{$baseUrl}/images/{$encodedFilename}";
    }
}
