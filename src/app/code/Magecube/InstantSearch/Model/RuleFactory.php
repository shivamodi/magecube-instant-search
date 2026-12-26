<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model;

use Magento\Framework\ObjectManagerInterface;

class RuleFactory
{
    public function __construct(
        private readonly ObjectManagerInterface $objectManager
    ) {
    }

    public function create(array $data = []): Rule
    {
        return $this->objectManager->create(Rule::class, $data);
    }
}
