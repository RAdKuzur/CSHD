<?php

namespace common\controllers;

use common\forms\NewPasswordForm;
use common\repositories\general\UserRepository;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;

class PasswordChangeController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['index' => ['GET', 'POST'], 'logout' => ['POST']],
            ],
        ];
    }

    public function actionIndex()
    {
        $identity = Yii::$app->user->identity;
        if ($identity === null) {
            return $this->redirect(Yii::$app->user->loginUrl);
        }
        if (!$identity->getRequiresPasswordChange()) {
            return $this->goHome();
        }

        $model = new NewPasswordForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($identity->validatePassword($model->newPassword)) {
                $model->addError('newPassword', 'Выберите пароль, отличный от временного.');
            } elseif ((Yii::createObject(UserRepository::class))->replaceCredentials(
                $identity,
                $model->newPassword,
                null,
                null,
                true
            )) {
                Yii::$app->user->logout();
                Yii::$app->session->setFlash('success', 'Пароль изменён. Войдите с новым паролем.');
                return $this->redirect(Yii::$app->user->loginUrl);
            } else {
                Yii::$app->user->logout();
                Yii::$app->session->setFlash('error', 'Временный пароль больше не действует.');
                return $this->redirect(Yii::$app->user->loginUrl);
            }
        }

        return $this->render('@common/views/password-change/index', ['model' => $model]);
    }

    public function actionLogout()
    {
        Yii::$app->user->logout();
        return $this->redirect(Yii::$app->user->loginUrl);
    }
}
