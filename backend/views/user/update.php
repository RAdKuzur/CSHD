<?php

use backend\models\forms\UserForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model UserForm */

$this->title = 'Редактировать пользователя: ' . $model->entity->getFullName();
$this->params['breadcrumbs'][] = ['label' => 'Пользователи', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->entity->getFullName(), 'url' => ['view', 'id' => $model->entity->id]];
$this->params['breadcrumbs'][] = 'Редактирование';
?>
<div class="user-update">

    <h1><?= Html::encode($this->title) ?></h1>

    <?php if ((int)Yii::$app->user->id !== (int)$model->entity->id && Yii::$app->rubac->canManagePasswords()): ?>
        <p><?= Html::a('Задать новый пароль', ['/user-password/set', 'id' => $model->entity->id], ['class' => 'btn btn-warning']) ?></p>
    <?php endif; ?>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
