<?php

namespace backend\controllers;

use backend\forms\TokensForm;
use backend\models\forms\UserForm;
use backend\models\search\SearchUser;
use backend\services\PermissionTokenService;
use common\components\access\RubacComponent;
use common\components\traits\AccessControl;
use common\models\work\UserWork;
use common\repositories\dictionaries\PeopleRepository;
use common\repositories\general\UserRepository;
use common\repositories\rubac\PermissionFunctionRepository;
use common\repositories\rubac\PermissionTokenRepository;
use common\repositories\rubac\UserPermissionFunctionRepository;
use DomainException;
use frontend\models\work\rubac\PermissionFunctionWork;
use frontend\models\work\rubac\PermissionTokenWork;
use Yii;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;

class UserController extends Controller
{
    use AccessControl;

    private UserRepository $repository;
    private PeopleRepository $peopleRepository;
    private PermissionFunctionRepository $permissionRepository;
    private UserPermissionFunctionRepository $userPermissionRepository;
    private PermissionTokenService $tokenService;

    public function __construct(
        $id,
        $module,
        UserRepository $repository,
        PeopleRepository $peopleRepository,
        PermissionFunctionRepository $permissionRepository,
        UserPermissionFunctionRepository $userPermissionRepository,
        PermissionTokenService $tokenService,
        $config = []
    )
    {
        parent::__construct($id, $module, $config);
        $this->repository = $repository;
        $this->peopleRepository = $peopleRepository;
        $this->permissionRepository = $permissionRepository;
        $this->userPermissionRepository = $userPermissionRepository;
        $this->tokenService = $tokenService;
    }

    public function actionIndex()
    {
        $searchModel = new SearchUser();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCreate()
    {
        $model = new UserForm(
            new UserWork(),
            $this->peopleRepository->getAll(),
            [],
            $this->permissionRepository->getAllPermissions()
        );

        if ($model->load(Yii::$app->request->post())) {
            $this->checkAdminPermissionChanges($model);
            $this->repository->save($model->entity);
            $model->savePermissions();
            $model->releaseEvents();
            return $this->redirect(['view', 'id' => $model->entity->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = new UserForm(
            $this->repository->get($id),
            $this->peopleRepository->getAll(),
            $this->userPermissionRepository->getPermanentPermissionsByUser((int)$id),
            $this->permissionRepository->getAllPermissions()
        );

        if ($model->load(Yii::$app->request->post())) {
            $this->checkAdminPermissionChanges($model);
            $this->repository->save($model->entity);
            $model->savePermissions();
            $model->releaseEvents();
            return $this->redirect(['view', 'id' => $model->entity->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionView($id)
    {
        $model = new UserForm(
            $this->repository->get($id),
            $this->peopleRepository->getAll(),
            $this->userPermissionRepository->getPermissionsByUser($id),
            $this->permissionRepository->getAllPermissions()
        );

        return $this->render('view', [
            'model' => $model
        ]);
    }

    public function actionTokens()
    {
        $model = new TokensForm();

        if ($model->load(Yii::$app->request->post())) {
            if (!$model->validate()) {
                throw new DomainException('Ошибка валидации. Проблемы: ' . json_encode($model->getErrors()));
            }

            if ($this->tokenService->saveToken($model)) {
                Yii::$app->session->setFlash('success', "Токен успешно выдан пользователю с ID {$model->userId} на {$model->duration} ч.");
            }

            return $this->redirect(['tokens']);
        }

        return $this->render('tokens', [
            'model' => $model
        ]);
    }

    private function checkAdminPermissionChanges(UserForm $model): void
    {
        if (Yii::$app->rubac->canManagePasswords()) {
            return;
        }
        $protected = [];
        foreach ($model->permissions as $permission) {
            if (in_array($permission->short_code, RubacComponent::PASSWORD_ADMIN_PERMISSIONS, true)) {
                $protected[] = $permission->id;
            }
        }
        if (array_intersect($protected, $model->userPermissions)
            || array_intersect($protected, ArrayHelper::getColumn($model->prevUserPermissions, 'id'))) {
            throw new ForbiddenHttpException('Для управления настройками администратора требуются постоянные административные права.');
        }
    }

    public function actionDeleteToken($id)
    {
        if ($this->tokenService->deleteToken($id)) {
            Yii::$app->session->setFlash('success', "Токен успешно отозван");
        }
        else {
            Yii::$app->session->setFlash('danger', "Ошибка при попытке отзыва токена");
        }

        return $this->redirect(['tokens']);
    }

    /**
     * Deletes an existing User model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        /** @var UserWork $model */
        $model = $this->repository->get($id);
        $permissions = $this->userPermissionRepository->getPermissionsByUser($id);
        foreach ($permissions as $permission) {
            $this->userPermissionRepository->delete($permission);
        }
        $this->repository->delete($model);

        return $this->redirect(['index']);
    }


    public function beforeAction($action)
    {
        $result = $this->checkActionAccess($action);
        if ($result['url'] !== '') {
            $this->redirect($result['url']);
            return $result['status'];
        }

        return parent::beforeAction($action);
    }
}
