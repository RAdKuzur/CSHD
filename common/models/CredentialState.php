<?php

namespace common\models;

use Yii;

trait CredentialState
{
    public function getRequiresPasswordChange(): bool
    {
        return $this->getAttribute('temporary_password_expires_at') !== null;
    }

    public function getTemporaryPasswordIsValid(): bool
    {
        return (int)$this->getAttribute('temporary_password_expires_at') > time();
    }

    public function validatePassword($password): bool
    {
        return is_string($password)
            && (!$this->getRequiresPasswordChange() || $this->getTemporaryPasswordIsValid())
            && Yii::$app->security->validatePassword($password, $this->password_hash);
    }
}
