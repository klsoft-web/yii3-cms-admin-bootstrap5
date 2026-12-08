<?php

declare(strict_types=1);

use Yiisoft\FormModel\FormModel;
use Yiisoft\Html\Html;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;

/**
 * @var FormModel $form
 * @var string $formPropertyName
 * @var string $formPropertyLabel
 * @var bool $required
 * @var bool $readonly
 * @var TranslatorInterface $translator
 */
?>

<div class="mb-3">
    <label for="<?= $formPropertyName ?>" class="form-label"><?= $translator->translate($formPropertyLabel) ?></label>
    <?= Html::textInput($formPropertyName, $form->getPropertyValue($formPropertyName) ? (string) $form->getPropertyValue($formPropertyName) : null, $readonly ? ['readonly' => true] : [])
        ->addAttributes([
            'id' => $formPropertyName,
            'class' => 'form-control' . ($form->isValidated()
                && !empty($form->getValidationResult()->getPropertyErrorMessages($formPropertyName)) ? ' is-invalid' : ''),
            'placeholder' => '',
            'required' => $required,
        ]) ?>
    <?php
    if ($form->isValidated()
        && !empty($form->getValidationResult()->getPropertyErrorMessages($formPropertyName))) {
        echo Html::div(
            implode(
                '<br>',
                array_map(
                    Html::encode(...),
                    $form->getValidationResult()->getPropertyErrorMessages($formPropertyName)
                )
            ),
            ['class' => 'invalid-feedback']
        )
            ->encode(false);
    }
?>
</div>
