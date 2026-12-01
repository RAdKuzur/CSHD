<?php

use common\repositories\educational\CertificateTemplatesRepository;
use frontend\components\GroupParticipantWidget;
use frontend\forms\certificate\IntermediateCertificateForm;
use yii\data\ActiveDataProvider;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model IntermediateCertificateForm */
/* @var $form yii\widgets\ActiveForm */
?>

<style>
    /* Убираем вложенные скроллбары: скроллится только страница, списки раскрыты полностью */
    .certificate-intermediate-form .training-group {
        max-height: none;
        overflow-y: visible;
    }
    .certificate-intermediate-form .training-group-participant {
        max-height: none;
        overflow-y: visible;
    }
    .certificate-intermediate-form .card {
        margin-bottom: 20px;
    }
    .certificate-intermediate-form .card-header {
        font-weight: bold;
    }
</style>

<div class="certificate-intermediate-form">

    <?php $form = ActiveForm::begin([
        'options' => ['target' => '_blank', 'id' => 'form1']
    ]); ?>

    <div class="row">
        <div class="col-md-4">

            <div class="card">
                <div class="card-header">Параметры сертификата</div>
                <div class="card-body">

                    <div class="row">
                        <div class="col-6">
                            <?= $form->field($model, 'passedHours')->textInput(['type' => 'number', 'min' => 0])->label('Пройдено') ?>
                        </div>
                        <div class="col-6">
                            <?= $form->field($model, 'totalHours')->textInput(['type' => 'number', 'min' => 0])->label('Из (ак. ч.)') ?>
                        </div>
                    </div>

                    <?= $form->field($model, 'certDate')->input('date')->label('Дата выдачи') ?>

                    <?= $form->field($model, 'projectType')->dropDownList(
                            $model->getProjectTypes()
                        )->label('Тип проекта')
                    ?>

                    <?= $form->field($model, 'programName')->dropDownList(
                            $model->programs
                        )->label('Название программы')
                    ?>

                    <?= $form->field($model, 'projectName')->textInput(['maxlength' => true])->label('Название проекта') ?>

                    <?= $form->field($model, 'templateId')->dropDownList(
                            ArrayHelper::map(
                                (Yii::createObject(CertificateTemplatesRepository::class))->getAll(),
                                'id', 'name'
                            )
                        )->label('Шаблон')
                    ?>

                </div>
            </div>

        </div>
        <div class="col-md-8">

            <div class="card">
                <div class="card-header">Получатели сертификата</div>
                <div class="card-body">

                    <?= GroupParticipantWidget::widget([
                        'config' => [
                            'groupUrl' => 'get-groups',
                            'participantUrl' => 'get-active-participants'
                        ],
                        'groupCheckOption' => [$model->groupId],
                        'dataProviderGroup' => new ActiveDataProvider([
                            'query' => $model->groupQuery
                        ]),
                        'dataProviderParticipant' => new ActiveDataProvider([
                            'query' => $model->participantQuery,
                            'pagination' => false,
                        ]),
                    ]);
                    ?>

                </div>
            </div>

        </div>
    </div>

    <div class="form-group">
        <?= Html::submitButton('Сгенерировать', ['class' => 'btn btn-success btn-lg']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
