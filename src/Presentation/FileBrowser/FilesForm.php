<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\FileBrowser;

use Yiisoft\FormModel\FormModel;
use Yiisoft\Hydrator\Attribute\Parameter\Trim;
use Yiisoft\Validator\Rule\Required;

/** @api*/
final class FilesForm extends FormModel
{
    #[Trim]
    #[Required]
    public string $directory = '';

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
