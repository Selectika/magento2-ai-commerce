<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Controller\Llms;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Psr\Log\LoggerInterface;
use Selectika\AiCommerce\Model\DiscoveryLinks;
use Selectika\AiCommerce\Model\StoreDiscovery;
use Throwable;

/** `/llms.txt` as plain text. Public and identical for every visitor of a store view; nothing here reads a session or cart. */
class Index implements HttpGetActionInterface
{
    /** Browsers and shared caches may keep it for five minutes: it only changes when a discovery setting is saved. */
    private const CACHE_CONTROL = 'public, max-age=300';

    public function __construct(
        private RawFactory $raw,
        private StoreDiscovery $discovery,
        private LoggerInterface $logger
    ) {
    }

    public function execute(): Raw
    {
        $result = $this->raw->create();
        $result->setHeader('Content-Type', 'text/plain; charset=UTF-8', true)
            ->setHeader('X-Content-Type-Options', 'nosniff', true);
        try {
            $text = $this->discovery->llmsTxt();
            $storeId = (int) $this->discovery->settings()['storeId'];
        } catch (Throwable $error) {
            $this->logger->warning('Selectika llms.txt omitted.', ['error_type' => get_class($error)]);
            $text = null;
            $storeId = 0;
        }
        if ($text === null) {
            return $result->setHttpResponseCode(404)
                ->setHeader('Cache-Control', 'no-store', true)
                ->setContents("Not found\n");
        }
        // Tags let the full page cache drop this copy when a discovery setting is saved (DiscoveryCache backend model).
        return $result->setHttpResponseCode(200)
            ->setHeader('Cache-Control', self::CACHE_CONTROL, true)
            ->setHeader('X-Magento-Tags', implode(',', [DiscoveryLinks::CACHE_TAG, DiscoveryLinks::cacheTag($storeId)]), true)
            ->setContents($text);
    }
}
