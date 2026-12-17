<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'Задать новый пароль';
$this->params['breadcrumbs'][] = ['label' => 'Пользователи', 'url' => ['/user/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<h1><?= Html::encode($this->title) ?></h1>
<p>Пользователь <?= Html::encode($user->username) ?>. После сохранения его текущие сеансы завершатся.</p>
<?php $form = ActiveForm::begin(['enableClientValidation' => false]); ?>
<?= $this->render('@common/views/password-change/_fields', ['form' => $form, 'model' => $model]) ?>
<?= Html::submitButton('Установить пароль', ['class' => 'btn btn-primary']) ?>
<?php ActiveForm::end(); ?>
