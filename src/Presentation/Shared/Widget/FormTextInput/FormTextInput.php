<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormTextInput;

use Yiisoft\FormModel\FormModel;
use Yiisoft\View\WebView;
use Yiisoft\Widget\Widget;

/** @api*/
final class FormTextInput extends Widget
{
    public function __construct(
        private readonly FormModel $form,
        private readonly string    $formPropertyName,
        private readonly string    $formPropertyLabel,
        private readonly bool      $required,
        private readonly bool      $readonly,
        private readonly WebView   $view,
    ) {}

    #[\Override]
    public function render(): string
    {
        return $this->view->render(
            __DIR__ . '/template.php',
            [
                'form' => $this->form,
                'formPropertyName' => $this->formPropertyName,
                'formPropertyLabel' => $this->formPropertyLabel,
                'required' => $this->required,
                'readonly' => $this->readonly,
            ],
        );
    }
}
