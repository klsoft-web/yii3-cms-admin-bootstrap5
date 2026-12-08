<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Page\PageForm;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\EditAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\SlugAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\EntityEditToolbar\EntityEditToolbar;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormCommonError\FormCommonError;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormTextArea\FormTextArea;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormTextInput\FormTextInput;
use Klsoft\Yii3CmsEntities\Data\Post\PostStatus;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Html\Html;
use Yiisoft\Html\Tag\Option;
use Yiisoft\Router\UrlGeneratorInterface;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\View\Renderer\Csrf;

/**
 * @var WebView $this
 * @var Csrf $csrf
 * @var AssetManager $assetManager
 * @var UrlGeneratorInterface $urlGenerator
 * @var TranslatorInterface $translator
 * @var PageForm $form
 * @var bool $canUserChangeExistingSlug
 */

$assetManager->register(EditAsset::class);
$assetManager->register(SlugAsset::class);
$this->setTitle($translator->translate(App::EDITING_THE_PAGE));
?>
<h1><?= $translator->translate(App::EDITING_THE_PAGE) ?></h1>
<?= Html::form(attributes: ['id' => 'edit-form'])
    ->post()
    ->csrf($csrf)
    ->open() ?>
<?= Html::hiddenInput('id', $form->id) ?>
<?= FormTextInput::widget([$form, 'name', App::NAME, true, false]) ?>
<?= FormTextInput::widget([$form, 'slug', App::SLUG, true, $form->id !== null && !$canUserChangeExistingSlug]) ?>
<?= FormTextArea::widget([$form, 'content', App::CONTENT]) ?>
<div class="mb-3">
    <div class="card">
        <div class="card-header">
            Meta
        </div>
        <div class="card-body">
            <?= FormTextInput::widget([$form, 'description', App::DESCRIPTION, false, false]) ?>
        </div>
    </div>
</div>
<div class="mb-3">
    <label for="status" class="form-label"><?= $translator->translate(App::STATUS) ?></label>
    <?= Html::select('status')->addAttributes([
        'id' => 'status',
        'class' => 'form-select',
        'placeholder' => '',
        'required' => true,
    ])->value($form->status)
        ->options(
            (new Option())->value(PostStatus::Active->value)->content(PostStatus::Active->name),
            (new Option())->value(PostStatus::Inactive->value)->content(PostStatus::Inactive->name)
        ) ?>
</div>
<?= EntityEditToolbar::widget(['admin/pages']) ?>
<?= FormCommonError::widget([$form]) ?>
<?= '</form>' ?>

