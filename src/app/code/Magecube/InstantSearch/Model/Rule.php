<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model;

use Magecube\InstantSearch\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\Model\AbstractModel;

class Rule extends AbstractModel
{
    protected function _construct(): void
    {
        $this->_init(RuleResource::class);
    }

    public function getRuleId(): ?int
    {
        $id = $this->getData('rule_id');
        return $id !== null ? (int) $id : null;
    }

    public function getQueryText(): string
    {
        return (string) $this->getData('query_text');
    }

    public function getSynonyms(): string
    {
        return (string) $this->getData('synonyms');
    }

    /**
     * @return string[]
     */
    public function getSynonymList(): array
    {
        return $this->splitList($this->getSynonyms());
    }

    public function getRedirectUrl(): string
    {
        return (string) $this->getData('redirect_url');
    }

    public function getPinnedSkus(): string
    {
        return (string) $this->getData('pinned_skus');
    }

    /**
     * @return string[]
     */
    public function getPinnedSkuList(): array
    {
        return $this->splitList($this->getPinnedSkus());
    }

    public function isActive(): bool
    {
        return (bool) $this->getData('is_active');
    }

    /**
     * @return string[]
     */
    private function splitList(string $value): array
    {
        $parts = preg_split('/\s*,\s*/', strtolower(trim($value))) ?: [];
        return array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));
    }
}
