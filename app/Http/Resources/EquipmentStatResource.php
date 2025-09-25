<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentStatResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'slot' => $this->slot,
            'attack_stab' => $this->attack_stab,
            'attack_slash' => $this->attack_slash,
            'attack_crush' => $this->attack_crush,
            'attack_magic' => $this->attack_magic,
            'attack_ranged' => $this->attack_ranged,
            'defence_stab' => $this->defence_stab,
            'defence_slash' => $this->defence_slash,
            'defence_crush' => $this->defence_crush,
            'defence_magic' => $this->defence_magic,
            'defence_ranged' => $this->defence_ranged,
            'melee_strength' => $this->melee_strength,
            'ranged_strength' => $this->ranged_strength,
            'magic_damage' => $this->magic_damage,
            'prayer' => $this->prayer,
            'speed' => $this->speed,
        ];
    }
}
