<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Model;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The discovery settings of the current store view. The head block and the Link header observer both read it,
 * so the two channels cannot drift. It uses only the store view and its public settings: no session, customer or cart.
 */
class StoreDiscovery
{
    public function __construct(
        private Config $config,
        private DiscoveryLinks $links,
        private StoreManagerInterface $stores,
        private LlmsText $llmsText
    ) {
    }

    /**
     * @return array{enabled: bool, retailer: string, mcpOrigin: string, storefrontDocuments: string, serveLlmsTxt: bool, productMarkdown: bool, storefront: string, storeId: int}
     */
    public function settings(): array
    {
        $store = $this->stores->getStore();
        $storeId = (int) $store->getId();
        return $this->config->agentDiscovery($storeId) + [
            // The secure base URL is configuration; the request's own host is never used.
            'storefront' => (string) $store->getBaseUrl(UrlInterface::URL_TYPE_WEB, true),
            'storeId' => $storeId,
        ];
    }

    /**
     * @param list<string> $presentRels Relations already provided on the channel being rendered.
     * @return list<array{rel: string, href: string, type: string}>
     */
    public function links(array $presentRels = []): array
    {
        return $this->links->forStore($this->settings(), $presentRels);
    }

    /**
     * The text of this store view's `/llms.txt`, or null when the page must not exist (discovery or the document is off,
     * or an origin is not plain https). The store name is the one customers see ("Store Information" name, else the
     * store group name).
     */
    public function llmsTxt(): ?string
    {
        return $this->llmsText->forStore($this->settings(), (string) $this->stores->getStore()->getFrontendName());
    }
}
