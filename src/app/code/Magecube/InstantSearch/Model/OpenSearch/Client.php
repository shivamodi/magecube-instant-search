<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model\OpenSearch;

use Magento\Elasticsearch\SearchAdapter\ConnectionManager;
use Magento\Elasticsearch\SearchAdapter\SearchIndexNameResolver;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class Client
{
    public function __construct(
        private readonly ConnectionManager $connectionManager,
        private readonly SearchIndexNameResolver $indexNameResolver,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger
    ) {
    }

    public function getIndexName(): string
    {
        $storeId = (int) $this->storeManager->getStore()->getId();
        return $this->indexNameResolver->getIndexName($storeId, 'catalogsearch_fulltext');
    }

    /**
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    public function search(array $body): array
    {
        try {
            return $this->connectionManager->getConnection()->query([
                'index' => $this->getIndexName(),
                'body' => $body,
            ]);
        } catch (\Throwable $e) {
            $this->logger->warning('Magecube Instant Search query failed: ' . $e->getMessage());
            return [];
        }
    }

    public function countMatches(string $term): int
    {
        $response = $this->search([
            'size' => 0,
            'track_total_hits' => true,
            'query' => [
                'bool' => [
                    'must' => [
                        ['multi_match' => [
                            'query' => $term,
                            'fields' => ['name^5', 'sku^3', '_search'],
                            'operator' => 'and',
                        ]],
                    ],
                    'filter' => $this->catalogFilters(),
                ],
            ],
        ]);

        return (int) ($response['hits']['total']['value'] ?? 0);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function catalogFilters(): array
    {
        return [
            ['term' => ['status' => 1]],
            ['terms' => ['visibility' => [3, 4]]],
        ];
    }
}
