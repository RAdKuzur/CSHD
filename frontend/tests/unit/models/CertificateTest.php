<?php

namespace frontend\tests\unit\models;

use Codeception\Test\Unit;
use common\components\dictionaries\base\CertificateTypeDictionary;
use frontend\controllers\educational\CertificateController;
use frontend\forms\certificate\CertificateForm;
use frontend\helpers\CertificateHelper;
use frontend\models\work\CertificateTemplatesWork;
use frontend\models\work\educational\CertificateWork;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use frontend\models\work\educational\training_group\TrainingGroupWork;
use frontend\models\work\educational\training_program\TrainingProgramWork;
use frontend\services\educational\CertificateService;
use Yii;
use yii\db\Connection;

class CertificateTest extends Unit
{
    protected function _before()
    {
        $db = new Connection(['dsn' => 'sqlite::memory:']);
        Yii::$app->set('db', $db);
        $db->createCommand('CREATE TABLE certificate_templates (id INTEGER PRIMARY KEY, name TEXT, path TEXT)')->execute();
        $db->createCommand('CREATE TABLE certificate (id INTEGER PRIMARY KEY, program_name TEXT, status INTEGER,
            project_type INTEGER, passed_hours INTEGER, total_hours INTEGER, project_name TEXT, cert_date TEXT,
            certificate_number INTEGER, training_group_participant_id INTEGER, certificate_template_id INTEGER)')->execute();
        $db->createCommand('CREATE TABLE training_program (id INTEGER PRIMARY KEY, name TEXT, capacity INTEGER, certificate_type INTEGER)')->execute();
        $db->createCommand('CREATE TABLE training_group (id INTEGER PRIMARY KEY, number TEXT, start_date TEXT, finish_date TEXT, archive INTEGER)')->execute();
        $db->createCommand('CREATE TABLE training_group_participant (id INTEGER PRIMARY KEY, training_group_id INTEGER,
            participant_id INTEGER, points INTEGER, success INTEGER, status INTEGER)')->execute();
        $db->createCommand('CREATE TABLE foreign_event_participants (id INTEGER PRIMARY KEY, surname TEXT, firstname TEXT, patronymic TEXT)')->execute();
    }

    public function testParticipantGridChangesWithTemplate()
    {
        $db = Yii::$app->db;
        $db->createCommand()->batchInsert('certificate_templates', ['id', 'name'], [
            [1, 'Основной бюджет'], [2, CertificateWork::BUDGET_WITHOUT_SUCCESS],
        ])->execute();
        $db->createCommand()->insert('training_group', ['id' => 10, 'number' => 'Т-1'])->execute();
        $db->createCommand()->insert('foreign_event_participants', ['id' => 1, 'surname' => 'Иванов'])->execute();
        $db->createCommand()->insert('training_group_participant', [
            'training_group_id' => 10, 'participant_id' => 1, 'status' => 1, 'points' => 45, 'success' => 0,
        ])->execute();

        $controller = Yii::createObject(CertificateController::class, ['educational/certificate', Yii::$app]);
        Yii::$app->controller = $controller;
        Yii::$app->request->setUrl('/index.php?r=educational/certificate/create&id=10');
        $html = $controller->renderPartial('create', ['model' => new CertificateForm(), 'groupId' => 10]);
        $this->assertStringContainsString(CertificateWork::BUDGET_WITHOUT_SUCCESS, $html);
        $this->assertStringContainsString('certificateform-templateid', $html);

        Yii::$app->request->setQueryParams(['groupIds' => '[10]', 'templateId' => 1]);
        $this->assertStringNotContainsString('Иванов', $controller->actionGetParticipants()->data['gridHtml']);
        Yii::$app->request->setQueryParams(['groupIds' => '[10]', 'templateId' => 2]);
        $grid = $controller->actionGetParticipants()->data['gridHtml'];
        $this->assertStringContainsString('Иванов', $grid);
        $this->assertStringContainsString('>45<', $grid);
        $this->assertStringContainsString('Нет отметки', $grid);
    }

    public function testRecipientsAndSavedTemplate()
    {
        Yii::$app->db->createCommand()->batchInsert('certificate_templates', ['id', 'name'], [
            [1, 'Основной бюджет'],
            [2, CertificateWork::BUDGET_WITHOUT_SUCCESS],
        ])->execute();
        Yii::$app->db->createCommand()->batchInsert('training_group_participant',
            ['id', 'training_group_id', 'status', 'success'], [
                [1, 10, 1, 1],
                [2, 10, 1, 0],
                [3, 10, 3, null],
                [4, 10, 2, 0],
                [5, 10, 0, 0],
            ])->execute();

        $service = Yii::createObject(CertificateService::class);
        $available = function ($templateId) use ($service) {
            return $service->buildParticipantQuery($templateId)
                ->select('training_group_participant.id')->orderBy('training_group_participant.id')->column();
        };
        $this->assertEquals([1], $available(1));
        $this->assertEquals([1, 2, 3], $available(2));

        $form = new CertificateForm();
        $form->participants = [2];
        $form->templateId = 1;
        $this->assertSame([], $service->saveAllCertificates($form));
        $form->templateId = 2;
        $ids = $service->saveAllCertificates($form);
        $this->assertCount(1, $ids);
        $this->assertTrue(CertificateWork::findOne($ids[0])->isBudgetWithoutSuccess());
        $this->assertEquals([1, 3], $available(2));
        $this->assertSame([], $service->saveAllCertificates($form));

        $service->massUpdateCertificateTemplate($ids, 1);
        $this->assertFalse(CertificateWork::findOne($ids[0])->isBudgetWithoutSuccess());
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
