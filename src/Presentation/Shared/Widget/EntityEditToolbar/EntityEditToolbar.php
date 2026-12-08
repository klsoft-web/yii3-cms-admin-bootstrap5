<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\EntityEditToolbar;

use Yiisoft\View\WebView;
use Yiisoft\Widget\Widget;

/** @api*/
final class EntityEditToolbar extends Widget
{
    public function __construct(
        private readonly string  $listOfEntityRouteName,
        private readonly WebView $view,
    ) {}

    #[\Override]
    public function render(): string
    {
        return $this->view->render(
            __DIR__ . '/template.php',
            [
                'listOfEntityRouteName' => $this->listOfEntityRouteName,
            ]
        );
    }
}
