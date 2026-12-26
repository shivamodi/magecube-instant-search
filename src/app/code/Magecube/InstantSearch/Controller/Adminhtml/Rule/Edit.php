<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Controller\Adminhtml\Rule;

use Magecube\InstantSearch\Controller\Adminhtml\Rule;
use Magecube\InstantSearch\Model\RuleFactory;
use Magecube\InstantSearch\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\PageFactory;

class Edit extends Rule implements HttpGetActionInterface
{
    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        private readonly PageFactory $resultPageFactory,
        private readonly RuleFactory $ruleFactory,
        private readonly RuleResource $ruleResource
    ) {
        parent::__construct($context, $coreRegistry);
    }

    public function execute()
    {
        $id = (int) $this->getRequest()->getParam('rule_id');
        if ($id) {
            $rule = $this->ruleFactory->create();
            $this->ruleResource->load($rule, $id);
            if (!$rule->getRuleId()) {
                $this->messageManager->addErrorMessage(__('This search rule no longer exists.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/');
            }
            $this->coreRegistry->register('magecube_search_rule', $rule);
        }

        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('Magecube_InstantSearch::rules');
        $page->getConfig()->getTitle()->prepend($id ? __('Edit Search Rule') : __('New Search Rule'));
        return $page;
    }
}
