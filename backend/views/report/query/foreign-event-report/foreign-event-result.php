<?php

/* @var $this yii\web\View */
/* @var $eventResult array */

use yii\helpers\Html;
use yii\widgets\ActiveForm;

?>

<?php
$this->title = 'Результат отчета по мероприятиям';
?>

<table class="table table-bordered">
    <tr>
        <th>Показатель</th>
        <th>Уровень</th>
        <th>Значение</th>
    </tr>
    <?php foreach($eventResult['result']['levels'] as $index => $result): ?>
        <tr>
            <td>Число учащихся, являющихся участниками</td>
            <td><?= Yii::$app->eventLevel->get($index) ?></td>
            <td><?= $result['participant'] ?></td>
        </tr>
        <tr>
            <td>Число учащихся, являющихся призерами</td>
            <td><?= Yii::$app->eventLevel->get($index) ?></td>
            <td><?= $result['prizes'] ?></td>
        </tr>
        <tr>
            <td>Число учащихся, являющихся победителями</td>
            <td><?= Yii::$app->eventLevel->get($index) ?></td>
            <td><?= $result['winners'] ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h5>Дополнительно</h5>
<table class="table table-bordered">
    <tr>
        <th>Показатель</th>
        <th>Значение</th>
    </tr>
    <tr>
        <td>Доля учащихся, являющихся победителями и призерами мероприятий, не ниже регионального уровня</td>
        <td><?= $eventResult['result']['percent'] ?></td>
    </tr>
</table>


<?php $form1 = ActiveForm::begin(['method' => 'post', 'action' => ['download-debug-xlsx']]); ?>
    <input type="hidden" name="debugData" value="<?= htmlspecialchars(json_encode($eventResult['debugData'], JSON_UNESCAPED_UNICODE)) ?>">
    <div class="d-flex align-items-center mb-3">
        <label for="format-events" class="form-label mb-0 me-2">Формат файла:</label>
        <select name="format" id="format-events" class="form-select me-3" style="width: 130px;">
            <option value="xlsx" selected>xlsx</option>
            <option value="csv">csv</option>
        </select>
        <?= Html::submitButton('Скачать подробный отчет учету достижений в мероприятиях', ['class' => 'btn btn-link']) ?>
    </div>
<?php ActiveForm::end(); ?>