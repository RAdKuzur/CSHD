<?php

use common\repositories\general\PasswordResetRepository as Reset;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'Массовый сброс паролей';
$this->params['breadcrumbs'][] = ['label' => 'Пользователи', 'url' => ['/user/index']];
$this->params['breadcrumbs'][] = $this->title;
$statuses = [
    Reset::PENDING => 'В очереди',
    Reset::SENT => 'Принято почтовым сервером',
    Reset::FAILED => 'Ошибка отправки',
    Reset::SKIPPED => 'Учётная запись изменилась',
];
?>
<h1><?= Html::encode($this->title) ?></h1>
<p>Получателей временных паролей: <?= Html::encode($recipientCount) ?>.</p>
<p>После подтверждения система отзовёт токены и завершит сеансы всех пользователей, включая ваш.
    Письма будут отправлены из очереди. Временный пароль действует 24 часа и требует смены при входе.</p>
<?php $form = ActiveForm::begin(['enableClientValidation' => false]); ?>
<?php if (!$workerAvailable): ?>
    <p class="alert alert-warning">Фоновая отправка писем сейчас недоступна.</p>
<?php endif; ?>
<?= $form->field($model, 'currentPassword')->passwordInput([
    'autocomplete' => 'current-password',
    'value' => '',
    'disabled' => !$workerAvailable,
]) ?>
<?= Html::submitButton('Подтвердить массовый сброс', ['class' => 'btn btn-danger', 'disabled' => !$workerAvailable]) ?>
<?php ActiveForm::end(); ?>

<?php if ($batch): ?>
    <h2>Последняя операция</h2>
    <p>Операция №<?= Html::encode($batch['id']) ?> от <?= Yii::$app->formatter->asDatetime((int)$batch['created_at']) ?>.
        Отозвано токенов: <?= Html::encode($batch['revoked_tokens']) ?>.</p>
    <table class="table table-striped">
        <thead><tr><th>Пользователь</th><th>Статус отправки</th><th>Действие</th></tr></thead>
        <tbody>
        <?php foreach ($deliveries as $delivery): ?>
            <tr>
                <td><?= Html::a('№' . $delivery['user_id'], ['/user/view', 'id' => $delivery['user_id']]) ?></td>
                <td><?= Html::encode($statuses[$delivery['status']]) ?></td>
                <td>
                    <?php if (in_array($delivery['status'], [Reset::FAILED, Reset::SENT], true)): ?>
                        <?= Html::beginForm(['retry', 'batchId' => $batch['id'], 'userId' => $delivery['user_id']], 'post') ?>
                        <?= Html::submitButton('Повторить отправку', ['class' => 'btn btn-outline-primary btn-sm']) ?>
                        <?= Html::endForm() ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
