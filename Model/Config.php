<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const VERSION = '0.2.0';
    public const CONSENT_COOKIE = 'selectika_analytics_consent';

    public function __construct(private ScopeConfigInterface $config, private EncryptorInterface $encryptor)
    {
    }

    public function value(string $path, int $storeId): string
    {
        return trim((string) $this->config->getValue('selectika/' . $path, ScopeInterface::SCOPE_STORE, $storeId));
    }

    public function enabled(string $path, int $storeId): bool
    {
        return $this->value('connection/enabled', $storeId) === '1' && $this->value($path, $storeId) === '1';
    }

    public function token(int $storeId): string
    {
        return $this->encryptor->decrypt($this->value('catalog/feed_token', $storeId));
    }

    public function agentCartToken(int $storeId): string
    {
        return $this->encryptor->decrypt($this->value('agent_commerce/cart_api_token', $storeId));
    }

    public function agentToken(int $storeId): string
    {
        return $this->encryptor->decrypt($this->value('agent_commerce/token', $storeId));
    }

    /**
     * Public discovery settings for one store view. Both the connection and discovery must be active.
     *
     * @return array{enabled: bool, retailer: string, mcpOrigin: string, storefrontDocuments: string, serveLlmsTxt: bool, productMarkdown: bool}
     */
    public function agentDiscovery(int $storeId): array
    {
        $enabled = $this->enabled('agent_discovery/enabled', $storeId);
        return [
            'enabled' => $enabled,
            'productMarkdown' => $enabled && $this->value('catalog/enabled', $storeId) === '1'
                && $this->value('agent_discovery/product_markdown', $storeId) === '1',
            'retailer' => $this->value('connection/retailer_name', $storeId),
            'mcpOrigin' => $this->value('agent_discovery/mcp_origin', $storeId),
            'storefrontDocuments' => $this->value('agent_discovery/storefront_documents', $storeId),
            // Whether this module answers /llms.txt itself. Only acts together with `enabled`.
            'serveLlmsTxt' => $this->enabled('agent_discovery/serve_llms_txt', $storeId),
        ];
    }

    public function requiresConsent(int $storeId): bool
    {
        return $this->value('storefront/require_consent', $storeId) !== '0';
    }

    public function attributeCode(string $setting, int $storeId, string $fallback): string
    {
        $code = $this->value('catalog/' . $setting, $storeId);
        return preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $code) === 1 ? $code : $fallback;
    }

    /** @return string[] */
    public function extraAttributes(int $storeId): array
    {
        return array_slice(array_values(array_unique(array_filter(
            array_map('trim', explode(',', $this->value('catalog/extra_attributes', $storeId))),
            static fn (string $value): bool => preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $value) === 1
        ))), 0, 30);
    }
}
