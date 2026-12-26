<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Plugin;

use Magecube\InstantSearch\Model\OpenSearch\Client;
use Magecube\InstantSearch\Model\ProductHydrator;
use Magecube\InstantSearch\Model\RuleMatcher;
use Magecube\InstantSearch\Model\SpellCorrector;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Search\RequestInterface as SearchRequestInterface;
use Magento\OpenSearch\SearchAdapter\Mapper;

class MapperPlugin
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RuleMatcher $ruleMatcher,
        private readonly SpellCorrector $spellCorrector,
        private readonly ProductHydrator $productHydrator,
        private readonly Client $client
    ) {
    }

    /**
     * @param array<string,mixed> $result
     * @return array<string,mixed>
     */
    public function afterBuildQuery(Mapper $subject, array $result, SearchRequestInterface $request): array
    {
        $queryText = $this->ruleMatcher->normalize((string) $this->request->getParam('q', ''));
        if ($queryText === '' || $request->getName() !== 'quick_search_container') {
            return $result;
        }

        $effective = $queryText;
        $rule = $this->ruleMatcher->match($queryText);
        $terms = $this->ruleMatcher->expandedTerms($queryText);

        if ($this->client->countMatches($queryText) === 0) {
            $corrected = $this->spellCorrector->correct($queryText);
            if ($corrected) {
                $effective = $corrected;
                $result = $this->replaceQueryText($result, $queryText, $corrected);
                $rule = $this->ruleMatcher->match($corrected) ?: $rule;
                $terms = $this->ruleMatcher->expandedTerms($corrected);
            }
        }

        $extraTerms = array_values(array_filter(
            $terms,
            static fn (string $term): bool => $term !== $effective
        ));
        if ($extraTerms !== []) {
            $result = $this->addSynonymClauses($result, $extraTerms);
        }

        if ($rule && $rule->getPinnedSkuList() !== []) {
            $ids = $this->productHydrator->idsFromSkus($rule->getPinnedSkuList());
            if ($ids !== []) {
                $result = $this->boostPinnedIds($result, $ids);
            }
        }

        return $result;
    }

    /**
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    private function replaceQueryText(array $query, string $from, string $to): array
    {
        array_walk_recursive($query, static function (&$value) use ($from, $to): void {
            if (is_string($value) && strcasecmp($value, $from) === 0) {
                $value = $to;
            }
        });
        return $query;
    }

    /**
     * @param array<string,mixed> $query
     * @param string[] $terms
     * @return array<string,mixed>
     */
    private function addSynonymClauses(array $query, array $terms): array
    {
        if (!isset($query['body']['query']) || !is_array($query['body']['query'])) {
            return $query;
        }

        $should = [];
        foreach ($terms as $term) {
            $should[] = ['match' => ['name' => ['query' => $term, 'boost' => 4]]];
            $should[] = ['match' => ['_search' => ['query' => $term, 'boost' => 2]]];
        }

        $original = $query['body']['query'];
        $query['body']['query'] = [
            'bool' => [
                'should' => array_merge([['bool' => ['must' => [$original]]]], $should),
                'minimum_should_match' => 1,
            ],
        ];

        return $query;
    }

    /**
     * @param array<string,mixed> $query
     * @param int[] $ids
     * @return array<string,mixed>
     */
    private function boostPinnedIds(array $query, array $ids): array
    {
        if (!isset($query['body']['query'])) {
            return $query;
        }

        $query['body']['query'] = [
            'function_score' => [
                'query' => $query['body']['query'],
                'functions' => [
                    [
                        'filter' => ['ids' => ['values' => array_map('strval', $ids)]],
                        'weight' => 80,
                    ],
                ],
                'boost_mode' => 'sum',
                'score_mode' => 'sum',
            ],
        ];

        return $query;
    }
}
