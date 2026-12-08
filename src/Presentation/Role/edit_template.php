<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Role\RoleForm;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\EditAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\EntityEditToolbar\EntityEditToolbar;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormCommonError\FormCommonError;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormTextInput\FormTextInput;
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
 * @var RoleForm $form
 */

$assetManager->register(EditAsset::class);
$this->setTitle($translator->translate(App::EDITING_THE_ROLE));
?>
<h1><?= $translator->translate(App::EDITING_THE_ROLE) ?></h1>
<?= Html::form()
    ->post()
    ->csrf($csrf)
    ->open() ?>
<?= Html::hiddenInput('id', $form->id) ?>
<?= FormTextInput::widget([$form, 'name', App::NAME, true, false]) ?>
<div class="mb-3">
    <label class="form-label"><?= $translator->translate(App::PERMISSIONS) ?></label>
    <ul class="list-group">
        <?php foreach ($form->permissions as $group => $permissions): ?>
            <li class="list-group-item">
                <?= $translator->translate($group) ?>
                <ul class="list-unstyled">
                    <?php foreach ($permissions as $name => $isGranted): ?>
                        <li>
                            <?= Html::checkbox('permissions[]', $name, ['class' => 'form-check-input', 'checked' => $isGranted]) ?>
                            <label class="form-check-label"><?= $translator->translate($name) ?></label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?= EntityEditToolbar::widget(['admin/roles']) ?>
<?= FormCommonError::widget([$form]) ?>
<?= '</form>' ?>

