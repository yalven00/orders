<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;

class ManticoreSearchService
{
    private string $index = 'orders_index';

    public function __construct(
        private Connection $manticoreConnection,
        private LoggerInterface $logger
    ) {}

    public function search(string $query, int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;

        try {
            $sql = "SELECT *, WEIGHT() as weight 
                    FROM {$this->index} 
                    WHERE MATCH(?) 
                    ORDER BY weight DESC, ordered_at DESC 
                    LIMIT {$offset}, {$perPage}
                    OPTION ranker=proximity_bm25";

            $results = $this->manticoreConnection->fetchAllAssociative($sql, [$query]);

            $total = $this->getTotalCount($query);

            return [
                'data' => $results,
                'meta' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage),
                    'query' => $query
                ]
            ];
        } catch (\Exception $e) {
            $this->logger->error('Manticore search error', [
                'error' => $e->getMessage(),
                'query' => $query
            ]);
            
            return [
                'data' => [],
                'meta' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => 0,
                    'total_pages' => 0,
                    'query' => $query
                ]
            ];
        }
    }

    private function getTotalCount(string $query): int
    {
        try {
            $sql = "SELECT COUNT(*) as total FROM {$this->index} WHERE MATCH(?)";
            $result = $this->manticoreConnection->fetchAssociative($sql, [$query]);
            return $result['total'] ?? 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function updateIndex(array $orderData): void
    {
        try {
            $sql = "REPLACE INTO {$this->index} 
                    (id, article, factory_name, collection_name, customer_name, status, ordered_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $this->manticoreConnection->executeStatement($sql, [
                $orderData['id'],
                $orderData['article'],
                $orderData['factory_name'],
                $orderData['collection_name'],
                $orderData['customer_name'],
                $orderData['status'],
                $orderData['ordered_at']
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Failed to update Manticore index', [
                'error' => $e->getMessage(),
                'order_id' => $orderData['id'] ?? 'unknown'
            ]);
        }
    }

    public function initializeIndex(): void
    {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS {$this->index} (
                id BIGINT,
                article TEXT,
                factory_name TEXT,
                collection_name TEXT,
                customer_name TEXT,
                status TEXT,
                ordered_at TIMESTAMP
            ) html_strip='1' morphology='stem_en, stem_ru' min_word_len='2'";

            $this->manticoreConnection->executeStatement($sql);
        } catch (\Exception $e) {
            $this->logger->error('Failed to initialize Manticore index', [
                'error' => $e->getMessage()
            ]);
        }
    }
}