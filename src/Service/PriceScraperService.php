<?php

namespace App\Service;

use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

class PriceScraperService
{
    private string $baseUrl = 'https://tile.expert';

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger
    ) {}

    public function getPrice(string $factory, string $collection, string $article): ?array
    {
        try {
            $url = $this->buildUrl($factory, $collection, $article);
            
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 30,
                'max_redirects' => 5,
            ]);

            if ($response->getStatusCode() !== 200) {
                $this->logger->warning('Failed to fetch price from {url}', [
                    'url' => $url,
                    'status' => $response->getStatusCode(),
                    'factory' => $factory,
                    'collection' => $collection,
                    'article' => $article
                ]);
                return null;
            }

            $content = $response->getContent();
            $price = $this->extractPrice($content);

            if ($price === null) {
                $this->logger->warning('Price not found on page', [
                    'factory' => $factory,
                    'collection' => $collection,
                    'article' => $article
                ]);
                return null;
            }

            return [
                'price' => $price,
                'factory' => $factory,
                'collection' => $collection,
                'article' => $article,
                'currency' => 'EUR'
            ];

        } catch (\Exception $e) {
            $this->logger->error('Error scraping price', [
                'error' => $e->getMessage(),
                'factory' => $factory,
                'collection' => $collection,
                'article' => $article
            ]);
            return null;
        }
    }

    private function buildUrl(string $factory, string $collection, string $article): string
    {
        return "{$this->baseUrl}/fr/tile/{$factory}/{$collection}/a/{$article}";
    }

    private function extractPrice(string $html): ?float
    {
        $crawler = new Crawler($html);

        $priceSelectors = [
            '.price',
            '[data-price]',
            '.product-price',
            '.current-price',
            'meta[property="product:price:amount"]',
        ];

        foreach ($priceSelectors as $selector) {
            try {
                $priceElement = $crawler->filter($selector)->first();
                if ($priceElement->count() > 0) {
                    $priceText = $priceElement->attr('content') ?? $priceElement->text();
                    $price = $this->parsePrice($priceText);
                    if ($price !== null) {
                        return $price;
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return null;
    }

    private function parsePrice(string $priceText): ?float
    {
        $cleaned = preg_replace('/[^\d,.]/', '', $priceText);
        $cleaned = str_replace(',', '.', $cleaned);
        
        if (preg_match('/\d+\.?\d*/', $cleaned, $matches)) {
            return (float) $matches[0];
        }

        return null;
    }
}