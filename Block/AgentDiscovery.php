<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Block;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Selectika\AiCommerce\Model\Config;
use Selectika\AiCommerce\Model\DiscoveryLinks;
use Selectika\AiCommerce\Model\StoreDiscovery;

/**
 * Prints the agent discovery <link> tags in the head of the home page. Everything it uses is public store-view
 * configuration, so one rendering is valid for every visitor and may sit inside the full page cache.
 */
class AgentDiscovery extends Template implements IdentityInterface
{
    private const HOME_ACTION = 'cms_index_index';

    public function __construct(
        Template\Context $context,
        private StoreDiscovery $discovery,
        private DiscoveryLinks $links,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** The escaped tags, or '' when discovery is off, misconfigured or this is not the home page. */
    public function headHtml(): string
    {
        return $this->isHomePage() ? $this->links->headHtml($this->discovery->links()) : '';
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
        ]);
    }

    /** Block cache lifetime in seconds; the key above, not the lifetime, makes a changed setting visible. */
    protected function getCacheLifetime(): int
    {
        return 86400;
    }

    /**
     * Full page cache tags: saving a discovery setting cleans the pages that carry them (see Model\Config\DiscoveryCache).
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [DiscoveryLinks::CACHE_TAG, DiscoveryLinks::cacheTag((int) $this->discovery->settings()['storeId'])];
    }

    private function isHomePage(): bool
    {
        return $this->getRequest()->getFullActionName() === self::HOME_ACTION;
    }
}
