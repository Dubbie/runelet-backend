<?php

namespace App\Services\Wiki;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use Exception;
use Symfony\Component\DomCrawler\Crawler;

class WikiFetchingService
{
    protected PendingRequest $client;

    /**
     * The maximum number of redirects to follow before failing.
     */
    private const MAX_REDIRECTS = 5;

    public function __construct()
    {
        $this->client = Http::baseUrl(config('osrs_wiki.base_url'))
            ->withHeaders(['User-Agent' => config('osrs_wiki.user_agent')])
            ->timeout(15)
            ->retry(3, 100);
    }

    /**
     * Fetches the raw wikitext for a given page title.
     * This method will automatically follow wikitext #REDIRECTs.
     *
     * @param string $pageTitle
     * @return string
     * @throws Exception
     */
    public function fetchRawWikiText(string $pageTitle): string
    {
        $redirectCount = 0;

        // Loop to handle potential redirects.
        while ($redirectCount < self::MAX_REDIRECTS) {
            $urlEncodedPageTitle = str_replace(' ', '_', $pageTitle);
            $path = '/w/' . $urlEncodedPageTitle;

            $response = $this->client->get($path, ['action' => 'raw']);
            $response->throw();
            $body = $response->body();

            // Check if the body contains a redirect instruction.
            // Regex captures the new page title from inside [[...]]. 'i' for case-insensitive.
            if (preg_match('/^#REDIRECT\s*\[\[(.*?)\]\]/i', $body, $matches)) {
                // It's a redirect. Update the pageTitle and loop again.
                $pageTitle = trim($matches[1]);
                $redirectCount++;
            } else {
                // Not a redirect. We have the final content.
                return $body;
            }
        }

        // If we exit the loop, it means we hit the redirect limit.
        throw new Exception("Exceeded maximum redirect limit ({$redirectCount}) for page: {$pageTitle}");
    }

    /**
     * Fetches all page titles from a given category by scraping the category pages.
     * This method handles pagination by following the "next page" links.
     *
     * @param string $categoryName
     * @return array
     * @throws Exception
     */
    public function fetchAllPagesInCategory(string $categoryName): array
    {
        $allPageTitles = [];
        $categoryPath = '/w/' . str_replace(' ', '_', $categoryName);
        $nextUrl = config('osrs_wiki.base_url') . $categoryPath;

        do {
            // Fetch the HTML content of the current category page.
            $html = $this->client->get($nextUrl)->body();
            $crawler = new Crawler($html, $nextUrl);

            // Scrape all item links from the main content area of the category page.
            // The links are inside a div with the ID `mw-pages`.
            $pageTitlesOnPage = $crawler
                ->filter('#mw-pages .mw-category-group ul li a')
                ->each(function (Crawler $node) {
                    return $node->text(); // Get the text of the link, which is the page title.
                });

            // Add the found titles to our main list.
            $allPageTitles = array_merge($allPageTitles, $pageTitlesOnPage);

            // Find the "next page" link to continue to the next set of results.
            $nextPageLink = $crawler->filter('a:contains("next page")');

            if ($nextPageLink->count() > 0) {
                // The ->link()->getUri() method gets the full, absolute URL.
                $nextUrl = $nextPageLink->link()->getUri();
            } else {
                // If no "next page" link is found, we are on the last page.
                $nextUrl = null;
            }
        } while ($nextUrl); // Continue looping as long as we have a next page URL.

        return $allPageTitles;
    }
}
