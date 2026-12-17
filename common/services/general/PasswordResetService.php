<?php

namespace common\services\general;

use common\models\User;
use common\repositories\general\PasswordResetRepository;
use common\repositories\general\UserRepository;
use common\repositories\rubac\PermissionTokenRepository;
use DomainException;
use Throwable;
use Yii;
use yii\mutex\MysqlMutex;

class PasswordResetService
{
    private const LOCK = 'password-reset-batch';
    private const LIFETIME = 86400;
    private PasswordResetRepository $resets;
    private UserRepository $users;
    private PermissionTokenRepository $tokens;

    public function __construct(PasswordResetRepository $resets, UserRepository $users, PermissionTokenRepository $tokens)
    {
        $this->resets = $resets;
        $this->users = $users;
        $this->tokens = $tokens;
    }

    public function setPassword(User $actor, User $target, string $password): bool
    {
        return Yii::$app->db->transaction(function () use ($actor, $target, $password) {
            $current = $this->users->lockAccount((int)$actor->id);
            return $current && (int)$current->status === User::STATUS_ACTIVE
                && !$current->getRequiresPasswordChange() && $current->validateAuthKey($actor->getAuthKey())
                && $this->users->replaceCredentials($target, $password);
        });
    }

    public function start(User $actor, string $currentPassword): int
    {
        $mutex = $this->acquireLock();
        try {
            return Yii::$app->db->transaction(function () use ($actor, $currentPassword) {
                $freshActor = $this->users->lockAccount((int)$actor->id);
                if (!$freshActor || (int)$freshActor->status !== User::STATUS_ACTIVE
                    || !$freshActor->validateAuthKey($actor->getAuthKey())
                    || !$freshActor->validatePassword($currentPassword) || !Yii::$app->rubac->canManagePasswords()) {
                    throw new DomainException('Не удалось подтвердить пароль администратора.');
                }
                $latest = $this->resets->latestBatch();
                if ($latest && $this->resets->getDeliveries((int)$latest['id'], PasswordResetRepository::PENDING, 1)) {
                    throw new DomainException('Предыдущая рассылка ещё выполняется.');
                }
                if (!$this->resets->workerIsAvailable()) {
                    throw new DomainException('Фоновая отправка писем недоступна. Сброс не начат.');
                }

                $hash = Yii::$app->security->generatePasswordHash(Yii::$app->security->generateRandomString(40));
                $batchId = $this->resets->startBatch((int)$actor->id);
                $this->resets->revokeCredentials($batchId, $hash);
                $this->resets->recordRevokedTokens($batchId, $this->tokens->revokeAll());
                return $batchId;
            });
        } finally {
            $mutex->release(self::LOCK);
        }
    }

    public function retry(int $batchId, int $userId): bool
    {
        $mutex = $this->acquireLock();
        try {
            $latest = $this->resets->latestBatch();
            return $latest && (int)$latest['id'] === $batchId && ($this->resets->updateDelivery(
                $batchId,
                $userId,
                PasswordResetRepository::PENDING,
                PasswordResetRepository::FAILED
            ) || $this->resets->updateDelivery(
                $batchId,
                $userId,
                PasswordResetRepository::PENDING,
                PasswordResetRepository::SENT
            ));
        } finally {
            $mutex->release(self::LOCK);
        }
    }

    public function sendPending(int $limit): int
    {
        $mutex = $this->acquireLock();
        try {
            $this->resets->recordWorkerHeartbeat();
            $latest = $this->resets->latestBatch();
            if (!$latest) {
                return 0;
            }
            $deliveries = $this->resets->getDeliveries((int)$latest['id'], PasswordResetRepository::PENDING, $limit);
            foreach ($deliveries as $delivery) {
                $batchId = (int)$delivery['batch_id'];
                $userId = (int)$delivery['user_id'];
                $status = $this->deliver($batchId, $userId);
                $this->resets->updateDelivery($batchId, $userId, $status, PasswordResetRepository::PENDING);
            }
            return count($deliveries);
        } finally {
            $mutex->release(self::LOCK);
        }
    }

    private function deliver(int $batchId, int $userId): string
    {
        $user = User::findOne($userId);
        if (!$user || (int)$user->status === User::STATUS_DELETED || (int)$user->password_reset_batch_id !== $batchId) {
            return PasswordResetRepository::SKIPPED;
        }
        if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return PasswordResetRepository::FAILED;
        }

        $password = Yii::$app->security->generateRandomString(24);
        $expiresAt = time() + self::LIFETIME;
        if (!$this->users->replaceCredentials($user, $password, $expiresAt, $batchId)) {
            return PasswordResetRepository::SKIPPED;
        }

        try {
            $sent = Yii::$app->mailer->compose()
                ->setFrom(Yii::$app->params['passwordResetSenderEmail'] ?? 'noreply@schooltech.ru')
                ->setTo($user->email)
                ->setSubject('Временный пароль ЦСХД')
                ->setTextBody("Ваш временный пароль: {$password}\n\n"
                    . 'Он действует 24 часа. При входе ЦСХД попросит вас установить новый пароль.')
                ->send();
        } catch (Throwable $exception) {
            $sent = false;
        }

        return $sent ? PasswordResetRepository::SENT : PasswordResetRepository::FAILED;
    }

    private function acquireLock(): MysqlMutex
    {
        $mutex = new MysqlMutex();
        if (!$mutex->acquire(self::LOCK)) {
            throw new DomainException('Выполняется другая операция массового сброса. Повторите попытку позже.');
        }
        return $mutex;
    }
}
