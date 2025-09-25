<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Filters\Filter;

class AbbreviationSearchFilter implements Filter
{
    /**
     * @param Builder $query
     * @param mixed $value The search term from the user
     * @param string $property The property name (not used here)
     * @return Builder
     */
    public function __invoke(Builder $query, $value, string $property): Builder
    {
        // Sanitize and lowercase the search term
        $searchTerm = strtolower(trim($value));

        // Load our abbreviations map
        $abbreviations = config('osrs_abbreviations', []);

        // --- The Core Logic ---
        // 1. Check if the search term is a known abbreviation.
        if (array_key_exists($searchTerm, $abbreviations)) {
            $fullName = $abbreviations[$searchTerm];
            // If it is, perform a high-precision, exact-match search for the full name.
            return $query->where('name', $fullName);
        }

        // 2. If not, fall back to a standard, case-insensitive LIKE search.
        return $query->whereRaw('LOWER(name) LIKE ?', ["%{$searchTerm}%"]);
    }
}
