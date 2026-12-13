<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Model\Config;

use Magento\Framework\App\Config\Value;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Store\Model\ScopeInterface;
use Selectika\AiCommerce\Model\DiscoveryLinks;

/**
 * Backend model for every setting the home page discovery links depend on. Magento dispatches `clean_cache_by_tags` with
 * a saved model that has identities, so saving such a setting cleans the full page cache entries tagged by
 * Block\AgentDiscovery: the store view's own tag for a store-view value, all discovery pages for a default or website
 * value. The stored value itself is handled exactly as by Magento's default backend model.
 */
class DiscoveryCache extends Value implements IdentityInterface
{
    /** @return string[] */
    public function getIdentities(): array
    {
        return $this->getScope() === ScopeInterface::SCOPE_STORES
            ? [DiscoveryLinks::cacheTag((int) $this->getScopeId())]
            : [DiscoveryLinks::CACHE_TAG];
    }
}
