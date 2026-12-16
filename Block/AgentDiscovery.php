<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Block;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Selectika\AiCommerce\Model\Config;
use Selectika\AiCommerce\Model\DiscoveryLinks;
use Selectika\AiCommerce\Model\StoreDiscovery;

/**
 * Prints store links on the home page and a Markdown alternate on eligible catalog pages.
 * Only public store configuration and the catalog product enter the full page cache.
 */
class AgentDiscovery extends Template implements IdentityInterface
{
    private const HOME_ACTION = 'cms_index_index';
    private const PRODUCT_ACTION = 'catalog_product_view';

    public function __construct(
        Template\Context $context,
        private StoreDiscovery $discovery,
        private DiscoveryLinks $links,
        private Registry $registry,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** The escaped tags, or an empty string when the page or store view is ineligible. */
    public function headHtml(): string
    {
        if ($this->getRequest()->getFullActionName() === self::HOME_ACTION) {
            return $this->links->headHtml($this->discovery->links());
        }
        $product = $this->currentProduct();
        if (!$product) {
            return '';
        }
        $settings = $this->discovery->settings();
        if (!$settings['productMarkdown'] || (int) $product->getStoreId() !== $settings['storeId']
            || (int) $product->getStatus() !== Status::STATUS_ENABLED
            || !in_array((int) $product->getVisibility(), [
                Visibility::VISIBILITY_IN_CATALOG, Visibility::VISIBILITY_IN_SEARCH, Visibility::VISIBILITY_BOTH,
            ], true)
            || !in_array($product->getTypeId(), ['simple', 'configurable', 'virtual', 'downloadable'], true)) {
            return '';
        }
        // The standard CatalogRows feed maps parent_sku to mId. A configurator may change the
        // computed SKU for a shopper's selected options, so read the persisted parent value.
        $sku = $product->getData('sku');
        return is_string($sku) ? $this->links->productHeadHtml($settings, $sku) : '';
    }

    /**
     * Store view, every setting the output depends on and the module version: changing one produces a new key, so a
     * block cache entry can never show an old setting.
     *
     * @return array<int|string, string|int>
     */
    public function getCacheKeyInfo(): array
    {
        $settings = $this->discovery->settings();
        $product = $this->currentProduct();
        return array_merge(parent::getCacheKeyInfo(), [
            'selectika_agent_discovery',
            (int) $settings['storeId'],
            $settings['enabled'] ? '1' : '0',
            $settings['retailer'],
            $settings['mcpOrigin'],
            $settings['storefrontDocuments'],
            $settings['storefront'],
            Config::VERSION,
            (string) $this->getRequest()->getFullActionName(),
            $product ? (int) $product->getId() : 0,
            $product ? hash('sha256', $this->headHtml()) : '',
        ]);
    }

    /** Keep the product tag in full page cache only. Avoid a second block cache entry per SKU. */
    protected function getCacheLifetime(): ?int
    {
        return $this->getRequest()->getFullActionName() === self::HOME_ACTION ? 86400 : null;
    }

    /**
     * Full page cache tags: saving a discovery setting cleans the pages that carry them (see Model\Config\DiscoveryCache).
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        $tags = [DiscoveryLinks::CACHE_TAG, DiscoveryLinks::cacheTag((int) $this->discovery->settings()['storeId'])];
        $product = $this->currentProduct();
        if ($product) {
            $tags[] = Product::CACHE_TAG . '_' . (int) $product->getId();
        }
        return $tags;
    }

    private function currentProduct(): ?Product
    {
        if ($this->getRequest()->getFullActionName() !== self::PRODUCT_ACTION) {
            return null;
        }
        $product = $this->registry->registry('current_product');
        return $product instanceof Product && (int) $product->getId() > 0 ? $product : null;
    }
}
