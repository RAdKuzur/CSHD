<?php

namespace backend\models\forms;

use yii\base\Model;

class PasswordResetConfirmation extends Model
{
    public $currentPassword;

    public function rules()
    {
        return [
            ['currentPassword', 'required'],
            ['currentPassword', 'string'],
        ];
    }

    public function attributeLabels()
    {
        return ['currentPassword' => 'Текущий пароль администратора'];
    }
}
