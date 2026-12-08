<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Category\CategoryForm;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\EditAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\CategoryAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\SlugAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\EntityEditToolbar\EntityEditToolbar;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormCommonError\FormCommonError;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormTextInput\FormTextInput;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\TextArea\TextArea;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Html\Html;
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
 * @var CategoryForm $form
 * @var bool $canUserChangeExistingSlug
 */

$assetManager->register(EditAsset::class);
$assetManager->register(CategoryAsset::class);
$assetManager->register(SlugAsset::class);
$this->setTitle($translator->translate(App::EDITING_THE_CATEGORY));
?>
<h1><?= $translator->translate(App::EDITING_THE_CATEGORY) ?></h1>
<?= Html::form(attributes: ['id' => 'edit-form'])
        ->post()
        ->csrf($csrf)
        ->open() ?>
<?= Html::hiddenInput('id', $form->id) ?>
<?= FormTextInput::widget([$form, 'name', App::NAME, true, false]) ?>
<?= FormTextInput::widget([$form, 'slug', App::SLUG, true, $form->id !== null && !$canUserChangeExistingSlug]) ?>
<div class="mb-3">
    <label for="summary-container" class="form-label"><?= $translator->translate(App::SUMMARY) ?></label>
    <div id="summary-container" class="row">
        <div class="col-auto">
            <?= Html::hiddenInput('summary_img_path', $form->summary_img_path, ['id' => 'summary-img-path-value']) ?>
            <i id="summary-img-path-icon"
               class="bi bi-image summary-img-icon<?= $form->summary_img_path !== null ? ' d-none' : '' ?>"></i>
            <img id="summary-img-path-img" src="<?= $form->summary_img_path ?>" alt="" class="summary-img">
            <div class="my-3">
                <div class="btn-group" role="group">
                    <button id="edit-summary-img-btn" type="button" class="btn btn-outline-secondary"><i
                                class="bi bi-pencil"></i>
                    </button>
                    <button id="remove-summary-img-btn" type="button" class="btn btn-outline-secondary"><i
                                class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="col">
            <?= TextArea::widget([$form, 'summary', false]) ?>
        </div>
    </div>
</div>
<div class="mb-3">
    <div class="card">
        <div class="card-header">
            Meta
        </div>
        <div class="card-body">
            <?= FormTextInput::widget([$form, 'description', $translator->translate(App::DESCRIPTION), false, false]) ?>
        </div>
    </div>
</div>
<?= FormTextInput::widget([$form, 'order', App::ORDER, true, false]) ?>
<div class="mb-3">
    <label for="child-categories-container"
           class="form-label"><?= $translator->translate(App::CHILD_CATEGORIES) ?></label>
    <div id="child-categories-container" class="mb-3">
        <?= $this->render(__DIR__ . '/child_categories_template', [
            'childCategories' => $form->child_categories,
        ]) ?>
    </div>
    <div id="add-cat-item-search-container" class="mb-3">
        <div class="mb-3">
            <input id="add-cat-item-search" type="text" class="form-control"
                   placeholder="<?= $translator->translate(App::SEARCH) ?>"/>
        </div>
        <label for="add-cat-item-search-result"
               class="form-label"><?= $translator->translate(App::SEARCH_RESULTS) ?></label>
        <div id="add-cat-item-search-result">
        </div>
    </div>
    <div class="mb-3">
        <button id="add-cat-item-btn" type="button" class="btn btn-secondary" disabled>
                    <span id="add-cat-item-btn-spinner" class="spinner-border spinner-border-sm d-none"
                          aria-hidden="true"></span>
            <span><?= $translator->translate(App::ADD) ?></span>
        </button>
    </div>
</div>
<?= EntityEditToolbar::widget(['admin/categories']) ?>
<?= FormCommonError::widget([$form]) ?>
<?= '</form>' ?>

