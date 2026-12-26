<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model;

use Magecube\InstantSearch\Model\ResourceModel\Rule\CollectionFactory;

class RuleMatcher
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    public function match(string $query): ?Rule
    {
        $normalized = $this->normalize($query);
        if ($normalized === '') {
            return null;
        }

        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('is_active', 1);
        $collection->setOrder('sort_order', 'ASC');

        foreach ($collection as $rule) {
            if (!$rule instanceof Rule) {
                continue;
            }
            if ($this->normalize($rule->getQueryText()) === $normalized) {
                return $rule;
            }
            if (in_array($normalized, $rule->getSynonymList(), true)) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * @return string[]
     */
    public function expandedTerms(string $query): array
    {
        $normalized = $this->normalize($query);
        $terms = $normalized !== '' ? [$normalized] : [];
        $rule = $this->match($query);
        if ($rule === null) {
            return $terms;
        }

        $terms[] = $this->normalize($rule->getQueryText());
        foreach ($rule->getSynonymList() as $synonym) {
            $terms[] = $synonym;
        }

        return array_values(array_unique(array_filter($terms)));
    }

    public function normalize(string $query): string
    {
        $query = strtolower(trim($query));
        $query = preg_replace('/\s+/', ' ', $query) ?? $query;
        return $query;
    }
}
