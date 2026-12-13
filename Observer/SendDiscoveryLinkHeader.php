<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;
use Selectika\AiCommerce\Model\DiscoveryLinks;
use Selectika\AiCommerce\Model\StoreDiscovery;
use Throwable;

/**
 * Sends the home page discovery links as an HTTP Link header (event: controller_action_predispatch_cms_index_index).
 *
 * The header is best effort: Magento's full page cache stores and replays headers by its own rules, so the <link> tags
 * in the page head (Block\AgentDiscovery) are the authoritative channel. This runs only when a page is built; a cache
 * hit never reaches a controller.
 */
class SendDiscoveryLinkHeader implements ObserverInterface
{
    public function __construct(
        private StoreDiscovery $discovery,
        private DiscoveryLinks $links,
        private LoggerInterface $logger
    ) {
    }

    public function execute(Observer $observer): void
    {
        try {
            $action = $observer->getEvent()->getData('controller_action');
            $response = is_object($action) && method_exists($action, 'getResponse') ? $action->getResponse() : null;
            if (!is_object($response) || !method_exists($response, 'setHeader') || !method_exists($response, 'getHeaders')
                || $this->headersSent($response)) {
                return;
            }
            $existing = $this->existingLinkValues($response);
            $links = $this->discovery->links($this->links->presentRels($existing));
            if ($links === []) {
                return;
            }
            // One field with every value: a response object keeps a single line per header name that is not a
            // multiple-value header, so four separate Link headers would send only the last.
            $response->setHeader('Link', $this->links->mergeLinkHeader($existing, $links), true);
        } catch (Throwable $error) {
            // Never let a discovery hint break the home page.
            $this->logger->warning('Selectika agent discovery Link header omitted.', ['error_type' => get_class($error)]);
        }
    }

    protected function headersSent(object $response): bool
    {
        return headers_sent() || (method_exists($response, 'headersSent') && $response->headersSent());
    }

    /**
     * Every Link value already on the response, whoever set it.
     *
     * @return list<string>
     */
    private function existingLinkValues(object $response): array
    {
        $values = [];
        foreach ($response->getHeaders() as $header) {
            if (is_object($header) && strcasecmp((string) $header->getFieldName(), 'Link') === 0) {
                $values[] = (string) $header->getFieldValue();
            }
        }
        return $values;
    }
}
