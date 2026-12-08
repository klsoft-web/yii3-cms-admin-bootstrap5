<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Slug;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Hydrator\Attribute\Parameter\Trim;
use Yiisoft\Validator\Rule\Required;

/** @api*/
final class SlugForm extends FormModel
{
    #[Trim]
    #[Required]
    public string $text = '';

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
