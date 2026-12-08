<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Cache;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Required;

/** @api*/
final class ClearCacheForm extends FormModel
{
    #[Required]
    public bool $clearSiteCache = false;

    #[Required]
    public bool $clearDoctrineCache = false;

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
