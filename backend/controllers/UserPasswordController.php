<?php

namespace backend\controllers;

use backend\models\forms\PasswordResetConfirmation;
use common\forms\NewPasswordForm;
use common\models\User;
use common\repositories\general\PasswordResetRepository;
use common\services\general\PasswordResetService;
use DomainException;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class UserPasswordController extends Controller
{
    public function beforeAction($action)
    {
        if (!Yii::$app->rubac->canManagePasswords()) {
            throw new ForbiddenHttpException('Требуются постоянные административные права.');
        }
        return parent::beforeAction($action);
    }

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['set' => ['GET', 'POST'], 'reset-all' => ['GET', 'POST'], 'retry' => ['POST']],
            ],
        ];
    }

    public function actionSet(int $id)
    {
        $user = User::findOne($id);
        if ($user === null) {
            throw new NotFoundHttpException('Пользователь не найден.');
        }
        if ((int)Yii::$app->user->id === $id) {
            throw new ForbiddenHttpException('Это действие предназначено для смены пароля другого пользователя.');
        }

        $model = new NewPasswordForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ((Yii::createObject(PasswordResetService::class))->setPassword(
                Yii::$app->user->identity,
                $user,
                $model->newPassword
            )) {
                Yii::$app->session->setFlash('success', 'Пароль установлен. Предыдущие сеансы пользователя завершены.');
                return $this->redirect(['/user/view', 'id' => $id]);
            }
            $model->addError('newPassword', 'Учётные данные уже изменились. Повторите попытку.');
        }

        return $this->render('set', ['model' => $model, 'user' => $user]);
    }

    public function actionResetAll()
    {
        $repository = Yii::createObject(PasswordResetRepository::class);
        $model = new PasswordResetConfirmation();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            try {
                (Yii::createObject(PasswordResetService::class))->start(Yii::$app->user->identity, $model->currentPassword);
                Yii::$app->user->logout();
                Yii::$app->session->setFlash('success', 'Доступ отозван. Временные пароли поставлены в очередь на отправку.');
                return $this->redirect(Yii::$app->user->loginUrl);
            } catch (DomainException $exception) {
                $model->addError('currentPassword', $exception->getMessage());
            }
        }

        $batch = $repository->latestBatch();
        return $this->render('reset-all', [
            'model' => $model,
            'recipientCount' => $repository->countRecipients(),
            'workerAvailable' => $repository->workerIsAvailable(),
            'batch' => $batch,
            'deliveries' => $batch ? $repository->getDeliveries((int)$batch['id']) : [],
        ]);
    }

    public function actionRetry(int $batchId, int $userId)
    {
        try {
            $queued = (Yii::createObject(PasswordResetService::class))->retry($batchId, $userId);
            Yii::$app->session->setFlash($queued ? 'success' : 'error', $queued
                ? 'Повторная отправка поставлена в очередь.'
                : 'Эту отправку уже обработали.');
        } catch (DomainException $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
        }
        return $this->redirect(['reset-all']);
    }
}
