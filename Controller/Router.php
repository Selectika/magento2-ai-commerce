<?php
declare(strict_types=1);

namespace Selectika\AiCommerce\Controller;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Psr\Log\LoggerInterface;
use Selectika\AiCommerce\Model\StoreDiscovery;
use Throwable;

/**
 * Answers the store's root `/llms.txt` (an AI agent discovery document) by forwarding it to `selectika/llms/index`.
 *
 * It matches that one path only, and only while the store view really has a document to show, so a store that has not
 * enabled agent discovery keeps its normal 404 and no other URL is touched. A real file at the web root is served by the
 * web server before Magento runs and always wins.
 *
 * Order matters (etc/frontend/di.xml, sortOrder 70). A Forward only clears the "dispatched" flag, and the front controller
 * then walks every router again from the top with the same path. Magento's standard router (30) dispatches that second
 * pass because it reads the module, controller and action this router set. Running before it would match `llms.txt` again
 * on every pass and end in "Front controller reached 100 router match iterations". Running after the URL rewrite (20) and
 * CMS (60) routers also lets a merchant's rewrite or CMS page for `llms.txt` win. match() additionally returns null once
 * the request already targets this module, so a second pass can never forward twice.
 */
class Router implements RouterInterface
{
    public const PATH = 'llms.txt';
    private const MODULE_FRONT_NAME = 'selectika';

    public function __construct(
        private ActionFactory $actions,
        private StoreDiscovery $discovery,
        private LoggerInterface $logger
    ) {
    }

    public function match(RequestInterface $request): ?ActionInterface
    {
        if (trim((string) $request->getPathInfo(), '/') !== self::PATH) {
            return null;
        }
        // Second pass after our own forward: leave it to the standard router.
        if ($request->getModuleName() === self::MODULE_FRONT_NAME) {
            return null;
        }
        try {
            if ($this->discovery->llmsTxt() === null) {
                return null;
            }
        } catch (Throwable $error) {
            // A discovery hint must never break routing.
            $this->logger->warning('Selectika llms.txt route skipped.', ['error_type' => get_class($error)]);
            return null;
        }
        $request->setModuleName(self::MODULE_FRONT_NAME)->setControllerName('llms')->setActionName('index');
        return $this->actions->create(Forward::class);
    }
}
