<?php

/* @var $this yii\web\View */
/* @var $manHoursResult array */
/* @var $participantsResult array */

use backend\forms\report\ManHoursReportForm;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

?>

<?php
$this->title = 'Результат отчета по обучающимся';
?>

<div>
<h2>Результат отчета по обучающимся</h2>


    <?php if (!empty($manHoursResult['result'])): ?>
        <p>Человеко-часы: <?= $manHoursResult['result'] ?></p>
    <?php endif; ?>
<?php if (!empty($participantsResult)):
    $total = $participantsResult['result'];

    if (is_array($participantsResult['result'])) {
        $total = array_sum($participantsResult['result']);
    }
    ?>
    <p>
        <?php if (!is_array($participantsResult['result'])): ?>
            Уникальные обучающиеся: <strong><?= $total ?></strong>
        <?php else: ?>
            Обучающиеся: <strong><?= $total ?></strong>
        <?php endif; ?>
    </p>
    <table class="table table-striped">
        <?php if (is_array($participantsResult['result'])): ?>
            <?php foreach($participantsResult['result'] as $index => $participantChapter): ?>
                <tr><td><?= ManHoursReportForm::$types[$index] ?></td><td><?= $participantChapter ?></td></tr>
            <?php endforeach; ?>
        <?php else: ?>

        <?php endif; ?>
    </table>
<?php else: ?>
<!--    <p>вывод обучающихся доступен только при выборе одного преподавателя:</p>-->
<?php endif; ?>

<?php if (!empty($manHoursResult) || !empty($participantsResult)): ?>
    <h2>Опция скачивания:</h2>
<?php endif; ?>

    <?php if (!empty($manHoursResult)): ?>
        <?php
        $downloadType = ((int)$model->method === ManHoursReportForm::MAN_HOURS_PROGRAM)
                ? ManHoursReportForm::MAN_HOURS_PROGRAM
                : ManHoursReportForm::MAN_HOURS_REPORT;
        ?>
        <?php $form1 = ActiveForm::begin([
                'method' => 'post',
                'action' => [
                        'download-debug-xlsx',
                        'type' => $downloadType,
                ],
        ]); ?>
        <input type="hidden" name="debugData" value="<?= htmlspecialchars(json_encode($manHoursResult['debugData'], JSON_UNESCAPED_UNICODE)) ?>">
        <div class="d-flex align-items-center mb-3">
            <label for="format-hours" class="form-label mb-0 me-2">Формат файла:</label>
            <select name="format" id="format-hours" class="form-select me-3" style="width: 130px;">
                <option value="xlsx" selected>xlsx</option>
                <option value="csv">csv</option>
            </select>
            <?= Html::submitButton('Скачать подробный отчет по человеко-часам', ['class' => 'btn btn-primary']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>

<?php if (!empty($participantsResult)): ?>
    <?php $form2 = ActiveForm::begin(['method' => 'post', 'action' => ['download-debug-xlsx', 'type' => ManHoursReportForm::PARTICIPANT_START_BEFORE_FINISH_IN]]); ?>
        <input type="hidden" name="debugData" value="<?= htmlspecialchars(json_encode($participantsResult['debugData'], JSON_UNESCAPED_UNICODE)) ?>">
        <div class="d-flex align-items-center mb-3">
            <label for="format-participants" class="form-label mb-0 me-2">Формат файла:</label>
            <select name="format" id="format-participants" class="form-select me-3" style="width: 130px;">
                <option value="xlsx" selected>xlsx</option>
                <option value="csv">csv</option>
            </select>
            <?= Html::submitButton('Скачать подробный отчет по обучающимся', ['class' => 'btn btn-primary']) ?>
        </div>
    <?php ActiveForm::end(); ?>
<?php endif; ?>

</div>

