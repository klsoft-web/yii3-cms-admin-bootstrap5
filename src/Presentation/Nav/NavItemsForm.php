<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Nav;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Required;

/** @api*/
final class NavItemsForm extends FormModel
{
    #[Required]
    public string $nav_item_type = '';

    /** @var array<array<string, string>> $nav_items */
    #[Required]
    public array $nav_items = [];

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
