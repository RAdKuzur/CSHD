<?php

use frontend\forms\certificate\IntermediateCertificateForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model IntermediateCertificateForm */

$this->title = 'Сгенерировать промежуточные сертификаты';
$this->params['breadcrumbs'][] = ['label' => 'Сертификаты', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="certificate-intermediate-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_intermediate-form', [
        'model' => $model,
    ]) ?>

</div>
