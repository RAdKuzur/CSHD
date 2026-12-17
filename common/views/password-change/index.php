<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'Установите новый пароль';
?>
<h1><?= Html::encode($this->title) ?></h1>
<p>Для продолжения работы смените временный пароль. Используйте не менее 12 символов.</p>
<?php $form = ActiveForm::begin(['enableClientValidation' => false]); ?>
<?= $this->render('_fields', ['form' => $form, 'model' => $model]) ?>
<?= Html::submitButton('Сохранить пароль', ['class' => 'btn btn-primary']) ?>
<?php ActiveForm::end(); ?>
<?= Html::beginForm(['logout'], 'post', ['class' => 'mt-3']) ?>
<?= Html::submitButton('Выйти', ['class' => 'btn btn-link']) ?>
<?= Html::endForm() ?>
