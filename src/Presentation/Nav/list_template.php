<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\ListAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\DeleteEntitiesConfirmDialog;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\EntityListToolbar\EntityListToolbar;
use Klsoft\Yii3CmsEntities\Data\Nav\NavPosition;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\DataReaderInterface;
use Yiisoft\Html\Tag\Input\Checkbox;
use Yiisoft\Router\UrlGeneratorInterface;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\DataView\Filter\Widget\DropdownFilter;
use Yiisoft\Yii\DataView\GridView\Column\Base\DataContext;
use Yiisoft\Yii\DataView\GridView\Column\CheckboxColumn;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Klsoft\Yii3CmsAdminBootstrap5\GridView;
use Yiisoft\Yii\View\Renderer\Csrf;

/**
 * @var WebView $this
 * @var AssetManager $assetManager
 * @var Csrf $csrf
 * @var UrlGeneratorInterface $urlGenerator
 * @var GridView $adminGridView
 * @var DataReaderInterface $dataReader
 * @var TranslatorInterface $translator
 * @var bool $canUserCreateNav
 * @var bool $canUserUpdateNav
 * @var bool $canUserDeleteNav
 */

$assetManager->register(ListAsset::class);
$this->setTitle($translator->translate(App::NAVIGATIONS));
?>
<h1><?= $translator->translate(App::NAVIGATIONS) ?></h1>
<?= EntityListToolbar::widget([
    $this,
    $csrf,
    $canUserCreateNav,
    'admin/create-nav',
    $canUserDeleteNav,
    'admin/navs/delete',
]) ?>
<?= $adminGridView
    ->dataReader((new OffsetPaginator($dataReader))->withPageSize(20))
    ->containerClass('mt-3')
    ->tableAttributes(['id' => 'entities-table', 'class' => 'table table-bordered'])
    ->bodyRowAttributes(static fn(array|object $data): array => $canUserUpdateNav ? ['class' => 'entity-item-editable', 'data-edit-url' => $urlGenerator->generate('admin/update-nav', ['id' => (string) ((array) $data)['id']])] : [])
    ->columns(
        new CheckboxColumn(
            headerAttributes: ['id' => 'entities-checkbox-header'],
            inputAttributes: ['class' => 'entity-checkbox-selector'],
            content: static fn(Checkbox $checkbox, DataContext $context) => $checkbox->value((int) ((array) $context->data)['id']),
            visible: $canUserDeleteNav
        ),
        new DataColumn(
            property: 'name',
            header: $translator->translate(App::NAME),
            filter: true
        ),
        new DataColumn(
            property: 'position',
            header: $translator->translate(App::POSITION),
            filter: (new DropdownFilter())
                ->optionsData([
                    NavPosition::Top->value => NavPosition::Top->name,
                    NavPosition::Left->value => NavPosition::Left->name,
                    NavPosition::Bottom->value => NavPosition::Bottom->name,
                    NavPosition::Right->value => NavPosition::Right->name])
                ->attributes(['class' => 'form-select'])
        ),
        new DataColumn(
            property: 'order',
            header: $translator->translate(App::ORDER),
            filter: true
        ),
    )
?>
<?= DeleteEntitiesConfirmDialog::widget() ?>
