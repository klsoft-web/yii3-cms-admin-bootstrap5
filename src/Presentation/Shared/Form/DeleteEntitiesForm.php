<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Shared\Form;

use _PHPStan_f1e88529a\Symfony\Contracts\Service\Attribute\Required;
use Yiisoft\FormModel\Attribute\Safe;
use Yiisoft\FormModel\FormModel;

final class DeleteEntitiesForm extends FormModel
{
    /** @var array<string|int> $delete_ids */
    #[Safe]
    public array $delete_ids = [];

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
