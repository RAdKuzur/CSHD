<?php

use backend\forms\report\DodForm;
use backend\forms\report\SAForm;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model DodForm */
/* @var $form ActiveForm */
?>

<?php
$this->title = 'Отчет гос. задание';
?>

<style>
    .block-report{
        background: #e9e9e9;
        width: auto;
        padding: 10px 10px 0 10px;
        margin-bottom: 20px;
        border-radius: 10px;
        margin-right: 10px;
    }
</style>

<div class="man-hours-report-form">

    <h5><b>Введите период для генерации отчета</b></h5>
    <div class="col-xs-6 block-report">

        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'startDate', ['template' => '{label}&nbsp;{input}',
            'options' => ['class' => 'form-group form-inline']])->widget(\yii\jui\DatePicker::class, [
            'dateFormat' => 'php:d.m.Y',
            'language' => 'ru',
            'options' => [
                'id' => 'date1',
                'placeholder' => '',
                'class'=> 'form-control',
                'autocomplete'=>'off'
            ],
            'clientOptions' => [
                'changeMonth' => true,
                'changeYear' => true,
                'yearRange' => '2000:2100',
            ]])->label('С') ?>
    </div>

    <div class="col-xs-6 block-report">
        <?= $form->field($model, 'endDate', [ 'template' => '{label}&nbsp;{input}',
            'options' => ['class' => 'form-group form-inline']])->widget(\yii\jui\DatePicker::class, [
            'dateFormat' => 'php:d.m.Y',
            'language' => 'ru',
            'options' => [
                'id' => 'date2',
                'placeholder' => '',
                'class'=> 'form-control',
                'autocomplete'=>'off'
            ],
            'clientOptions' => [
                'changeMonth' => true,
                'changeYear' => true,
                'yearRange' => '2000:2100',
            ]])->label('По') ?>
    </div>
    <div class="panel-body" style="padding: 0; margin: 0"></div>

    <?php
    $arr = [SAForm::MAN_HOURS_FAIR => 'Метод, учитывающий неявки', SAForm::MAN_HOURS_ALL => 'Метод, игнорирующий неявки'];
    echo $form->field($model, 'type')->radioList($arr, ['item' => function ($index, $label, $name, $checked, $value) {
        return
            '<div class="checkbox" style="font-size: 16px; font-family: Arial; color: black;">
                    <label for="methods-'. $index .'">
                        <input style="margin-left: -20px" id="methods-'. $index .'" name="'. $name .'" type="radio" '. $checked .' value="'. $value .'">
                        '. $label .'
                    </label>
                </div>';
    }])->label('Метод подсчета человеко-часов');
    ?>

    <div class="panel-body" style="padding: 0; margin: 0"></div>

    <div class="form-group">
        <?= Html::submitButton('Скачать отчет', ['class' => 'btn btn-primary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>


<script>
    var elem = document.getElementById('date1');

    // разбор даты из формата дд.мм.гггг
    function parseRuDate(value) {
        var parts = value.split('.');
        if (parts.length !== 3) {
            return null;
        }
        return new Date(parts[2], parts[1] - 1, parts[0]);
    }

    // форматирование даты в дд.мм.гггг
    function formatRuDate(date) {
        return ('0' + date.getDate()).slice(-2) + '.' +
            ('0' + (date.getMonth() + 1)).slice(-2) + '.' +
            date.getFullYear();
    }

    elem.onchange = function()
    {
        var startDate = parseRuDate(elem.value);
        if (!startDate || isNaN(startDate.getTime())) {
            return;
        }
        startDate.setFullYear(startDate.getFullYear() + 1);
        document.getElementById('date2').value = formatRuDate(startDate);
    }
</script>
