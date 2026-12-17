<?php

use yii\db\Migration;

class m261217_120000_add_password_reset_batches extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'temporary_password_expires_at', $this->integer()->null());
        $this->addColumn('{{%user}}', 'password_reset_batch_id', $this->integer()->null());

        $this->createTable('{{%password_reset_batch}}', [
            'id' => $this->primaryKey(),
            'created_by' => $this->integer()->notNull(),
            'created_at' => $this->integer()->notNull(),
            'revoked_tokens' => $this->integer()->notNull(),
        ]);
        $this->createTable('{{%password_reset_delivery}}', [
                'batch_id' => $this->integer()->notNull(),
                'user_id' => $this->integer()->notNull(),
                'status' => $this->string(16)->notNull(),
                'updated_at' => $this->integer()->notNull(),
                'PRIMARY KEY (batch_id, user_id)',
        ]);
        $this->createIndex('idx-password-reset-delivery-status', '{{%password_reset_delivery}}', ['status', 'batch_id']);
        $this->addForeignKey(
            'fk-password-reset-delivery-batch',
            '{{%password_reset_delivery}}',
            'batch_id',
            '{{%password_reset_batch}}',
            'id',
            'CASCADE'
        );
        $this->createTable('{{%password_reset_worker}}', [
            'id' => $this->primaryKey(),
            'last_seen_at' => $this->integer()->notNull(),
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%password_reset_worker}}');
        $this->dropTable('{{%password_reset_delivery}}');
        $this->dropTable('{{%password_reset_batch}}');
        $this->dropColumn('{{%user}}', 'password_reset_batch_id');
        $this->dropColumn('{{%user}}', 'temporary_password_expires_at');
    }
}
