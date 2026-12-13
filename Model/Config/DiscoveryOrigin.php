<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Model\Config;

use Magento\Framework\Exception\LocalizedException;
use Selectika\AiCommerce\Model\DiscoveryLinks;

/** The commerce service origin of the discovery links: rejected on save unless it is a plain https origin. */
class DiscoveryOrigin extends DiscoveryCache
{
    public function beforeSave()
    {
        $value = trim((string) $this->getValue());
        if ($value !== '' && !(new DiscoveryLinks())->isHttpsBase($value)) {
            throw new LocalizedException(__('Use a public https:// origin without credentials, query or fragment, for example https://mcp.selectika.com.'));
        }
        return parent::beforeSave();
    }
}
