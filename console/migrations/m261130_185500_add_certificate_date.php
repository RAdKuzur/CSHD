<?php

use yii\db\Migration;

/**
 * Class m261130_185500_add_certificate_date
 */
class m261130_185500_add_certificate_date extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('certificate', 'cert_date', $this->date()->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('certificate', 'cert_date');
    }
}
