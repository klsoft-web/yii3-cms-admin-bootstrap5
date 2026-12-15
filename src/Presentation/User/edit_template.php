<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\EditAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\EntityEditToolbar\EntityEditToolbar;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormCommonError\FormCommonError;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormPasswordInput\FormPasswordInput;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\FormTextInput\FormTextInput;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\User\UserForm;
use Klsoft\Yii3CmsEntities\Data\User\UserStatus;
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
 * @var UserForm $form
 */

$assetManager->register(EditAsset::class);
$this->setTitle($translator->translate(App::EDITING_THE_USER));
?>
<h1><?= $translator->translate(App::EDITING_THE_USER) ?></h1>
<?= Html::form()
    ->post()
    ->csrf($csrf)
    ->open() ?>
<?= Html::hiddenInput('id', $form->id) ?>
<?= FormTextInput::widget([$form, 'name', App::NAME, true, false]) ?>
<?= FormTextInput::widget([$form, 'email', App::EMAIL, true, false]) ?>
<?php if ($form->id === null): ?>
    <?= FormTextInput::widget([$form, 'password', App::PASSWORD, true, false]) ?>
<?php else: ?>
    <?= FormPasswordInput::widget([$form, 'password', App::PASSWORD]) ?>
<?php endif; ?>
<?= Html::hiddenInput('password_hash', $form->password_hash) ?>
<div class="mb-3">
    <label for="status" class="form-label"><?= $translator->translate(App::STATUS) ?></label>
    <?= Html::select('status')->addAttributes([
        'id' => 'status',
        'class' => 'form-select',
        'placeholder' => '',
        'required' => true,
    ])->value($form->status)
        ->options(
            (new Option())->value(UserStatus::Active->value)->content(UserStatus::Active->name),
            (new Option())->value(UserStatus::Inactive->value)->content(UserStatus::Inactive->name)
        ) ?>
</div>
<div class="mb-3">
    <label class="form-label"><?= $translator->translate('Roles') ?></label>
    <?php foreach ($form->roles as $name => $isGranted): ?>
        <div class="form-check">
            <?= Html::checkbox('roles[]', $name, ['class' => 'form-check-input', 'checked' => $isGranted]) ?>
            <label class="form-check-label"><?= $name ?></label>
        </div>
    <?php endforeach; ?>
</div>
<?= EntityEditToolbar::widget(['admin/users']) ?>
<?= FormCommonError::widget([$form]) ?>
<?= '</form>' ?>