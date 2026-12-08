<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Nav;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Validator\Rule\Required;

final class FindEntitiesForm extends FormModel
{
    #[Required]
    public string $entity_type = '';

    #[Required]
    public string $search = '';

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
