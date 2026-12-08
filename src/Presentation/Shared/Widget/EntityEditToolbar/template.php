<?php

declare(strict_types=1);

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Yiisoft\Router\UrlGeneratorInterface;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;

/**
 * @var UrlGeneratorInterface $urlGenerator
 * @var TranslatorInterface $translator
 * @var string $listOfEntityRouteName
 */
?>
<button class="btn btn-primary" type="submit"><?= $translator->translate(App::SAVE) ?></button>
<button id="cancel-btn" class="btn" type="button"
        data-cancel-url="<?= $urlGenerator->generate($listOfEntityRouteName) ?>"><?= $translator->translate(App::CANCEL) ?></button>
