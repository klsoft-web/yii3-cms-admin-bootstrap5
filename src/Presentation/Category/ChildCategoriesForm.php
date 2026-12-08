<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Category;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Required;

/** @api*/
final class ChildCategoriesForm extends FormModel
{
    /** @var array<array<string, string>> $child_categories */
    #[Required]
    public array $child_categories = [];

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
