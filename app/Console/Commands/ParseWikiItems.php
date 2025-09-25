<?php

namespace App\Console\Commands;

use App\Jobs\ProcessWikiItemPage;
use App\Services\Wiki\ItemParserService;
use App\Services\Wiki\WikiFetchingService;
use Illuminate\Console\Command;

class ParseWikiItems extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wiki:parse-items {--page= : Parse a single page instead of the full category.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetches item data from the OSRS Wiki and saves it to the database.';

    public function __construct(
        private WikiFetchingService $fetchingService,
        private ItemParserService $parserService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting OSRS Wiki Item Parser...');
        $this->line('Fetching all item pages from the category...');
        $pages = $this->fetchingService->fetchAllPagesInCategory(config('osrs_wiki.categories.items'));

        if (empty($pages)) {
            $this->error('No pages found to dispatch.');
            return self::FAILURE;
        }

        $this->info(count($pages) . ' pages found. Dispatching jobs...');
        $progressBar = $this->output->createProgressBar(count($pages));
        $progressBar->start();

        foreach ($pages as $pageTitle) {
            ProcessWikiItemPage::dispatch($pageTitle);
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->info("\nAll jobs have been dispatched to the queue!");
        $this->warn("Run 'php artisan queue:work' to process them.");

        return self::SUCCESS;
    }
}
