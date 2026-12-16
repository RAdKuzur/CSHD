<?php

use frontend\models\work\dictionaries\ForeignEventParticipantsWork;
use kartik\select2\Select2;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\JsExpression;
use yii\widgets\ActiveForm;

/* @var $modelActs */
/* @var $this yii\web\View */
/* @var $people */
/* @var $teams */
/* @var $nominations */
/* @var $defaultTeam */
/* @var $act */
/* @var $tables */
/* @var $participants */
/* @var $orderId */

$this->title = 'Изменить акт об участии';
$this->params['breadcrumbs'][] = ['label' => 'Приказ об участии', 'url' => ['view', 'id' => $orderId]];
$this->params['breadcrumbs'][] = 'Редактирование';

$modelAct = $modelActs[0];
$modelAct->team = $defaultTeam;
$nominationItems = array_filter($nominations, static function ($nomination) {
    return $nomination !== null && $nomination !== '';
});
$nominationItems = array_combine($nominationItems, $nominationItems);
$teamItems = array_combine($teams, $teams);
?>

<div class="act-participant-update">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php $form = ActiveForm::begin(['id' => 'dynamic-form']); ?>
    <div class="bordered-div" id="acts">
        <div class="panel-body">
            <?= $form->field($modelAct, '[0]type')->radioList([
                '0' => 'Личное участие',
                '1' => 'Командное участие',
            ], [
                'itemOptions' => [
                    'class' => 'radio-inline',
                    'onchange' => 'toggleTeamField(this)',
                ],
            ])->label('Тип участия') ?>

            <?= $form->field($modelAct, '[0]participant')->widget(Select2::class, [
                'data' => ArrayHelper::map($participants, 'id', static function (ForeignEventParticipantsWork $model) {
                    return $model->getFullFioWithBirthdate();
                }),
                'size' => Select2::LARGE,
                'options' => [
                    'prompt' => 'Выберите участника',
                    'multiple' => true,
                ],
                'pluginOptions' => [
                    'allowClear' => true,
                    'minimumInputLength' => 2,
                    'ajax' => [
                        'url' => Url::to(['order/order-event/participants-list']),
                        'dataType' => 'json',
                        'data' => new JsExpression('function(params) { return { q: params.term, page: params.page || 1 }; }'),
                        'processResults' => new JsExpression('function(data, params) {
                            params.page = params.page || 1;
                            return {
                                results: data.items,
                                pagination: { more: (params.page * 30) < data.total_count }
                            };
                        }'),
                    ],
                ],
            ])->label('ФИО участников') ?>

            <?= $form->field($modelAct, '[0]branch')->widget(Select2::class, [
                'data' => Yii::$app->branches->getList(),
                'size' => Select2::LARGE,
                'options' => [
                    'prompt' => 'Выберите отделы',
                    'multiple' => true,
                ],
                'pluginOptions' => ['allowClear' => true],
            ])->label('Отделы') ?>

            <?= $form->field($modelAct, '[0]firstTeacher')->widget(Select2::class, [
                'data' => ArrayHelper::map($people, 'id', 'fullFio'),
                'size' => Select2::LARGE,
                'options' => ['prompt' => '---'],
                'pluginOptions' => ['allowClear' => true],
            ])->label('ФИО первого педагога') ?>

            <?= $form->field($modelAct, '[0]secondTeacher')->widget(Select2::class, [
                'data' => ArrayHelper::map($people, 'id', 'fullFio'),
                'size' => Select2::LARGE,
                'options' => ['prompt' => '---'],
                'pluginOptions' => ['allowClear' => true],
            ])->label('ФИО второго педагога (при необходимости)') ?>

            <?= $form->field($modelAct, '[0]focus')->dropDownList(Yii::$app->focus->getList(), [
                'prompt' => '---',
            ])->label('Направленность') ?>

            <?= $form->field($modelAct, '[0]form')->dropDownList(Yii::$app->eventWay->getList(), [
                'prompt' => '---',
            ])->label('Форма реализации') ?>

            <?= $form->field($modelAct, '[0]nomination')->dropDownList($nominationItems, [
                'prompt' => '--- Выберите номинацию ---',
            ])->label('Номинация') ?>

            <div id="team-field">
                <?= $form->field($modelAct, '[0]team')->dropDownList($teamItems, [
                    'prompt' => '--- Выберите команду ---',
                ])->label('Команда') ?>
            </div>

            <?= $form->field($modelAct, '[0]actFiles')->fileInput()->label('Представленные материалы') ?>
            <?= $tables ?>
        </div>

        <?= Html::submitButton('Сохранить', ['class' => 'btn btn-success']) ?>
        <?= Html::a('Удалить', ['act-delete', 'id' => $act->id], [
            'class' => 'btn btn-danger',
            'data' => [
                'confirm' => 'Удалить акт об участии?',
                'method' => 'post',
            ],
        ]) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<script>
    function toggleTeamField(radio) {
        if (radio.checked) {
            document.getElementById('team-field').hidden = radio.value === '0';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[name="ActParticipantForm[0][type]"]').forEach(toggleTeamField);
    });
</script>
