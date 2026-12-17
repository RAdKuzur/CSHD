<?php
$options = ['autocomplete' => 'new-password', 'value' => ''];
?>
<?= $form->field($model, 'newPassword')->passwordInput($options) ?>
<?= $form->field($model, 'confirmation')->passwordInput($options) ?>
