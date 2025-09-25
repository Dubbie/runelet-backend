<?php

namespace App\Services\Wiki;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ItemParserService
{
    // --- Constants ---
    private const SKILLS_LIST = ['Attack', 'Strength', 'Defence', 'Ranged', 'Prayer', 'Magic', 'Runecraft', 'Hitpoints', 'Crafting', 'Mining', 'Smithing', 'Fishing', 'Cooking', 'Firemaking', 'Woodcutting', 'Agility', 'Herlore', 'Thieving', 'Fletching', 'Slayer', 'Farming', 'Construction', 'Hunter'];
    private const PROXIMITY_THRESHOLD = 35;
    private const CONTEXT_WINDOW = 40;
    private const POSITIVE_KEYWORDS = ['required', 'requires', 'level', 'wield', 'equip', 'wear', 'needed'];
    private const NEGATIVE_KEYWORDS = ['experience', ' xp', 'bonus'];

    /**
     * Parses the raw wikitext of an item page into a structured array.
     * This method ALWAYS returns an array of parsed item structures.
     * For single items, it will be an array with one element.
     * For multi-version items, it will contain an element for each version.
     *
     * @param string $rawWikiText
     * @return array|null Returns null only if the primary infobox cannot be parsed.
     */
    public function parse(string $rawWikiText): ?array
    {
        $itemInfobox = $this->extractInfoboxText($rawWikiText, 'Item');
        if (!$itemInfobox) return null;
        $itemParams = $this->extractParameters($itemInfobox);

        $equipmentInfobox = $this->extractInfoboxText($rawWikiText, 'Bonuses');
        $equipmentParams = $equipmentInfobox ? $this->extractParameters($equipmentInfobox) : [];

        // --- NEW: Detect if this is a multi-version item ---
        if (isset($itemParams['id1'])) {
            return $this->parseMultiVersionItem($itemParams, $equipmentParams, $rawWikiText);
        }

        // --- Fallback to original logic for single items ---
        return $this->parseSingleItem($itemParams, $equipmentParams, $rawWikiText);
    }

    /**
     * Handles the parsing logic for a single-item infobox.
     *
     * @return array An array containing a single item structure.
     */
    private function parseSingleItem(array $itemParams, array $equipmentParams, string $rawWikiText): array
    {
        if (empty($itemParams['id'])) {
            return []; // Cannot process a single item without a main ID
        }

        $itemData = $this->cleanAndMapItemData($itemParams);
        $equipmentData = !empty($equipmentParams) ? $this->cleanAndMapEquipmentData($equipmentParams) : null;
        $requirementsData = $this->parseAllRequirements($itemParams, $equipmentParams, $rawWikiText, $itemData['name']);

        return [
            [
                'item' => $itemData,
                'equipment' => $equipmentData,
                'requirements' => $requirementsData,
            ]
        ];
    }

    /**
     * Handles the parsing logic for a multi-version item infobox.
     *
     * @return array An array containing a parsed structure for each item version.
     */
    private function parseMultiVersionItem(array $itemParams, array $equipmentParams, string $rawWikiText): array
    {
        $parsedItems = [];
        $i = 1;

        // Loop as long as a version with a valid ID exists (e.g., id1, id2, ...)
        while (isset($itemParams["id{$i}"])) {
            // 1. Collect all base parameters (those without a number suffix)
            $baseItemParams = array_filter($itemParams, fn($key) => !preg_match('/^\D+\d+$/', $key), ARRAY_FILTER_USE_KEY);
            $baseEquipmentParams = array_filter($equipmentParams, fn($key) => !preg_match('/^\D+\d+$/', $key), ARRAY_FILTER_USE_KEY);

            // 2. Collect version-specific parameters and strip the number suffix
            $versionItemParams = $this->collectVersionParameters($itemParams, $i);
            $versionEquipmentParams = $this->collectVersionParameters($equipmentParams, $i);

            // 3. Merge base with version-specific (version-specific will overwrite)
            $finalItemParams = array_merge($baseItemParams, $versionItemParams);
            $finalEquipmentParams = array_merge($baseEquipmentParams, $versionEquipmentParams);

            // 4. Map the data just like a single item
            $itemData = $this->cleanAndMapItemData($finalItemParams);
            $equipmentData = !empty($finalEquipmentParams) ? $this->cleanAndMapEquipmentData($finalEquipmentParams) : null;
            $requirementsData = $this->parseAllRequirements($finalItemParams, $finalEquipmentParams, $rawWikiText, $itemData['name']);

            $parsedItems[] = [
                'item' => $itemData,
                'equipment' => $equipmentData,
                'requirements' => $requirementsData,
            ];

            $i++;
        }

        return $parsedItems;
    }

    /**
     * Helper to extract parameters for a specific version number (e.g., 'name1', 'id1').
     * It renames the keys to their base form ('name', 'id').
     */
    private function collectVersionParameters(array $params, int $versionIndex): array
    {
        $versionParams = [];
        foreach ($params as $key => $value) {
            // Check if the key ends with the version number (e.g., name1, image2)
            if (str_ends_with($key, (string)$versionIndex)) {
                $baseKey = rtrim($key, (string)$versionIndex);
                $versionParams[$baseKey] = $value;
            }
        }
        return $versionParams;
    }

    /**
     * Centralized requirement parsing logic.
     */
    private function parseAllRequirements(array $itemParams, array $equipmentParams, string $rawWikiText, string $itemName): array
    {
        $allParams = array_merge($itemParams, $equipmentParams);
        $requirementsData = $this->cleanAndMapRequirementsData($allParams);

        if (empty($requirementsData)) {
            Log::info("No structured requirements found for '{$itemName}'. Trying free-form text fallback.");
            $requirementsData = $this->parseRequirementsFromText($rawWikiText);
        }

        return $requirementsData;
    }


    private function cleanAndMapItemData(array $params): array
    {
        $ids = $this->cleanArray($params['id'] ?? null);
        $exchangeValue = $params['exchange'] ?? 'No';

        return [
            // NEW: Added version name field
            'version' => $this->cleanString($params['version'] ?? null),

            // Core Identifiers
            'item_id' => (int) ($ids[0] ?? 0),
            'name' => $this->cleanString($params['name'] ?? null),
            'examine' => $this->cleanString($params['examine'] ?? null),
            'image' => $this->cleanImage($params['image'] ?? null),

            // General Flags
            'members' => $this->toBoolean($params['members'] ?? 'No'),
            'tradeable' => $this->toBoolean($params['tradeable'] ?? 'No'),
            'equipable' => $this->toBoolean($params['equipable'] ?? 'No'),
            'stackable' => $this->toBoolean($params['stackable'] ?? 'No'),
            'noteable' => $this->toBoolean($params['noteable'] ?? 'Yes'),
            'bankable' => $this->toBoolean($params['bankable'] ?? 'Yes'),
            'alchable' => $this->toBoolean($params['alchable'] ?? 'Yes'),
            'is_quest_item' => ($params['quest'] ?? 'No') !== 'No',

            // Value & Economy
            'value' => (int) preg_replace('/[^\d]/', '', $params['value'] ?? '0'),
            'grand_exchange' => $this->toBoolean($exchangeValue),
            'ge_market' => $this->cleanString($exchangeValue === 'DMM' ? 'DMM' : null),

            // Physical Attributes
            'weight' => isset($params['weight']) ? (float) $params['weight'] : null,
            'edible' => $this->toBoolean($params['edible'] ?? 'No'),

            // Metadata
            'release_date' => $this->parseWikiDate($params['release'] ?? null),
            'release_update' => $this->cleanString($params['update'] ?? null),
            'removal_date' => $this->parseWikiDate($params['removal'] ?? null),
            'removal_update' => $this->cleanString($params['removalupdate'] ?? null),
            'respawn_ticks' => isset($params['respawn']) ? (int) $params['respawn'] : null,

            // Raw & Other Data
            'aka' => $this->cleanArray($params['aka'] ?? null),
            'options' => $this->cleanArray($params['options'] ?? null, '<br>'),
            'worn_options' => $this->cleanArray($params['wornoptions'] ?? null, '<br>'),
            'destroy_message' => $this->cleanString($params['destroy'] ?? null),
            'all_ids' => $ids,
        ];
    }

    /**
     * Loops through numbered req# parameters and parses them into a structured array.
     */
    private function cleanAndMapRequirementsData(array $params): array
    {
        $requirements = [];
        for ($i = 1; $i <= 10; $i++) { // Check for up to 10 requirements
            if (isset($params["req{$i}"])) {
                $requirementName = $this->cleanString($params["req{$i}"]);
                if (!$requirementName) continue; // Skip if empty after cleaning

                // CASE 1: It's a skill requirement (has a corresponding level#)
                if (isset($params["level{$i}"])) {
                    $requirements[] = [
                        'type' => 'skill',
                        'name' => $requirementName,
                        'level' => (int) $this->cleanString($params["level{$i}"])
                    ];
                }
                // CASE 2: It's a standalone requirement (likely a quest)
                else {
                    $requirements[] = [
                        'type' => 'quest', // We assume it's a quest for now
                        'name' => $requirementName,
                        'level' => null
                    ];
                }
            }
        }
        return $requirements;
    }

    /**
     * Cleans and maps the raw equipment parameters to a database-ready array.
     */
    private function cleanAndMapEquipmentData(array $params): array
    {
        return [
            'slot' => $this->cleanString($params['slot'] ?? 'none'),
            'attack_stab' => (int)($params['astab'] ?? 0),
            'attack_slash' => (int)($params['aslash'] ?? 0),
            'attack_crush' => (int)($params['acrush'] ?? 0),
            'attack_magic' => (int)($params['amagic'] ?? 0),
            'attack_ranged' => (int)($params['arange'] ?? 0),
            'defence_stab' => (int)($params['dstab'] ?? 0),
            'defence_slash' => (int)($params['dslash'] ?? 0),
            'defence_crush' => (int)($params['dcrush'] ?? 0),
            'defence_magic' => (int)($params['dmagic'] ?? 0),
            'defence_ranged' => (int)($params['drange'] ?? 0),
            'melee_strength' => (int)($params['str'] ?? 0),
            'ranged_strength' => (int)($params['rstr'] ?? 0),
            'magic_damage' => (int)($params['mdmg'] ?? 0),
            'prayer' => (int)($params['prayer'] ?? 0),
            'speed' => isset($params['speed']) ? (int)$params['speed'] : null,
            'attack_range' => isset($params['attackrange']) ? (int)$params['attackrange'] : null,
        ];
    }

    // --- Helper Methods ---

    private function toBoolean(string $value): bool
    {
        return strtolower(trim($value)) === 'yes';
    }

    private function cleanString(?string $value): ?string
    {
        if ($value === null) return null;
        // Remove wiki links ([[ ]]), templates ({{ }}), and HTML tags
        $value = preg_replace('/\[\[(?:[^|]+\|)?([^\]]+)\]\]/i', '$1', $value);
        $value = preg_replace('/\{\{.*?\}\}/', '', $value);
        $value = strip_tags($value);
        return trim($value) ?: null;
    }

    private function cleanArray(?string $value, string $delimiter = ','): ?array
    {
        if ($value === null) return null;
        $items = array_map('trim', explode($delimiter, $this->cleanString($value)));
        return array_filter($items); // Remove any empty elements
    }

    private function cleanImage(?string $value): ?string
    {
        if ($value === null) return null;
        // Extracts "Abyssal_whip.png" from "[[File:Abyssal whip.png]]"
        preg_match('/\[\[File:(.*?)\]\]/i', $value, $matches);
        return $matches[1] ?? null;
    }

    private function parseWikiDate(?string $dateString): ?string
    {
        if ($dateString === null) return null;
        try {
            // Cleans strings like "[[10 January]] [[2005]]"
            $cleaned = str_replace(['[[', ']]'], '', $dateString);
            return Carbon::parse($cleaned)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function extractInfoboxText(string $rawWikiText, string $infoboxType): ?string
    {
        $pattern = "/\{\{Infobox {$infoboxType}(.+?)\n\}\}/is";
        preg_match($pattern, $rawWikiText, $matches);
        return $matches[1] ?? null;
    }

    private function extractParameters(string $infoboxText): array
    {
        // This method is generic and works for both infoboxes, so no change is needed.
        $params = [];
        $lines = preg_split('/^\s*\|/m', $infoboxText);
        foreach ($lines as $line) {
            if (Str::contains($line, '=')) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                if ($key && $value) {
                    $params[$key] = $value;
                }
            }
        }
        return $params;
    }

    /**
     * Fallback method to parse requirements from free-form wikitext.
     * This version pre-processes the text to remove noise before running regex.
     *
     * @param string $rawWikiText
     * @return array
     */
    private function parseRequirementsFromText(string $rawWikiText): array
    {
        // --- Stage 1: Pre-process and Sanitize the Text ---
        $cleanText = preg_replace('/\{\{.*?\}\}/s', '', $rawWikiText);
        $cleanText = preg_replace('/\[\[File:.*?\]\]/i', '', $cleanText);
        $cleanText = preg_replace('/\[\[(?:[^|\]]+\|)?([^\]]+)\]\]/', '$1', $cleanText);
        $cleanText = str_replace(["'''", "''"], '', $cleanText);
        $cleanText = trim(preg_replace('/\s+/', ' ', $cleanText));
        $introText = substr($cleanText, 0, 500);

        // --- Stage 2: Find all potential keywords and their locations ---
        $skillsRegex = '/\b(' . implode('|', self::SKILLS_LIST) . ')\b/i';
        preg_match_all($skillsRegex, $introText, $skillMatches, PREG_OFFSET_CAPTURE);
        preg_match_all('/\b(\d{1,2})\b/', $introText, $levelMatches, PREG_OFFSET_CAPTURE);

        // --- Stage 3: Validate potential matches by context ---
        $foundRequirements = [];
        $alreadyFoundSkills = []; // To prevent multiple requirements for the same skill

        if (empty($skillMatches[0]) || empty($levelMatches[0])) {
            return [];
        }

        foreach ($skillMatches[0] as $skillMatch) {
            $skillName = ucfirst(strtolower($skillMatch[0]));
            $skillPosition = $skillMatch[1];

            // Skip if we already have a valid requirement for this skill
            if (in_array($skillName, $alreadyFoundSkills)) continue;

            foreach ($levelMatches[0] as $levelMatch) {
                $levelValue = (int)$levelMatch[0];
                $levelPosition = $levelMatch[1];

                // Check 1: Are they close to each other?
                if (abs($skillPosition - $levelPosition) < self::PROXIMITY_THRESHOLD) {
                    // Extract the context snippet surrounding the match
                    $start = max(0, min($skillPosition, $levelPosition) - self::CONTEXT_WINDOW);
                    $end = min(strlen($introText), max($skillPosition, $levelPosition) + self::CONTEXT_WINDOW);
                    $context = substr($introText, $start, $end - $start);

                    // Check 2: Does the context contain a negative keyword?
                    foreach (self::NEGATIVE_KEYWORDS as $keyword) {
                        if (stripos($context, $keyword) !== false) {
                            continue 2; // continue the outer loop
                        }
                    }

                    // Check 3: Does the context contain a positive keyword?
                    foreach (self::POSITIVE_KEYWORDS as $keyword) {
                        if (stripos($context, $keyword) !== false) {
                            $foundRequirements[] = ['type' => 'skill', 'name' => $skillName, 'level' => $levelValue];
                            $alreadyFoundSkills[] = $skillName; // Mark this skill as done
                            continue 2; // Found a valid requirement, move to the next skill
                        }
                    }
                }
            }
        }

        $finalRequirements = array_values(array_unique($foundRequirements, SORT_REGULAR));
        return $finalRequirements;
    }
}
