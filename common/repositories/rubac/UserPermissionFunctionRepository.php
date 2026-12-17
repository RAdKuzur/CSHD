<?php

namespace common\repositories\rubac;

use DomainException;
use frontend\models\work\rubac\PermissionFunctionWork;
use frontend\models\work\rubac\PermissionTemplateWork;
use frontend\models\work\rubac\PermissionTokenWork;
use frontend\models\work\rubac\UserPermissionFunctionWork;
use Yii;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;

class UserPermissionFunctionRepository
{
    private PermissionFunctionRepository $permissionFunctionRepository;

    public function __construct(PermissionFunctionRepository $permissionFunctionRepository)
    {
        $this->permissionFunctionRepository = $permissionFunctionRepository;
    }

    public function attachTemplatePermissionsToUser($templateName, $userId, $branch)
    {
        if ($branch == "") {
            $branch = null;
        }

        if (array_key_exists($templateName, PermissionTemplateWork::getTemplateNames()) &&
            (array_key_exists($branch, Yii::$app->branches->getList()) || $branch == null)) {
            $functions = $this->permissionFunctionRepository->getTemplateLinkedPermissions($templateName);

            foreach ($functions as $function) {
                $this->save(
                    UserPermissionFunctionWork::fill(
                        $userId,
                        $function->id,
                        Yii::$app->branches->get($branch)
                    )
                );
            }

            return true;
        }

        throw new NotFoundHttpException("Неизвестный тип шаблона - $templateName или неизвестный отдел - $branch");
    }

    /**
     * Возвращает список PermissionFunctionWork для пользователя с ID = userId
     * @param $userId
     * @return PermissionFunctionWork[]
     */
    public function getPermissionsByUser($userId)
    {
        $permissions = array_merge($this->getPermanentPermissionsByUser($userId), $this->getTokenPermissionsByUser($userId));
        return array_values(ArrayHelper::index($permissions, 'id'));
    }

    public function getPermanentPermissionsByUser(int $userId): array
    {
        return PermissionFunctionWork::find()->where(['id' => UserPermissionFunctionWork::find()
            ->select('function_id')->where(['user_id' => $userId])])->all();
    }

    public function getTokenPermissionsByUser(int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        return PermissionFunctionWork::find()->where(['id' => PermissionTokenWork::find()
            ->select('function_id')->where(['user_id' => $userId])
            ->andWhere(['<=', 'start_time', $now])->andWhere(['>', 'end_time', $now])])->all();
    }

    public function getByUserPermissionBranch($userId, $permissionId, $branch = null)
    {
        $query = UserPermissionFunctionWork::find()
            ->where(['user_id' => $userId])
            ->andWhere(['function_id' => $permissionId]);

        if (!is_null($branch)) {
            $query = $query->andWhere(['branch' => $branch]);
        }
        else {
            $query = $query->andWhere(['IS', 'branch', null]);
        }

        return $query->one();
    }

    public function prepareCreate($userId, $functionId){
        $model = UserPermissionFunctionWork::fill($userId, $functionId);
        $command = Yii::$app->db->createCommand();
        $command->insert($model::tableName(), $model->getAttributes());
        return $command->getRawSql();
    }

    public function prepareDelete($userId, $functionId){
        $model = $this->getByUserPermissionBranch($userId, $functionId);
        if ($model) {
            $command = Yii::$app->db->createCommand();
            $command->delete($model::tableName(), $model->getAttributes());
            return $command->getRawSql();
        }

        return '';
    }

    public function save(UserPermissionFunctionWork $userFunction)
    {
        if (!$userFunction->save()) {
            throw new DomainException('Ошибка привязки правила к пользователю. Проблемы: '.json_encode($userFunction->getErrors()));
        }

        return $userFunction->id;
    }

    public function delete(PermissionFunctionWork $model)
    {
        return $model->delete();
    }
}
