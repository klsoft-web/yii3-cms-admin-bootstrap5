<?php

declare(strict_types=1);

use Klsoft\Yii3CmsEntities\Data\Entities\Category;
use Symfony\Component\Uid\UuidV7;
use Yiisoft\Html\Html;

/**
 * @var array<Category> $childCategories
 */
?>

<?php foreach ($childCategories as $catItem): ?>
    <?php
    $catItemKey = (new UuidV7())->toString();
    ?>
    <div class="card text-bg-secondary mb-2 cat-item" data-key="<?= $catItemKey ?>">
        <div class="card-header">
            <div class="row">
                <div class="col d-flex align-content-center flex-wrap">
                    <span class="cat-item-text"><?= $catItem->getName() ?></span>
                    <?= Html::hiddenInput("child_categories[" . $catItemKey . "][id]", $catItem->getSlug()?->getId()) ?>
                    <?= Html::hiddenInput("child_categories[" . $catItemKey . "][name]", $catItem->getName()) ?>
                    <?= Html::hiddenInput("child_categories[" . $catItemKey . "][order]", $catItem->getOrder()) ?>
                </div>
                <div class="col-md-auto d-flex align-content-center flex-wrap">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-light cat-item-up"><i
                                class="bi bi-arrow-up"></i>
                        </button>
                        <button type="button" class="btn btn-outline-light cat-item-remove"><i
                                class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>



