<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Observer;

use Magecube\InstantSearch\Model\RuleMatcher;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;

class RedirectSearch implements ObserverInterface
{
    public function __construct(
        private readonly RuleMatcher $ruleMatcher,
        private readonly UrlInterface $url,
        private readonly HttpResponse $response,
        private readonly ActionFlag $actionFlag
    ) {
    }

    public function execute(Observer $observer): void
    {
        $query = $this->ruleMatcher->normalize((string) $observer->getEvent()->getRequest()->getParam('q', ''));
        $rule = $this->ruleMatcher->match($query);
        if ($rule === null || $rule->getRedirectUrl() === '') {
            return;
        }

        $target = $rule->getRedirectUrl();
        if (!preg_match('#^https?://#i', $target)) {
            $target = rtrim($this->url->getBaseUrl(), '/') . '/' . ltrim($target, '/');
        }

        $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
        $this->response->setRedirect($target);
    }
}
