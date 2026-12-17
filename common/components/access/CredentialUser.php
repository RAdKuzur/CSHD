<?php

namespace common\components\access;

use Yii;
use yii\base\ActionEvent;
use yii\base\BootstrapInterface;
use yii\web\User;

class CredentialUser extends User implements BootstrapInterface
{
    public function bootstrap($app)
    {
        $this->maskPasswords($app);
        $app->on($app::EVENT_BEFORE_ACTION, function (ActionEvent $event) {
            $identity = $this->getIdentity();
            if ($identity === null || !$identity->getRequiresPasswordChange()) {
                return;
            }

            if (in_array($event->action->uniqueId, ['password-change/logout', 'site/error'], true)) {
                return;
            }
            if (!$identity->getTemporaryPasswordIsValid()) {
                $this->logout();
                Yii::$app->session->setFlash('error', 'Срок действия временного пароля истёк. Обратитесь к администратору.');
                $event->isValid = false;
                Yii::$app->response->redirect($this->loginUrl);
                return;
            }
            if ($event->action->uniqueId !== 'password-change/index') {
                $event->isValid = false;
                Yii::$app->response->redirect(['//password-change/index'], 303);
            }
        });
    }

    private function maskPasswords($app): void
    {
        $fields = [
            'NewPasswordForm.newPassword',
            'NewPasswordForm.confirmation',
            'PasswordResetConfirmation.currentPassword',
            'LoginForm.password',
            'LoginModel.password',
            'UserForm.password',
            'ChangePasswordForm.oldPass',
            'ChangePasswordForm.newPass',
        ];
        foreach ($app->log->targets as $target) {
            foreach ($fields as $field) {
                $target->maskVars[] = '_POST.' . $field;
            }
        }

        $debug = $app->getModule('debug');
        if ($debug instanceof \yii\debug\Module && isset($debug->panels['request'])) {
            $panel = $debug->panels['request'];
            foreach ($fields as $field) {
                $panel->censoredVariableNames[] = 'requestBody.Decoded.' . $field;
                $panel->censoredVariableNames[] = 'POST.' . $field;
            }
        }
    }

    public function login(\yii\web\IdentityInterface $identity, $duration = 0)
    {
        return parent::login($identity, $identity->getRequiresPasswordChange() ? 0 : $duration);
    }

    protected function renewAuthStatus()
    {
        parent::renewAuthStatus();

        $identity = $this->getIdentity(false);
        $session = Yii::$app->session;
        // Сессии аккаунтов, у которых при входе ещё не было ключа.
        if ($identity !== null && $identity->getAuthKey() !== null && $session->get($this->authKeyParam) === null) {
            $this->switchIdentity(null);
        }
    }
}
