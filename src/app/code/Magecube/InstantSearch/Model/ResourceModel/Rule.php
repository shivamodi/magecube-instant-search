<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Rule extends AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('magecube_search_rule', 'rule_id');
    }
}
