<?php

use yii\db\Migration;

/**
 * Class m261130_122128_add_intermediate_certificate_fields
 */
class m261130_122128_add_intermediate_certificate_fields extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('certificate', 'program_name', $this->string()->null());
        $this->addColumn('certificate', 'project_type', $this->integer()->null());
        $this->addColumn('certificate', 'project_name', $this->string()->null());
        $this->addColumn('certificate', 'passed_hours', $this->integer()->null());
        $this->addColumn('certificate', 'total_hours', $this->integer()->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('certificate', 'total_hours');
        $this->dropColumn('certificate', 'passed_hours');
        $this->dropColumn('certificate', 'project_name');
        $this->dropColumn('certificate', 'project_type');
        $this->dropColumn('certificate', 'program_name');
    }
}
