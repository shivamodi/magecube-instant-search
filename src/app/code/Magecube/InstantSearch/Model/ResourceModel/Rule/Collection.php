<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model\ResourceModel\Rule;

use Magecube\InstantSearch\Model\Rule;
use Magecube\InstantSearch\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(Rule::class, RuleResource::class);
    }
}
