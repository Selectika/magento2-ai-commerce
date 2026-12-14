<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Model;

/**
 * The store's own `/llms.txt`: a short index that points agents at the retailer's Selectika-hosted connection.
 *
 * It states no capability: which tools exist for a store follows its current setup, so the file links the hosted
 * capabilities document instead of listing tools that may be off. It depends on the store view and its public settings
 * only (no session, customer, cart or request host), so one store view always answers the same text. Dependency-free,
 * like DiscoveryLinks, so it runs without Magento.
 */
class LlmsText
{
    private const NAME_LIMIT = 100;

    public function __construct(private DiscoveryLinks $links)
    {
    }

    /**
     * @param array{enabled?: bool, serveLlmsTxt?: bool, retailer?: string, mcpOrigin?: string, storefrontDocuments?: string, storefront?: string} $settings
     * @return string|null Null unless discovery and the document are both on and every origin is a plain https URL.
     */
    public function forStore(array $settings, string $storeName): ?string
    {
        if (empty($settings['serveLlmsTxt'])) {
            return null;
        }
        $links = $this->links->forStore($settings);
        if ($links === []) {
            return null;
        }
        $retailer = trim((string) ($settings['retailer'] ?? ''));
        $origin = trim((string) ($settings['mcpOrigin'] ?? ''));
        $base = $this->links->retailerBase($origin === '' ? DiscoveryLinks::DEFAULT_MCP_ORIGIN : $origin, $retailer);
        $storefront = $this->links->origin((string) ($settings['storefront'] ?? ''));
        if ($base === null || $storefront === '') {
            return null;
        }
        $href = array_column($links, 'href', 'rel');
        $name = $this->displayName($storeName, $retailer);

        return implode("\n", [
            '# ' . $name,
            '',
            '> ' . $name . ' is an online store. This index points AI agents to the store\'s Selectika shopping connection, '
                . 'hosted by Selectika. The tools available for this store depend on its current setup: read the capabilities '
                . 'document instead of assuming.',
            '',
            '## Connection',
            '',
            '- [Capabilities](' . $base . '/capabilities.json): enabled capabilities and public access state',
            '- [Shopping MCP, Streamable HTTP, POST only](' . $base . '/mcp): retailer-scoped tools; call tools/list for schemas',
            '- [REST API, OpenAPI 3.1](' . $href['service-desc'] . '): the same operations over HTTP POST',
            '- [API catalog, RFC 9727](' . $href['api-catalog'] . '): linkset of this retailer\'s REST API and MCP endpoint',
            '- [Agent instructions](' . $href['service-doc'] . '): rules for using this connection',
            '',
            '## Store',
            '',
            '- [Storefront](' . $storefront . '/)',
            '',
            '## Optional',
            '',
            '- [Full instructions](' . $base . '/llms-full.txt): this index with the complete agent instructions',
            '',
        ]);
    }

    /** The store name as one safe Markdown line: control characters, brackets and angle brackets removed, length capped. */
    private function displayName(string $storeName, string $retailer): string
    {
        return $this->line($storeName) ?: $this->line($retailer);
    }

    private function line(string $text): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F\[\]()<>]+/u', ' ', $text);
        return is_string($clean) ? mb_substr(trim((string) preg_replace('/\s+/u', ' ', $clean)), 0, self::NAME_LIMIT) : '';
    }
}
