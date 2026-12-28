<?php

namespace frontend\tests\unit\models;

use Codeception\Test\Unit;
use common\components\dictionaries\base\CertificateTypeDictionary;
use frontend\helpers\CertificateHelper;
use frontend\models\work\CertificateTemplatesWork;
use frontend\models\work\educational\CertificateWork;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use frontend\models\work\educational\training_group\TrainingGroupWork;
use frontend\models\work\educational\training_program\TrainingProgramWork;
use Yii;
use yii\db\Connection;

class CertificateTest extends Unit
{
    protected function _before()
    {
        $db = new Connection(['dsn' => 'sqlite::memory:']);
        Yii::$app->set('db', $db);
        $db->createCommand('CREATE TABLE certificate_templates (id INTEGER PRIMARY KEY, name TEXT, path TEXT)')->execute();
        $db->createCommand('CREATE TABLE certificate (id INTEGER PRIMARY KEY, program_name TEXT,
            certificate_number INTEGER, training_group_participant_id INTEGER, certificate_template_id INTEGER)')->execute();
        $db->createCommand('CREATE TABLE training_program (id INTEGER PRIMARY KEY, name TEXT, capacity INTEGER, certificate_type INTEGER)')->execute();
        $db->createCommand('CREATE TABLE training_group (id INTEGER PRIMARY KEY)')->execute();
        $db->createCommand('CREATE TABLE training_group_participant (id INTEGER PRIMARY KEY, training_group_id INTEGER,
            points INTEGER, success INTEGER, status INTEGER)')->execute();
    }

    public function testOnlyNewBudgetTemplateOmitsSuccess()
    {
        $template = new CertificateTemplatesWork(['name' => 'Основной бюджет']);
        $certificate = new CertificateWork();
        $certificate->populateRelation('certificateTemplatesWork', $template);
        $this->assertFalse($certificate->isBudgetWithoutSuccess());

        $template->name = 'Основной бюджет (без успешного завершения)';
        $this->assertTrue($certificate->isBudgetWithoutSuccess());

        $certificate->program_name = 'Промежуточная программа';
        $this->assertFalse($certificate->isBudgetWithoutSuccess());
    }

    public function testMainTextKeepsGenderProgramAndPoints()
    {
        $program = new TrainingProgramWork([
            'name' => 'Робототехника',
            'capacity' => 72,
            'certificate_type' => CertificateTypeDictionary::CONTROL_WORK,
        ]);
        $group = new TrainingGroupWork();
        $group->populateRelation('trainingProgramWork', $program);
        $group->populateRelation('trainingProgram', $program);
        $participant = new TrainingGroupParticipantWork(['points' => 45]);
        $participant->populateRelation('trainingGroupWork', $group);

        foreach ([['прошел', 'выполнил'], ['прошла', 'выполнила']] as $verbs) {
            $standard = CertificateHelper::getMainText($participant, $verbs);
            $neutral = CertificateHelper::getMainText($participant, $verbs, 100, false);
            $this->assertSame('успешно ' . $neutral, $standard);
            $this->assertStringStartsWith($verbs[0] . ' обучение', $neutral);
            $this->assertStringContainsString('"Робототехника" в объеме 72 ак. ч.', $neutral);
            $this->assertStringContainsString('45 из 100 баллов', $neutral);
        }
    }
}
