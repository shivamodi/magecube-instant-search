<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Controller\Adminhtml\Rule;

use Magecube\InstantSearch\Controller\Adminhtml\Rule;
use Magecube\InstantSearch\Model\RuleFactory;
use Magecube\InstantSearch\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\App\Action\HttpPostActionInterface;

class Delete extends Rule implements HttpPostActionInterface
{
    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        private readonly RuleFactory $ruleFactory,
        private readonly RuleResource $ruleResource
    ) {
        parent::__construct($context, $coreRegistry);
    }

    public function execute()
    {
        $id = (int) $this->getRequest()->getParam('rule_id');
        $redirect = $this->resultRedirectFactory->create();
        try {
            $rule = $this->ruleFactory->create();
            $this->ruleResource->load($rule, $id);
            if ($rule->getRuleId()) {
                $this->ruleResource->delete($rule);
            }
            $this->messageManager->addSuccessMessage(__('Search rule deleted.'));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }
        return $redirect->setPath('*/*/');
    }
}
