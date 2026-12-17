<?php

return [
    'bootstrap' => ['user'],
    'controllerMap' => [
        'password-change' => \common\controllers\PasswordChangeController::class,
    ],
    'components' => [
        'user' => ['class' => \common\components\access\CredentialUser::class],
        'request' => [
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => '',
        ],
    ],
];
