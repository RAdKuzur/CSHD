<?php

namespace common\repositories\general;

use common\components\traits\CommonDatabaseFunctions;
use common\models\User;
use common\models\work\UserWork;
use common\repositories\providers\user\UserProvider;
use common\repositories\providers\user\UserProviderInterface;
use Yii;

class UserRepository
{
    use CommonDatabaseFunctions;

    private $provider;

    public function __construct(UserProviderInterface $provider = null)
    {
        if (!$provider) {
            $provider = Yii::createObject(UserProvider::class);
        }

        $this->provider = $provider;
    }

    public function get($id)
    {
        return $this->provider->get($id);
    }

    public function getAll()
    {
        return $this->provider->getAll();
    }

    public function findByUsername($username)
    {
        return $this->provider->getByUsername($username);
    }

    public function findByEmail($email)
    {
        return $this->provider->getByEmail($email);
    }

    public function changePassword($password, $userId)
    {
        $passwordHash = Yii::$app->security->generatePasswordHash($password);
        /** @var UserWork $user */
        $user = $this->get($userId);

        if ($user) {
            $user->setPassword($passwordHash);
            $this->save($user);
        }
    }

    public function replaceCredentials(
        User $user,
        string $password,
        ?int $expiresAt = null,
        ?int $batchId = null,
        bool $requireUnexpired = false
    ): bool {
        $condition = ['id' => $user->id, 'auth_key' => $user->auth_key];
        if ($batchId !== null) {
            $condition['password_reset_batch_id'] = $batchId;
            $condition = ['and', $condition, ['<>', 'status', User::STATUS_DELETED]];
        }
        if ($requireUnexpired) {
            $condition = ['and', $condition, ['>', 'temporary_password_expires_at', time()]];
        }

        return User::updateAll([
            'password_hash' => Yii::$app->security->generatePasswordHash($password),
            'auth_key' => Yii::$app->security->generateRandomString(),
            'password_reset_token' => null,
            'temporary_password_expires_at' => $expiresAt,
            'password_reset_batch_id' => $batchId,
        ], $condition) === 1;
    }

    public function lockAccount(int $id): ?User
    {
        return User::findBySql('SELECT * FROM {{%user}} WHERE [[id]] = :id FOR UPDATE', [':id' => $id])->one();
    }

    public function save(UserWork $user)
    {
        return $this->provider->save($user);
    }

    public function delete(UserWork $model)
    {
        return $model->delete();
    }
}
