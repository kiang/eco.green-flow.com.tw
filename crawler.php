<?php

require 'vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class EcoCrawler
{
    private $client;
    private $baseUrl = 'https://eco.green-flow.com.tw/oapi';

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 30,
            'verify' => false,
        ]);
    }

    public function crawl()
    {
        echo "Starting crawler...\n";

        $page = 0;
        $hasMore = true;
        $allCaseIds = [];

        // Fetch all pages
        while ($hasMore) {
            echo "Fetching page {$page}...\n";

            try {
                $response = $this->client->get("{$this->baseUrl}/cases", [
                    'query' => [
                        'page' => $page,
                        'size' => 25,
                        'direction' => 'ASC',
                        'property' => 'id'
                    ]
                ]);

                $data = json_decode($response->getBody()->getContents(), true);

                // Save page data
                $pageFile = "raw/page/page_{$page}.json";
                file_put_contents($pageFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                echo "Saved {$pageFile}\n";

                // Extract case IDs
                if (isset($data['resources']) && is_array($data['resources'])) {
                    foreach ($data['resources'] as $case) {
                        if (isset($case['id'])) {
                            $allCaseIds[] = $case['id'];
                        }
                    }

                    // Check if there are more pages
                    $currentCount = count($allCaseIds);
                    $totalCount = isset($data['total']) ? $data['total'] : 0;

                    if ($currentCount < $totalCount) {
                        $page++;
                    } else {
                        $hasMore = false;
                    }
                } else {
                    $hasMore = false;
                }

                // Be nice to the server
                usleep(500000); // 0.5 second delay

            } catch (GuzzleException $e) {
                echo "Error fetching page {$page}: " . $e->getMessage() . "\n";
                $hasMore = false;
            }
        }

        echo "\nFound " . count($allCaseIds) . " cases. Fetching details...\n\n";

        // Fetch details for each case
        foreach ($allCaseIds as $index => $caseId) {
            echo "Fetching case {$caseId} (" . ($index + 1) . "/" . count($allCaseIds) . ")...\n";

            try {
                $response = $this->client->get("{$this->baseUrl}/cases/{$caseId}");
                $data = json_decode($response->getBody()->getContents(), true);

                // Save case detail
                $caseFile = "raw/case/{$caseId}.json";
                file_put_contents($caseFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                echo "Saved {$caseFile}\n";

                // Be nice to the server
                usleep(500000); // 0.5 second delay

            } catch (GuzzleException $e) {
                echo "Error fetching case {$caseId}: " . $e->getMessage() . "\n";
            }
        }

        echo "\nCrawling completed!\n";
    }
}

// Run the crawler
$crawler = new EcoCrawler();
$crawler->crawl();
