<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Controller\Adminhtml\Rule;

use Magecube\InstantSearch\Controller\Adminhtml\Rule;
use Magecube\InstantSearch\Model\RuleFactory;
use Magecube\InstantSearch\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\App\Action\HttpPostActionInterface;

class Save extends Rule implements HttpPostActionInterface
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
        $data = (array) $this->getRequest()->getPostValue();
        $redirect = $this->resultRedirectFactory->create();
        if ($data === []) {
            return $redirect->setPath('*/*/');
        }

        try {
            $id = (int) ($data['rule_id'] ?? 0);
            $rule = $this->ruleFactory->create();
            if ($id) {
                $this->ruleResource->load($rule, $id);
            }
            $query = strtolower(trim((string) ($data['query_text'] ?? '')));
            if ($query === '') {
                throw new \InvalidArgumentException('Search query is required.');
            }
            $rule->addData([
                'query_text' => $query,
                'synonyms' => trim((string) ($data['synonyms'] ?? '')),
                'redirect_url' => trim((string) ($data['redirect_url'] ?? '')),
                'pinned_skus' => trim((string) ($data['pinned_skus'] ?? '')),
                'is_active' => !empty($data['is_active']) ? 1 : 0,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);
            $this->ruleResource->save($rule);
            $this->messageManager->addSuccessMessage(__('Search rule saved.'));
            return $redirect->setPath('*/*/edit', ['rule_id' => $rule->getRuleId()]);
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $redirect->setPath('*/*/edit', ['rule_id' => (int) ($data['rule_id'] ?? 0)]);
        }
    }
}
