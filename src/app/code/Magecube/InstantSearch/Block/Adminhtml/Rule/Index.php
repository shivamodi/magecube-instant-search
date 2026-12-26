<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Block\Adminhtml\Rule;

use Magecube\InstantSearch\Model\ResourceModel\Rule\CollectionFactory;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

class Index extends Template
{
    public function __construct(
        Context $context,
        private readonly CollectionFactory $collectionFactory,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getRules()
    {
        $collection = $this->collectionFactory->create();
        $collection->setOrder('sort_order', 'ASC');
        return $collection;
    }

    public function getEditUrl(int $id): string
    {
        return $this->getUrl('*/*/edit', ['rule_id' => $id]);
    }

    public function getNewUrl(): string
    {
        return $this->getUrl('*/*/new');
    }

    public function getDeleteUrl(int $id): string
    {
        return $this->getUrl('*/*/delete', ['rule_id' => $id]);
    }
}
