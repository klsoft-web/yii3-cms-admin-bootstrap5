<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\TextArea;

use Yiisoft\FormModel\FormModel;
use Yiisoft\View\WebView;
use Yiisoft\Widget\Widget;

/** @api*/
final class TextArea extends Widget
{
    public function __construct(
        private readonly FormModel $form,
        private readonly string $formPropertyName,
        private readonly bool $required,
        private readonly WebView $view,
    ) {}

    #[\Override]
    public function render(): string
    {
        return $this->view->render(
            __DIR__ . '/template.php',
            [
                'form' => $this->form,
                'formPropertyName' => $this->formPropertyName,
                'required' => $this->required,
            ],
        );
    }
}
