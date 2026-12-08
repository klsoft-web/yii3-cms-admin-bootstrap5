<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Layout\Main\CacheAsset;
use Yiisoft\Assets\AssetManager;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\View\Renderer\Csrf;

/**
 * @var WebView $this
 * @var AssetManager $assetManager
 * @var Csrf $csrf
 * @var TranslatorInterface $translator
 */

$assetManager->register(CacheAsset::class);
$this->setTitle($translator->translate(App::CACHE));
?>
<main class="container col-sm-2">
    <h1 class="h3 mb-3"><?= $translator->translate(App::CACHE) ?></h1>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" value="" id="clearSiteCache" checked>
        <label class="form-check-label" for="clearSiteCache">
            <?= $translator->translate(App::SITE_CACHE) ?>
        </label>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" value="" id="clearDoctrineCache">
        <label class="form-check-label" for="clearDoctrineCache">
            <?= $translator->translate(App::DOCTRINE_CACHE) ?>
        </label>
    </div>
    <button id="clear-cache-btn" class="btn btn-primary my-3 w-100" data-csrf="<?= $csrf ?>">
        <span id="clear-cache-btn-spinner" class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
        <span><?= $translator->translate(App::CLEAR_CACHE) ?></span>
    </button>
    <div id="clear-cache-alert-success" class="alert alert-success d-none" role="alert">
        <?= $translator->translate(App::CACHE_CLEARED_SUCCESSFULLY) ?>
    </div>
    <div id="clear-cache-alert-danger" class="alert alert-danger d-none" role="alert">
    </div>
</main>