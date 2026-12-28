<?php

use yii\db\Migration;
use yii\db\Query;

class m261228_120000_add_budget_certificate_without_success extends Migration
{
    private const NAME = 'Основной бюджет (без успешного завершения)';

    public function safeUp()
    {
        $templates = (new Query())->from('certificate_templates');
        // На новой установке справочник загружается отдельно после миграций.
        if (!$templates->exists($this->db) || $templates->where(['name' => self::NAME])->exists($this->db)) {
            return;
        }

        $path = $templates->select('path')->where(['name' => 'Основной бюджет'])->scalar($this->db);
        if (!$path) {
            echo "Не найден фон шаблона «Основной бюджет» в certificate_templates.\n";
            return false;
        }

        $this->insert('certificate_templates', ['name' => self::NAME, 'path' => $path]);
    }

    public function safeDown()
    {
        $ids = (new Query())->select('id')->from('certificate_templates')->where(['name' => self::NAME]);
        if ((new Query())->from('certificate')->where(['certificate_template_id' => $ids])->exists($this->db)) {
            echo "Шаблон используется в выданных сертификатах.\n";
            return false;
        }

        $this->delete('certificate_templates', ['name' => self::NAME]);
    }
}
