<?php

namespace frontend\services;

use common\models\User;
use common\repositories\general\UserRepository;
use Yii;

class AuthService
{
    const PASSWORD_GEN_LENGTH = 8;

    private UserRepository $userRepository;

    public function __construct(
        UserRepository $userRepository
    )
    {
        $this->userRepository = $userRepository;
    }

    public function resetPassword(string $email): ?string
    {
        $account = $this->userRepository->findByEmail($email);
        $user = $account ? User::findIdentity($account->id) : null;
        if ($user === null || $user->getRequiresPasswordChange()) {
            return null;
        }
        $rawPass = Yii::$app->security->generateRandomString(self::PASSWORD_GEN_LENGTH);
        return $this->userRepository->replaceCredentials($user, $rawPass) ? $rawPass : null;
    }
}
