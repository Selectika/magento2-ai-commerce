<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Model;

use InvalidArgumentException;

/**
 * Store and product discovery links for AI agents.
 *
 * Mirrors `agentDiscoveryLinks` in `@slk/lib_gam/agent-commerce` and its PHP twin
 * `plugins/custom/agent-commerce/php/DiscoveryLinks.php`. It reads nothing from Magento, so every rule runs without a
 * framework. The same page in one store view gives the same output for every visitor.
 */
class DiscoveryLinks
{
    public const DEFAULT_MCP_ORIGIN = 'https://mcp.selectika.com';

    /** Root documents a storefront may answer itself. Anything else always links to the hosted copy. */
    public const STOREFRONT_DOCUMENTS = ['agents.md', 'llms.txt'];

    /** Full page cache tag carried by the discovery block and cleaned when a discovery setting is saved. */
    public const CACHE_TAG = 'selectika_agent_discovery';

    /** @return string The store-view tag, for a setting saved at store-view scope. */
    public static function cacheTag(int $storeId): string
    {
        return self::CACHE_TAG . '_' . $storeId;
    }

    /**
     * The four links. Empty unless both origins are plain https (no credentials, query or fragment) and the retailer
     * is a usable name: a broken setting prints nothing, never a half-valid tag.
     *
     * @param list<string> $storefrontDocuments Root documents the storefront really answers ('agents.md', 'llms.txt').
     * @param list<string> $presentRels Relations already provided elsewhere on the same channel; they are not repeated.
     * @return list<array{rel: string, href: string, type: string}>
     */
    public function links(
        string $storefront,
        string $mcpOrigin,
        string $retailer,
        array $storefrontDocuments = [],
        array $presentRels = []
    ): array {
        $store = $this->httpsBase($storefront);
        $base = $this->retailerBase($mcpOrigin, $retailer);
        if ($store === null || $base === null) {
            return [];
        }
        $own = static fn (string $document): bool => in_array($document, $storefrontDocuments, true);
        $links = [
            ['rel' => 'service-desc', 'href' => $base . '/openapi.json', 'type' => 'application/json'],
            ['rel' => 'service-doc', 'href' => ($own('agents.md') ? $store : $base) . '/agents.md', 'type' => 'text/markdown'],
            ['rel' => 'describedby', 'href' => ($own('llms.txt') ? $store : $base) . '/llms.txt', 'type' => 'text/plain'],
            // RFC 9727 linkset of the retailer's public APIs; always the hosted copy, a storefront rarely allows /.well-known.
            ['rel' => 'api-catalog', 'href' => $base . '/api-catalog', 'type' => 'application/linkset+json'],
        ];
        $present = array_fill_keys(array_map('strtolower', $presentRels), true);
        $result = [];
        foreach ($links as $link) {
            if (!isset($present[$link['rel']])) {
                $result[] = $link;
                $present[$link['rel']] = true;
            }
        }
        return $result;
    }

    /**
     * `<origin>/retailers/<retailer>` on the commerce service: where every hosted document and endpoint of the retailer
     * lives. Null unless the origin is a plain https base and the retailer is a usable name.
     */
    public function retailerBase(string $mcpOrigin, string $retailer): ?string
    {
        $service = $this->httpsBase($mcpOrigin);
        // "." and ".." survive rawurlencode and would resolve to another path on the commerce host.
        if ($service === null || $retailer === '' || $retailer === '.' || $retailer === '..') {
            return null;
        }
        return $service . '/retailers/' . rawurlencode($retailer);
    }

    /**
     * The links for one store view, from its public settings.
     *
     * @param array{enabled?: bool, retailer?: string, mcpOrigin?: string, storefrontDocuments?: string, storefront?: string} $settings
     *        `storefront` is the store view's base URL; documents are linked at its origin root.
     * @param list<string> $presentRels
     * @return list<array{rel: string, href: string, type: string}>
     */
    public function forStore(array $settings, array $presentRels = []): array
    {
        if (empty($settings['enabled'])) {
            return [];
        }
        $retailer = trim((string) ($settings['retailer'] ?? ''));
        $origin = trim((string) ($settings['mcpOrigin'] ?? ''));
        $storefront = $this->origin((string) ($settings['storefront'] ?? ''));
        if ($retailer === '' || $storefront === '') {
            return [];
        }
        return $this->links(
            $storefront,
            $origin === '' ? self::DEFAULT_MCP_ORIGIN : $origin,
            $retailer,
            $this->storefrontDocuments((string) ($settings['storefrontDocuments'] ?? '')),
            $presentRels
        );
    }

    /** An exact catalog ID, encoded once. Leave ownership of the server-rendered link with Magento. */
    public function productHeadHtml(array $settings, string $itemId): string
    {
        if (empty($settings['enabled']) || empty($settings['productMarkdown'])
            || $this->origin((string) ($settings['storefront'] ?? '')) === '') {
            return '';
        }
        $retailer = trim((string) ($settings['retailer'] ?? ''));
        $origin = trim((string) ($settings['mcpOrigin'] ?? ''));
        // The commerce host counts UTF-16 code units, two bytes each. Reject malformed UTF-8 before converting.
        if (preg_match('~[\p{Cc}/\\\\]~u', $retailer) !== 0 || preg_match('~[\p{Cc}/\\\\]~u', $itemId) !== 0
            || preg_match('/^[\s\x{FEFF}]*$/u', $itemId) || $itemId === '.' || $itemId === '..'
            || strlen(mb_convert_encoding($itemId, 'UTF-16LE', 'UTF-8')) > 400) {
            return '';
        }
        $base = $this->retailerBase($origin === '' ? self::DEFAULT_MCP_ORIGIN : $origin, $retailer);
        if ($base === null) {
            return '';
        }
        return '<link rel="alternate" type="text/markdown" title="Product information and recommendations" href="'
            . $this->escape($base . '/products/' . rawurlencode($itemId) . '.md') . '">';
    }

    /**
     * Documents listed in the "served by this store" setting: allowlisted, unique, canonical order. Unknown words are ignored.
     *
     * @return list<string>
     */
    public function storefrontDocuments(string $setting): array
    {
        $listed = array_map('strtolower', preg_split('/[\s,;]+/', $setting, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        return array_values(array_intersect(self::STOREFRONT_DOCUMENTS, $listed));
    }

    /** `https://host[:port]` of an https URL, or '' for anything else. */
    public function origin(string $url): string
    {
        $base = $this->httpsBase($url);
        $parts = $base === null ? false : parse_url($base);
        if (!is_array($parts)) {
            return '';
        }
        return 'https://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /** Whether a commerce service origin is acceptable: plain https, no credentials, query or fragment. */
    public function isHttpsBase(string $value): bool
    {
        return $this->httpsBase($value) !== null;
    }

    /**
     * `<link>` tags for the home page head. Every attribute is escaped here, so this string is what is printed. A cached
     * copy of the page keeps these tags, unlike response headers.
     *
     * @param list<array{rel: string, href: string, type: string}> $links
     */
    public function headHtml(array $links): string
    {
        $tags = [];
        foreach ($links as $link) {
            $tags[] = '<link rel="' . $this->escape($link['rel']) . '" href="' . $this->escape($link['href'])
                . '" type="' . $this->escape($link['type']) . '">';
        }
        return implode("\n", $tags);
    }

    /**
     * One RFC 8288 `Link` header value per link.
     *
     * @param list<array{rel: string, href: string, type: string}> $links
     * @return list<string>
     * @throws InvalidArgumentException when a value could not be a single header field safely
     */
    public function linkHeaderValues(array $links): array
    {
        $values = [];
        foreach ($links as $link) {
            if (preg_match('/[<>"\s]/', $link['href']) || preg_match('/["\r\n]/', $link['rel'] . $link['type'])) {
                throw new InvalidArgumentException('Unsafe discovery link');
            }
            $values[] = '<' . $link['href'] . '>; rel="' . $link['rel'] . '"; type="' . $link['type'] . '"';
        }
        return $values;
    }

    /**
     * The single `Link` header field to send: values already on the response first, then ours, joined with ", " (RFC 8288
     * section 3). PHP's response object sends a header name that is not a multiple-value header once, so several
     * separate `Link` lines would leave only the last one on the wire.
     *
     * @param list<string> $existingValues
     * @param list<array{rel: string, href: string, type: string}> $links
     */
    public function mergeLinkHeader(array $existingValues, array $links): string
    {
        $values = [];
        foreach ($existingValues as $value) {
            $value = trim((string) $value);
            if ($value !== '') {
                $values[] = $value;
            }
        }
        return implode(', ', array_merge($values, $this->linkHeaderValues($links)));
    }

    /**
     * Relations named by existing `Link` header values (each value may itself hold a comma-separated list).
     *
     * @param list<string> $headerValues
     * @return list<string> Lower-case, unique.
     */
    public function presentRels(array $headerValues): array
    {
        $rels = [];
        foreach ($headerValues as $value) {
            if (!is_string($value) || preg_match_all('/;\s*rel\s*=\s*(?:"([^"]*)"|([^\s;,"]+))/i', $value, $matches, PREG_SET_ORDER) < 1) {
                continue;
            }
            foreach ($matches as $match) {
                $token = ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '');
                foreach (preg_split('/\s+/', strtolower(trim($token)), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $rel) {
                    $rels[$rel] = true;
                }
            }
        }
        return array_keys($rels);
    }

    private function escape(string $value): string
    {
        return (string) preg_replace_callback('/[&<>"\']/', static fn (array $m): string => '&#' . ord($m[0]) . ';', $value);
    }

    private function httpsBase(string $value): ?string
    {
        $parts = parse_url(trim($value));
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') === ''
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !preg_match('/^[A-Za-z0-9.-]+$/', $parts['host']) || preg_match('/[\s<>"\'\\\\]/', $parts['path'] ?? '')) {
            return null;
        }
        $port = isset($parts['port']) && $parts['port'] !== 443 ? ':' . $parts['port'] : '';
        return 'https://' . strtolower($parts['host']) . $port . rtrim($parts['path'] ?? '', '/');
    }
}
