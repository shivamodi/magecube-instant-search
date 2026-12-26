<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Controller\Adminhtml\Rule;

use Magecube\InstantSearch\Controller\Adminhtml\Rule;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\PageFactory;

class Index extends Rule implements HttpGetActionInterface
{
    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        private readonly PageFactory $resultPageFactory
    ) {
        parent::__construct($context, $coreRegistry);
    }

    public function execute()
    {
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('Magecube_InstantSearch::rules');
        $page->getConfig()->getTitle()->prepend(__('Search Merchandising'));
        return $page;
    }
}
