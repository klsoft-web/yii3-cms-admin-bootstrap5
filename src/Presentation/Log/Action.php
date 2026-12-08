<?php

declare(strict_types=1);

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Log;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Rbac\Permission as RbacPermission;
use Doctrine\ORM\EntityManagerInterface;
use Klsoft\Yii3Authz\Permission;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Klsoft\Yii3CmsEntities\Data\Entities\EntityLog;
use Klsoft\Yii3DataReaderDoctrine\DoctrineDataReader;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\View\WebView;
use Yiisoft\Widget\WidgetFactory;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/** @api*/
final class Action
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private WebViewRenderer                 $viewRenderer,
        WebView                                 $webView,
        TranslatorInterface                     $translator
    ) {
        $this->viewRenderer = $this->viewRenderer
            ->withLayout('@vendor/klsoft/yii3-cms-admin-bootstrap5/src/Presentation/Shared/Layout/Main/layout.php');
        WidgetFactory::setDefaultTheme('bootstrap5');
        $webView->setParameter('translator', $translator);
    }

    #[Permission(RbacPermission::READ_LOG)]
    public function __invoke(): ResponseInterface
    {
        return $this->viewRenderer
            ->render(
                __DIR__ . '/template',
                [
                    'dataReader' => (new DoctrineDataReader(
                        $this->entityManager,
                        EntityLog::class
                    ))
                        ->withSort(Sort::any(['date_time', 'user'])->withOrder(['date_time' => 'desc'])),
                ]
            );
    }
}
