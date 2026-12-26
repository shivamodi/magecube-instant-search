<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Block\Adminhtml\Rule;

use Magecube\InstantSearch\Model\Rule;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;

class Edit extends Template
{
    public function __construct(
        Context $context,
        private readonly Registry $coreRegistry,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getRule(): ?Rule
    {
        $rule = $this->coreRegistry->registry('magecube_search_rule');
        return $rule instanceof Rule ? $rule : null;
    }

    public function getSaveUrl(): string
    {
        return $this->getUrl('*/*/save');
    }

    public function getBackUrl(): string
    {
        return $this->getUrl('*/*/');
    }
}
