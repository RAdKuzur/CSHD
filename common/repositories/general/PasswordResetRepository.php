<?php

namespace common\repositories\general;

use common\models\User;
use Yii;
use yii\db\Query;

class PasswordResetRepository
{
    public const BATCH = '{{%password_reset_batch}}';
    public const DELIVERY = '{{%password_reset_delivery}}';
    public const PENDING = 'pending';
    public const SENT = 'sent';
    public const FAILED = 'failed';
    public const SKIPPED = 'skipped';

    public function countRecipients(): int
    {
        return (int)User::find()->where(['<>', 'status', User::STATUS_DELETED])->count();
    }

    public function latestBatch(): ?array
    {
        return (new Query())->from(self::BATCH)->orderBy(['id' => SORT_DESC])->one() ?: null;
    }

    public function workerIsAvailable(): bool
    {
        return (new Query())->from('{{%password_reset_worker}}')
            ->where(['id' => 1])->andWhere(['>=', 'last_seen_at', time() - 300])->exists();
    }

    public function recordWorkerHeartbeat(): void
    {
        Yii::$app->db->createCommand()->upsert('{{%password_reset_worker}}', [
            'id' => 1,
            'last_seen_at' => time(),
        ], ['last_seen_at' => time()])->execute();
    }

    public function startBatch(int $actorId): int
    {
        $db = Yii::$app->db;
        $db->createCommand()->insert(self::BATCH, [
            'created_by' => $actorId,
            'created_at' => time(),
            'revoked_tokens' => 0,
        ])->execute();
        return (int)$db->getLastInsertID();
    }

    public function revokeCredentials(int $batchId, string $retiredPasswordHash): void
    {
        $users = User::find()->select(['id', 'status'])->orderBy('id')->asArray();
        foreach ($users->batch(100) as $accounts) {
            $deliveries = [];
            foreach ($accounts as $account) {
                User::updateAll([
                    'auth_key' => Yii::$app->security->generateRandomString(),
                    'password_hash' => $retiredPasswordHash,
                    'password_reset_token' => null,
                    'temporary_password_expires_at' => 0,
                    'password_reset_batch_id' => $batchId,
                ], ['id' => $account['id']]);
                if ((int)$account['status'] !== User::STATUS_DELETED) {
                    $deliveries[] = [$batchId, $account['id'], self::PENDING, time()];
                }
            }
            if ($deliveries) {
                Yii::$app->db->createCommand()->batchInsert(
                    self::DELIVERY,
                    ['batch_id', 'user_id', 'status', 'updated_at'],
                    $deliveries
                )->execute();
            }
        }
    }

    public function recordRevokedTokens(int $batchId, int $count): void
    {
        Yii::$app->db->createCommand()->update(self::BATCH, ['revoked_tokens' => $count], ['id' => $batchId])->execute();
    }

    public function getDeliveries(int $batchId, ?string $status = null, ?int $limit = null): array
    {
        return (new Query())->from(self::DELIVERY)->where(['batch_id' => $batchId])
            ->andFilterWhere(['status' => $status])->orderBy('user_id')->limit($limit)->all();
    }

    public function updateDelivery(int $batchId, int $userId, string $status, string $expectedStatus): bool
    {
        return Yii::$app->db->createCommand()->update(self::DELIVERY, ['status' => $status, 'updated_at' => time()], [
            'batch_id' => $batchId,
            'user_id' => $userId,
            'status' => $expectedStatus,
        ])->execute() === 1;
    }
}
