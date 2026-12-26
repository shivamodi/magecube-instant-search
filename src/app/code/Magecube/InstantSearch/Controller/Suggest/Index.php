<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Controller\Suggest;

use Magecube\InstantSearch\Model\SuggestService;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Search\Helper\Data as SearchHelper;

class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly SuggestService $suggestService,
        private readonly SearchHelper $searchHelper
    ) {
    }

    public function execute()
    {
        $query = trim((string) $this->request->getParam('q', ''));
        $result = $this->jsonFactory->create();
        $min = (int) $this->searchHelper->getMinQueryLength();
        if (mb_strlen($query) < max(2, $min > 0 ? min($min, 2) : 2)) {
            return $result->setData([
                'query' => $query,
                'products' => [],
                'categories' => [],
                'brands' => [],
                'total' => 0,
            ]);
        }

        return $result->setData($this->suggestService->suggest($query));
    }
}
