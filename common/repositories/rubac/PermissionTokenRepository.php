<?php

namespace common\repositories\rubac;

use common\models\User;
use common\repositories\general\UserRepository;
use DomainException;
use frontend\models\work\rubac\PermissionTokenWork;
use Yii;
use yii\db\Exception;

class PermissionTokenRepository
{
    public function get(int $id)
    {
        return PermissionTokenWork::find()->where(['id' => $id])->one();
    }

    public function getAll()
    {
        return PermissionTokenWork::find()->orderBy(['end_time' => SORT_ASC])->all();
    }

    public function findByUserFunctionBranch(int $userId, int $functionId, int $branch = null)
    {
        $query = PermissionTokenWork::find()
            ->where(['user_id' => $userId])
            ->andWhere(['function_id' => $functionId]);

        if (!is_null($branch)) {
            $query = $query->andWhere(['branch' => $branch]);
        }
        else {
            $query = $query->andWhere(['IS', 'branch', null]);
        }

        return $query->one();
    }

    public function delete(PermissionTokenWork $model)
    {
        return $model->delete();
    }

    public function revokeAll(): int
    {
        return PermissionTokenWork::deleteAll();
    }

    /**
     * @throws Exception
     */
    public function save(PermissionTokenWork $model)
    {
        return Yii::$app->db->transaction(function () use ($model) {
            if (Yii::$app instanceof \yii\web\Application) {
                $actor = Yii::$app->user->identity;
                $current = $actor ? (Yii::createObject(UserRepository::class))->lockAccount((int)$actor->id) : null;
                if ($current === null || (int)$current->status !== User::STATUS_ACTIVE
                    || $current->getRequiresPasswordChange() || !$current->validateAuthKey($actor->getAuthKey())) {
                    throw new \yii\web\ForbiddenHttpException('Сеанс больше не действует.');
                }
            }
            if (!$model->save()) {
                throw new DomainException('Ошибка создания токена доступа для пользователя. Проблемы: '.json_encode($model->getErrors()));
            }
            return $model->id;
        });
    }
    public function isPossibleInsert($userId, $functionId)
    {
        $currentTime = date('Y-m-d H:i:s');
        return PermissionTokenWork::find()
            ->where(['user_id' => $userId])
            ->andWhere(['function_id' => $functionId])
            ->andWhere(['<', 'start_time' , $currentTime])
            ->andWhere(['>','end_time' , $currentTime])
            ->exists();
    }
    public function getActiveToken($userId)
    {
        $currentTime = date('Y-m-d H:i:s');
        $query = PermissionTokenWork::find()
            ->where(['user_id' => $userId])
            ->andWhere(['<', 'start_time' , $currentTime])
            ->andWhere(['>','end_time' , $currentTime]);
        return $query->all();
    }
}
