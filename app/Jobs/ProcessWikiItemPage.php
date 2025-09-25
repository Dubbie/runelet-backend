<?php

namespace App\Jobs;

use App\Models\Item;
use App\Services\Wiki\ItemParserService;
use App\Services\Wiki\WikiFetchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ProcessWikiItemPage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 10;

    /**
     * The number of seconds to wait before retrying the job.
     * This will automatically increase on subsequent failures.
     *
     * @var int
     */
    public int $backoff = 60; // Start with a 60-second wait

    /**
     * The maximum number of seconds the job can run before timing out.
     *
     * @var int
     */
    public int $timeout = 120;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $pageTitle)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(
        WikiFetchingService $fetchingService,
        ItemParserService $parserService
    ): void {
        try {
            $rawText = $fetchingService->fetchRawWikiText($this->pageTitle);

            // The parser now returns an array of items, or null.
            $parsedItems = $parserService->parse($rawText);

            if (empty($parsedItems)) {
                Log::warning("Could not parse any valid items from page in job: {$this->pageTitle}");
                return; // Stop execution if parsing failed completely
            }

            // --- Loop through each parsed item and save it ---
            foreach ($parsedItems as $parsedData) {
                if ($parsedData && !empty($parsedData['item']['item_id'])) {
                    $this->saveParsedData($parsedData, $this->pageTitle);
                } else {
                    // This log helps catch if one variant in a set fails to parse
                    Log::warning("A variant on page '{$this->pageTitle}' was parsed without a valid item ID.");
                }
            }

            // Your successful sleep call to pace the queue
            usleep(250000);
        } catch (Throwable $e) {
            $exceptionWithContext = new \Exception(
                "Job failed for page '{$this->pageTitle}': " . $e->getMessage(),
                $e->getCode(),
                $e
            );

            Log::error($exceptionWithContext->getMessage());
            $this->fail($exceptionWithContext);
        }
    }

    private function saveParsedData(array $data, string $wikiPageTitle): void
    {
        DB::transaction(function () use ($data, $wikiPageTitle) {
            $itemData = array_merge($data['item'], ['wiki_url' => config('osrs_wiki.base_url') . '/w/' . Str::replace(' ', '_', $wikiPageTitle)]);
            $item = Item::updateOrCreate(['item_id' => $itemData['item_id']], $itemData);
            if (!empty($data['equipment'])) {
                $item->equipmentStat()->updateOrCreate(['item_id' => $item->id], $data['equipment']);
            }
            if (isset($data['requirements'])) {
                $item->itemRequirements()->delete();
                if (!empty($data['requirements'])) {
                    $item->itemRequirements()->createMany($data['requirements']);
                }
            }
        });
    }
}
