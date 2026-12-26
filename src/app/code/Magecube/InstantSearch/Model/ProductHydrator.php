<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model;

use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;
use Magento\Store\Model\StoreManagerInterface;

class ProductHydrator
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly ImageHelper $imageHelper,
        private readonly PriceHelper $priceHelper,
        private readonly StoreManagerInterface $storeManager,
        private readonly Visibility $visibility
    ) {
    }

    /**
     * @param int[] $ids
     * @param string[] $pinnedSkus
     * @return array<int,array<string,mixed>>
     */
    public function hydrate(array $ids, array $pinnedSkus = [], int $limit = 8): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $pinnedIds = $this->idsFromSkus($pinnedSkus);
        $orderedIds = array_values(array_unique(array_merge($pinnedIds, $ids)));
        if ($orderedIds === []) {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $collection->setStoreId((int) $this->storeManager->getStore()->getId());
        $collection->addAttributeToSelect(['name', 'small_image', 'thumbnail', 'price', 'special_price', 'url_key']);
        $collection->addIdFilter($orderedIds);
        $collection->addAttributeToFilter('status', 1);
        $collection->setVisibility($this->visibility->getVisibleInSearchIds());
        $collection->addPriceData();

        $byId = [];
        foreach ($collection as $product) {
            $byId[(int) $product->getId()] = $product;
        }

        $items = [];
        foreach ($orderedIds as $id) {
            if (!isset($byId[$id])) {
                continue;
            }
            $product = $byId[$id];
            $price = (float) $product->getFinalPrice();
            if ($price <= 0) {
                $price = (float) ($product->getMinPrice() ?: $product->getData('min_price') ?: 0);
            }
            $items[] = [
                'id' => $id,
                'sku' => (string) $product->getSku(),
                'name' => html_entity_decode((string) $product->getName(), ENT_QUOTES | ENT_HTML5),
                'url' => (string) $product->getProductUrl(),
                'image' => $this->imageHelper->init($product, 'product_thumbnail_image')->getUrl(),
                'price' => $this->priceHelper->currency($price, true, false),
                'pinned' => in_array($id, $pinnedIds, true),
            ];
            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * @param string[] $skus
     * @return int[]
     */
    public function idsFromSkus(array $skus): array
    {
        $skus = array_values(array_filter(array_map('trim', $skus)));
        if ($skus === []) {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $collection->addAttributeToFilter('sku', ['in' => $skus]);
        $ids = [];
        $map = [];
        foreach ($collection as $product) {
            $map[strtolower((string) $product->getSku())] = (int) $product->getId();
        }
        foreach ($skus as $sku) {
            $key = strtolower($sku);
            if (isset($map[$key])) {
                $ids[] = $map[$key];
            }
        }
        return $ids;
    }
}
