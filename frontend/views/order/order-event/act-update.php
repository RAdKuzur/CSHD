<?php

use frontend\assets\AppAsset;
use frontend\models\work\dictionaries\ForeignEventParticipantsWork;
use frontend\models\work\team\ActParticipantWork;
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
$orderUrl = ['view', 'id' => $orderId];
$this->params['breadcrumbs'][] = ['label' => 'Приказ об участии', 'url' => $orderUrl];
$this->params['breadcrumbs'][] = 'Редактирование';
$this->registerCssFile('@web/css/act-editor.css', ['depends' => [AppAsset::class]]);

$modelAct = $modelActs[0];
$modelAct->team = $defaultTeam;
$nominationItems = array_filter($nominations, static function ($nomination) {
    return $nomination !== null && $nomination !== '';
});
$nominationItems = array_combine($nominationItems, $nominationItems);
$teamItems = array_combine($teams, $teams);
$teacherItems = ArrayHelper::map($people, 'id', 'fullFio');
$soloType = (string) ActParticipantWork::TYPE_SOLO;

$this->registerJs(<<<JS
    const typeGroup = document.querySelector('.act-editor__participation');
    const teamField = document.getElementById('team-field');

    function updateTeamVisibility() {
        teamField.hidden = typeGroup.querySelector('input:checked')?.value === '$soloType';
    }

    typeGroup.addEventListener('change', updateTeamVisibility);
    updateTeamVisibility();
JS);
?>

<div class="act-editor">
    <header class="act-editor__header">
        <h1><?= Html::encode($this->title) ?></h1>
        <?= Html::a('К приказу', $orderUrl, ['class' => 'act-editor__back']) ?>
    </header>

    <?php $form = ActiveForm::begin(['id' => 'dynamic-form']); ?>
    <section class="act-editor__section" aria-labelledby="act-participants-heading">
        <h2 id="act-participants-heading">Состав участников</h2>

        <div class="act-editor__fields">
            <?= $form->field($modelAct, '[0]type', ['options' => ['class' => 'form-group act-editor__full-width']])
                ->radioList([
                    ActParticipantWork::TYPE_SOLO => 'Личное участие',
                    ActParticipantWork::TYPE_TEAM => 'Командное участие',
                ], [
                    'class' => 'act-editor__participation',
                    'aria-labelledby' => 'act-participation-label',
                ])->label('Тип участия', ['id' => 'act-participation-label']) ?>

            <div class="act-editor__full-width" id="team-field"<?= (string) $modelAct->type === $soloType ? ' hidden' : '' ?>>
                <?= $form->field($modelAct, '[0]team')->dropDownList($teamItems, [
                    'class' => 'form-select',
                    'prompt' => 'Выберите команду',
                ])->label('Команда') ?>
            </div>

            <?= $form->field($modelAct, '[0]participant')->widget(Select2::class, [
                'data' => ArrayHelper::map($participants, 'id', static function (ForeignEventParticipantsWork $model) {
                    return $model->getFullFioWithBirthdate();
                }),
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
                'options' => [
                    'prompt' => 'Выберите отделы',
                    'multiple' => true,
                ],
                'pluginOptions' => ['allowClear' => true],
            ])->label('Отделы') ?>

            <?= $form->field($modelAct, '[0]firstTeacher')->widget(Select2::class, [
                'data' => $teacherItems,
                'options' => ['prompt' => 'Выберите педагога'],
                'pluginOptions' => ['allowClear' => true],
            ])->label('Первый педагог') ?>

            <?= $form->field($modelAct, '[0]secondTeacher')->widget(Select2::class, [
                'data' => $teacherItems,
                'options' => ['prompt' => 'Выберите педагога'],
                'pluginOptions' => ['allowClear' => true],
            ])->label('Второй педагог (при необходимости)') ?>
        </div>
    </section>

    <section class="act-editor__section" aria-labelledby="act-details-heading">
        <h2 id="act-details-heading">Параметры участия</h2>

        <div class="act-editor__fields">
            <?= $form->field($modelAct, '[0]focus')->dropDownList(Yii::$app->focus->getList(), [
                'class' => 'form-select',
                'prompt' => 'Выберите направленность',
            ])->label('Направленность') ?>

            <?= $form->field($modelAct, '[0]form')->dropDownList(Yii::$app->eventWay->getList(), [
                'class' => 'form-select',
                'prompt' => 'Выберите форму реализации',
            ])->label('Форма реализации') ?>

            <?= $form->field($modelAct, '[0]nomination', ['options' => ['class' => 'form-group act-editor__full-width']])
                ->dropDownList($nominationItems, [
                    'class' => 'form-select',
                    'prompt' => 'Выберите номинацию',
                ])->label('Номинация') ?>
        </div>
    </section>

    <section class="act-editor__section" aria-labelledby="act-materials-heading">
        <h2 id="act-materials-heading">Материалы</h2>

        <div class="act-editor__materials">
            <?= $form->field($modelAct, '[0]actFiles')->fileInput(['class' => 'form-control'])->label('Прикрепить файл') ?>
            <?php if ($tables !== ''): ?>
                <div class="act-editor__files">
                    <?= $tables ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="act-editor__actions">
        <?= Html::submitButton('Сохранить изменения', ['class' => 'btn act-editor__save']) ?>
        <?= Html::a('Удалить акт', ['act-delete', 'id' => $act->id], [
            'class' => 'btn act-editor__delete',
            'data' => [
                'confirm' => 'Удалить акт об участии?',
                'method' => 'post',
            ],
        ]) ?>
    </footer>
    <?php ActiveForm::end(); ?>
</div>
