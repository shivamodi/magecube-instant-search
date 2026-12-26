<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model;

use Magecube\InstantSearch\Model\OpenSearch\Client;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\UrlInterface;
use Magento\Search\Helper\Data as SearchHelper;
use Magento\Store\Model\StoreManagerInterface;

class SuggestService
{
    public function __construct(
        private readonly Client $client,
        private readonly RuleMatcher $ruleMatcher,
        private readonly SpellCorrector $spellCorrector,
        private readonly ProductHydrator $productHydrator,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly SearchHelper $searchHelper,
        private readonly UrlInterface $url,
        private readonly ModuleManager $moduleManager
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function suggest(string $query): array
    {
        $normalized = $this->ruleMatcher->normalize($query);
        $rule = $this->ruleMatcher->match($normalized);
        $corrected = $this->spellCorrector->correct($normalized);
        $searchTerm = $corrected ?: $normalized;
        $terms = $this->ruleMatcher->expandedTerms($searchTerm);
        if ($corrected) {
            $terms[] = $normalized;
            $terms = array_values(array_unique($terms));
        }

        $productIds = $this->searchProductIds($terms !== [] ? $terms : [$searchTerm]);
        $pinnedSkus = $rule ? $rule->getPinnedSkuList() : [];
        $products = $this->productHydrator->hydrate($productIds, $pinnedSkus, 8);

        return [
            'query' => $query,
            'corrected' => $corrected,
            'redirect' => $rule && $rule->getRedirectUrl() !== '' ? $this->absoluteUrl($rule->getRedirectUrl()) : null,
            'result_url' => $this->searchHelper->getResultUrl($corrected ?: $query),
            'total' => count($productIds),
            'products' => $products,
            'categories' => $this->searchCategories($searchTerm),
            'brands' => $this->searchBrands($searchTerm),
        ];
    }

    /**
     * @param string[] $terms
     * @return int[]
     */
    private function searchProductIds(array $terms): array
    {
        $should = [];
        foreach ($terms as $index => $term) {
            $boost = $index === 0 ? 3 : 1.5;
            $should[] = [
                'multi_match' => [
                    'query' => $term,
                    'fields' => ['name^5', 'sku^4', 'manufacturer_value^2', '_search'],
                    'type' => 'best_fields',
                    'operator' => 'and',
                    'boost' => $boost,
                ],
            ];
            $should[] = [
                'multi_match' => [
                    'query' => $term,
                    'fields' => ['name^4', 'sku^3', '_search'],
                    'type' => 'phrase_prefix',
                    'boost' => $boost,
                ],
            ];
            $should[] = [
                'multi_match' => [
                    'query' => $term,
                    'fields' => ['name^3', '_search'],
                    'fuzziness' => 'AUTO',
                    'prefix_length' => 1,
                    'boost' => 0.6,
                ],
            ];
        }

        $response = $this->client->search([
            'size' => 12,
            'track_total_hits' => true,
            '_source' => ['sku', 'name'],
            'query' => [
                'bool' => [
                    'should' => $should,
                    'minimum_should_match' => 1,
                    'filter' => $this->client->catalogFilters(),
                ],
            ],
        ]);

        $ids = [];
        foreach ($response['hits']['hits'] ?? [] as $hit) {
            $ids[] = (int) ($hit['_id'] ?? 0);
        }
        return array_values(array_filter($ids));
    }

    /**
     * @return array<int,array{name:string,url:string}>
     */
    private function searchCategories(string $term): array
    {
        $collection = $this->categoryCollectionFactory->create();
        $collection->setStoreId((int) $this->storeManager->getStore()->getId());
        $collection->addAttributeToSelect(['name', 'url_key', 'is_active']);
        $collection->addAttributeToFilter('is_active', 1);
        $collection->addAttributeToFilter('name', ['like' => '%' . $term . '%']);
        $collection->addFieldToFilter('level', ['gt' => 1]);
        $collection->setPageSize(12);

        $items = [];
        $pattern = '/\b' . preg_quote($term, '/') . '/i';
        foreach ($collection as $category) {
            $name = (string) $category->getName();
            if (!preg_match($pattern, $name)) {
                continue;
            }
            $items[] = [
                'name' => $name,
                'url' => (string) $category->getUrl(),
            ];
            if (count($items) >= 4) {
                break;
            }
        }
        return $items;
    }

    /**
     * @return array<int,array{name:string,url:string}>
     */
    private function searchBrands(string $term): array
    {
        if ($this->moduleManager->isEnabled('Magecube_ShopByBrand')) {
            try {
                $repository = \Magento\Framework\App\ObjectManager::getInstance()
                    ->get(\Magecube\ShopByBrand\Api\BrandRepositoryInterface::class);
                $items = [];
                foreach ($repository->getActiveList() as $brand) {
                    if (!str_contains(strtolower($brand->getName()), strtolower($term))) {
                        continue;
                    }
                    $items[] = [
                        'name' => $brand->getName(),
                        'url' => $this->url->getUrl('brands/' . $brand->getSlug()),
                    ];
                    if (count($items) >= 4) {
                        break;
                    }
                }
                if ($items !== []) {
                    return $items;
                }
            } catch (\Throwable) {
                // Shop by Brand is optional.
            }
        }

        $response = $this->client->search([
            'size' => 0,
            'query' => [
                'bool' => [
                    'must' => [
                        ['match' => ['manufacturer_value' => $term]],
                    ],
                    'filter' => $this->client->catalogFilters(),
                ],
            ],
            'aggs' => [
                'brands' => [
                    'terms' => [
                        'field' => 'manufacturer',
                        'size' => 8,
                    ],
                ],
            ],
        ]);

        $items = [];
        foreach ($response['aggregations']['brands']['buckets'] ?? [] as $bucket) {
            $name = (string) ($bucket['key'] ?? '');
            if ($name === '') {
                continue;
            }
            $items[] = [
                'name' => $name,
                'url' => $this->searchHelper->getResultUrl($name),
            ];
        }
        return $items;
    }

    private function absoluteUrl(string $url): string
    {
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        return rtrim($this->url->getBaseUrl(), '/') . '/' . ltrim($url, '/');
    }
}
