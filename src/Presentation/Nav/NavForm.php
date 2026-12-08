<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\Nav;

use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Nav\NavRepositoryInterface;
use Klsoft\Yii3CmsEntities\Data\Nav\NavPosition;
use Yiisoft\FormModel\Attribute\Safe;
use Yiisoft\FormModel\FormModel;
use Yiisoft\Hydrator\Attribute\Parameter\Trim;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Rule\Callback;
use Yiisoft\Validator\Rule\Integer;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Regex;
use Yiisoft\Validator\Rule\Required;

/** @api*/
final class NavForm extends FormModel
{
    public function __construct(
        private readonly NavRepositoryInterface $navRepository,
        private readonly TranslatorInterface         $translator
    ) {}

    #[Safe]
    public ?int $id = null;

    #[Trim]
    #[Required]
    #[Regex(pattern: '/^\w+(.)*/u')]
    #[Length(max: 255)]
    #[Callback(method: 'validateName')]
    public string $name = '';

    #[Safe]
    public array $nav_items = [];

    #[Required]
    public string $add_nav_item_type = AddNavItemType::Page->value;

    #[Required]
    public string $position = NavPosition::Top->value;

    #[Trim]
    #[Required]
    #[Integer(min: 1, max: 65535)]
    public int $order = 1;

    /** @api*/
    private function validateName(): Result
    {
        $result = new Result();
        $nav = $this->navRepository->findByName($this->name);
        if ($nav !== null
            && $nav->getId() !== $this->id
            && $nav->getName() === $this->name) {
            $result->addError($this->translator->translate(
                App::THE_RECORD_WITH_THE_FIELD_NAME_ALREADY_EXISTS,
                ['field_name' => strtolower($this->translator->translate(App::NAME))]
            ));
        }
        return $result;
    }

    #[\Override]
    public function getFormName(): string
    {
        return '';
    }
}
