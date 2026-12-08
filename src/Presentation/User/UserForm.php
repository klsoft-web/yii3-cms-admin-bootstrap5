<?php

namespace Klsoft\Yii3CmsAdminBootstrap5\Presentation\User;

use Klsoft\Yii3CmsAuthBootstrap5\Data\Auth\AuthRepositoryInterface;
use Klsoft\Yii3CmsAdminBootstrap5\Data\Messages\App;
use Klsoft\Yii3CmsAdminBootstrap5\Data\User\UserRepositoryInterface;
use Klsoft\Yii3CmsEntities\Data\Entities\User;
use Klsoft\Yii3CmsEntities\Data\User\UserStatus;
use Yiisoft\FormModel\Attribute\Safe;
use Yiisoft\FormModel\FormModel;
use Yiisoft\Hydrator\Attribute\Parameter\Trim;
use Klsoft\Yii3CmsAdminBootstrap5\TranslatorInterface;
use Yiisoft\Validator\Result;
use Yiisoft\Validator\Rule\Callback;
use Yiisoft\Validator\Rule\Email;
use Yiisoft\Validator\Rule\Length;
use Yiisoft\Validator\Rule\Regex;
use Yiisoft\Validator\Rule\Required;

/** @api*/
final class UserForm extends FormModel
{
    public function __construct(
        private readonly UserRepositoryInterface $userAdminRepository,
        private readonly AuthRepositoryInterface      $authRepository,
        private readonly TranslatorInterface          $translator
    ) {}

    #[Safe]
    public ?int $id = null;

    #[Trim]
    #[Required]
    #[Regex(pattern: '/^\w+(.)*/u')]
    #[Length(max: User::NAME_LENGTH)]
    #[Callback(method: 'validateName')]
    public string $name = '';

    #[Trim]
    #[Required]
    #[Email]
    #[Callback(method: 'validateEmail')]
    public string $email = '';

    #[Trim]
    #[Required]
    #[Callback(method: 'validatePassword')]
    public string $password = '';

    #[Required]
    public string $status = UserStatus::Active->value;

    /** @var array<string, bool> $roles  */
    #[Safe]
    public array $roles = [];

    /** @api*/
    private function validateName(): Result
    {
        $result = new Result();
        $user = $this->userAdminRepository->findByName($this->name);
        if ($user !== null
            && $user->getId() !== $this->id) {
            $result->addError($this->translator->translate(
                App::THE_RECORD_WITH_THE_FIELD_NAME_ALREADY_EXISTS,
                ['field_name' => strtolower($this->translator->translate(App::NAME))]
            ));
        }
        return $result;
    }

    /** @api*/
    private function validateEmail(): Result
    {
        $result = new Result();
        $user = $this->userAdminRepository->findByEmail($this->email);
        if ($user !== null
            && $user->getId() !== $this->id) {
            $result->addError($this->translator->translate(
                App::THE_RECORD_WITH_THE_FIELD_NAME_ALREADY_EXISTS,
                ['field_name' => strtolower($this->translator->translate(App::EMAIL))]
            ));
        }
        return $result;
    }

    /** @api*/
    private function validatePassword(): Result
    {
        $result = new Result();
        if (mb_strlen($this->password) < $this->authRepository->getMinPasswordLength()) {
            $result->addError($this->translator->translate(
                App::THE_PASSWORD_IS_SHORTER_THAN_THE_MINIMUM_REQUIRED_LENGTH,
                ['length' => $this->authRepository->getMinPasswordLength()]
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
