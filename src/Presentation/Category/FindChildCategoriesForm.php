<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Category;

use Yiisoft\FormModel\Attribute\Safe;
use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Required;

final class FindChildCategoriesForm extends FormModel
{
    #[Required]
    public string $search = '';

    #[Safe]
    public ?string $currentCategoryId = null;

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
