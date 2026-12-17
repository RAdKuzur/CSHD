<?php

$config = [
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

if (!YII_ENV_TEST) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
    ];
}

return $config;
