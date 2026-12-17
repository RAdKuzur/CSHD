<?php

namespace console\controllers;

use common\repositories\general\PasswordResetRepository;
use common\services\general\PasswordResetService;
use DomainException;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

class PasswordResetController extends Controller
{
    public function actionRetry(int $userId): int
    {
        $latest = (Yii::createObject(PasswordResetRepository::class))->latestBatch();
        try {
            if ($latest && (Yii::createObject(PasswordResetService::class))->retry((int)$latest['id'], $userId)) {
                $this->stdout("Повторная отправка поставлена в очередь.\n");
                return ExitCode::OK;
            }
        } catch (DomainException $exception) {
            $this->stderr($exception->getMessage() . "\n");
            return ExitCode::TEMPFAIL;
        }
        $this->stderr("Отправку для этой учётной записи нельзя повторить.\n");
        return ExitCode::DATAERR;
    }

    public function actionSend(int $limit = 50): int
    {
        if ($limit < 1) {
            $this->stderr("Размер пачки должен быть положительным.\n");
            return ExitCode::USAGE;
        }

        try {
            $processed = (Yii::createObject(PasswordResetService::class))->sendPending($limit);
        } catch (DomainException $exception) {
            $this->stderr($exception->getMessage() . "\n");
            return ExitCode::TEMPFAIL;
        }

        $this->stdout("Обработано писем: {$processed}\n");
        return ExitCode::OK;
    }
}
