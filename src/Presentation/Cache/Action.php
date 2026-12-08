<?php

declare(strict_types=1);

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Cache;

use Exception;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission as RbacPermission;
use Klsoft\Yii3Authz\Permission;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Yiisoft\Cache\CacheInterface;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Http\Status;
use Yiisoft\View\WebView;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** @api */
final class Action
{
    public function __construct(
        private readonly CacheInterface           $siteCache,
        private readonly CacheItemPoolInterface   $doctrineCache,
        private readonly FormHydrator             $formHydrator,
        private readonly ResponseFactoryInterface $responseFactory,
        private WebViewRenderer                   $viewRenderer,
        private readonly LoggerInterface          $logger,
        WebView                                   $webView,
        TranslatorInterface                       $translator
    ) {
        $this->viewRenderer = $this->viewRenderer
            ->withLayout('@vendor/klsoft/yii3-cms-admin-bootstrap5/src/Presentation/Shared/Layout/Main/layout.php');
        WidgetFactory::setDefaultTheme('bootstrap5');
        $webView->setParameter('translator', $translator);
    }

    #[Permission(RbacPermission::CLEAR_CACHE)]
    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $form = new ClearCacheForm();
        if ($this->formHydrator->populateFromPostAndValidate($form, $request)) {
            try {
                if ($form->clearSiteCache) {
                    $this->siteCache->psr()->clear();
                }
                if ($form->clearDoctrineCache) {
                    $this->doctrineCache->clear();
                }
                return $this->responseFactory->createResponse(Status::OK);
            } catch (Exception $e) {
                $errorMessage = $e->getMessage();
                $this->logger->error($errorMessage);
                $response = $this->responseFactory->createResponse(Status::INTERNAL_SERVER_ERROR);
                $response->getBody()->write($errorMessage);
                return $response;
            }
        } else {
            return $this->viewRenderer
                ->render(
                    __DIR__ . '/template'
                );
        }
    }
}
