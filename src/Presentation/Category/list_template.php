<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\ListAsset;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\DeleteEntitiesConfirmDialog;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Widget\EntityListToolbar\EntityListToolbar;
use Klsoft\Yii3CmsEntities\Data\Entities\Category;
use Yiisoft\Assets\AssetManager;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\DataReaderInterface;
use Yiisoft\Html\Tag\Input\Checkbox;
use Yiisoft\Router\UrlGeneratorInterface;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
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
 * @var bool $canUserCreateCategory
 * @var bool $canUserUpdateCategory
 * @var bool $canUserDeleteCategory
 */

$assetManager->register(ListAsset::class);
$this->setTitle($translator->translate(App::CATEGORIES));
?>
<h1><?= $translator->translate(App::CATEGORIES) ?></h1>
<?= EntityListToolbar::widget([
    $this,
    $csrf,
    $canUserCreateCategory,
    'admin/create-category',
    $canUserDeleteCategory,
    'admin/categories/delete',
]) ?>
<?= $adminGridView
    ->dataReader((new OffsetPaginator($dataReader))->withPageSize(20))
    ->containerClass('mt-3')
    ->tableAttributes(['id' => 'entities-table', 'class' => 'table table-bordered'])
    ->bodyRowAttributes(static function (array|object $data) use ($canUserUpdateCategory, $urlGenerator) {
        /** @var Category $category */
        $category = $data;
        return $canUserUpdateCategory ? ['class' => 'entity-item-editable', 'data-edit-url' => $urlGenerator->generate('admin/update-category', ['id' => $category->getSlug()?->getId()])] : [];
    })
    ->columns(
        new CheckboxColumn(
            headerAttributes: ['id' => 'entities-checkbox-header'],
            inputAttributes: ['class' => 'entity-checkbox-selector'],
            content: static function (Checkbox $checkbox, DataContext $context) {
                /** @var Category $category */
                $category = $context->data;
                return $checkbox->value($category->getSlug()?->getId());
            },
            visible: $canUserDeleteCategory
        ),
        new DataColumn(
            property: 'name',
            header: $translator->translate(App::NAME),
            content: static fn(Category $category) => $category->getName(),
            filter: true
        ),
        new DataColumn(
            property: 'slug',
            header: $translator->translate(App::SLUG),
            content: static fn(Category $category) => $category->getSlug()?->getId() ?? ''
        ),
        new DataColumn(
            property: 'order',
            header: $translator->translate(App::ORDER),
            content: static fn(Category $category) => $category->getOrder(),
            filter: true
        )
    )
?>
<?= DeleteEntitiesConfirmDialog::widget() ?>
