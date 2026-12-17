<?php

namespace common\forms;

use yii\base\Model;

class NewPasswordForm extends Model
{
    public $newPassword;
    public $confirmation;

    public function rules()
    {
        return [
            [['newPassword', 'confirmation'], 'required'],
            [['newPassword', 'confirmation'], 'string', 'min' => 12],
            ['newPassword', 'validateBytes'],
            ['confirmation', 'compare', 'compareAttribute' => 'newPassword', 'operator' => '===', 'message' => 'Пароли должны совпадать.'],
        ];
    }

    public function validateBytes($attribute)
    {
        if (strlen($this->$attribute) > 72 || strpos($this->$attribute, "\0") !== false) {
            $this->addError($attribute, 'Пароль должен содержать не более 72 байт и состоять из обычных символов.');
        }
    }

    public function attributeLabels()
    {
        return ['newPassword' => 'Новый пароль', 'confirmation' => 'Повторите пароль'];
    }
}
