<?php

namespace backend\tests\unit\report\query;

use backend\forms\report\ManHoursReportForm;
use backend\helpers\DebugReportHelper;
use backend\services\report\DebugReportService;
use backend\services\report\mock\ReportManHoursMockService;
use backend\services\report\ReportFacade;
use backend\services\report\ReportManHoursService;
use backend\tests\UnitTester;
use common\components\dictionaries\base\AllowRemoteDictionary;
use common\components\dictionaries\base\BranchDictionary;
use common\components\dictionaries\base\FocusDictionary;
use common\repositories\act_participant\ActParticipantRepository;
use common\repositories\educational\LessonThemeRepository;
use common\repositories\educational\TrainingGroupLessonRepository;
use common\repositories\educational\TrainingGroupParticipantRepository;
use common\repositories\educational\TrainingGroupRepository;
use common\repositories\educational\VisitRepository;
use common\repositories\event\ParticipantAchievementRepository;
use frontend\models\work\educational\training_group\TrainingGroupWork;
use Yii;

class ManHoursReportTest extends \Codeception\Test\Unit
{
    protected ReportManHoursMockService $manHoursMockService;

    // Набор ожидаемых значений для теста testManHoursReport
    // (актуализированы под текущие фикстуры ManHoursReportData; старые значения
    // относились к прежнему набору данных, тест был сломан до их проверки)
    private array $expValManHoursReport = [36, 24, 12, 18, 12, 6, 19];

    /**
     * @var UnitTester
     */
    protected $tester;
    
    protected function _before()
    {
        $this->manHoursMockService = Yii::createObject(
            ReportManHoursMockService::class
        );
    }

    protected function _after()
    {
    }


    /**
     * @dataProvider getManHoursReportData
     */
    public function testManHoursReport(ManHoursReportData $data)
    {
        $this->manHoursMockService->setMockData(
            $data->groups,
            $data->participants,
            $data->themes,
            $data->lessons,
            $data->visits
        );

        $tasks = [
            $this->manHoursMockService->calculateManHours(
                '2010-01-01',
                '2010-12-31',
                [BranchDictionary::TECHNOPARK, BranchDictionary::QUANTORIUM],
                [FocusDictionary::TECHNICAL, FocusDictionary::SCIENCE],
                [AllowRemoteDictionary::ONLY_PERSONAL, AllowRemoteDictionary::PERSONAL_WITH_REMOTE],
                [0, 1],
                ManHoursReportForm::MAN_HOURS_ALL
            ),

            $this->manHoursMockService->calculateManHours(
                '2010-01-01',
                '2010-03-31',
                [BranchDictionary::TECHNOPARK, BranchDictionary::QUANTORIUM],
                [FocusDictionary::TECHNICAL, FocusDictionary::SCIENCE],
                [AllowRemoteDictionary::ONLY_PERSONAL, AllowRemoteDictionary::PERSONAL_WITH_REMOTE],
                [0, 1],
                ManHoursReportForm::MAN_HOURS_ALL
            ),

            $this->manHoursMockService->calculateManHours(
                '2010-03-31',
                '2010-12-31',
                [BranchDictionary::TECHNOPARK, BranchDictionary::QUANTORIUM],
                [FocusDictionary::TECHNICAL, FocusDictionary::SCIENCE],
                [AllowRemoteDictionary::ONLY_PERSONAL, AllowRemoteDictionary::PERSONAL_WITH_REMOTE],
                [0, 1],
                ManHoursReportForm::MAN_HOURS_ALL
            ),

            $this->manHoursMockService->calculateManHours(
                '2010-01-01',
                '2010-12-31',
                [BranchDictionary::QUANTORIUM],
                [FocusDictionary::TECHNICAL, FocusDictionary::SCIENCE],
                [AllowRemoteDictionary::ONLY_PERSONAL, AllowRemoteDictionary::PERSONAL_WITH_REMOTE],
                [0, 1],
                ManHoursReportForm::MAN_HOURS_ALL
            ),

            $this->manHoursMockService->calculateManHours(
                '2010-01-01',
                '2010-12-31',
                [BranchDictionary::QUANTORIUM],
                [FocusDictionary::TECHNICAL],
                [AllowRemoteDictionary::ONLY_PERSONAL, AllowRemoteDictionary::PERSONAL_WITH_REMOTE],
                [0, 1],
                ManHoursReportForm::MAN_HOURS_ALL
            ),

            $this->manHoursMockService->calculateManHours(
                '2010-01-01',
                '2010-12-31',
                [BranchDictionary::QUANTORIUM],
                [FocusDictionary::TECHNICAL],
                [AllowRemoteDictionary::ONLY_PERSONAL],
                [0, 1],
                ManHoursReportForm::MAN_HOURS_ALL
            ),

            $this->manHoursMockService->calculateManHours(
                '2010-01-01',
                '2010-12-31',
                [BranchDictionary::TECHNOPARK, BranchDictionary::QUANTORIUM],
                [FocusDictionary::TECHNICAL, FocusDictionary::SCIENCE],
                [AllowRemoteDictionary::ONLY_PERSONAL, AllowRemoteDictionary::PERSONAL_WITH_REMOTE],
                [0, 1],
                ManHoursReportForm::MAN_HOURS_FAIR
            )
        ];

        foreach ($tasks as $index => $task) {
            $this->assertEquals(
                $this->expValManHoursReport[$index],
                $task['result'],
                "В задаче $index обнаружено несоответствие ожидаемого и полученного значений"
            );
        }
    }

    public function testCombinedReportDoesNotPassManHoursTypeToParticipants()
    {
        $form = (new \ReflectionClass(ManHoursReportForm::class))->newInstanceWithoutConstructor();
        $form->startDate = '2025-01-01';
        $form->endDate = '2025-12-31';
        $form->branch = [1];
        $form->focus = [1];
        $form->allowRemote = [1];
        $form->budget = [1];
        $form->type = ['1', '2', '3', '4', '5'];
        $form->unic = ManHoursReportForm::PARTICIPANTS_ALL;
        $form->method = ManHoursReportForm::MAN_HOURS_ALL;
        $form->teacher = '';
        $form->mode = ReportFacade::MODE_PURE;

        $service = $this->createMock(ReportManHoursService::class);
        $service->expects($this->once())
            ->method('calculateManHours')
            ->willReturn(['result' => 36, 'debugData' => []]);
        $service->expects($this->once())
            ->method('calculateParticipantsByPeriod')
            ->with(
                '2025-01-01',
                '2025-12-31',
                [1],
                [1],
                [1],
                [1],
                ['2', '3', '4', '5'],
                ManHoursReportForm::PARTICIPANTS_ALL,
                [],
                ReportFacade::MODE_PURE
            )
            ->willReturn([
                'result' => [2 => 0, 3 => 0, 4 => 0, 5 => 0],
                'debugData' => []
            ]);

        $result = ReportFacade::generateManHoursReport($form, $service);

        $this->assertSame(['1', '2', '3', '4', '5'], $form->type);
        $this->assertArrayNotHasKey(ManHoursReportForm::MAN_HOURS_REPORT, $result['participants']['result']);
    }

    /**
     * @dataProvider getManHoursDebugTypes
     */
    public function testManHoursDebugDataContainsGroupDates(int $calculateType, string $headersMethod)
    {
        $participantRepository = $this->createMock(TrainingGroupParticipantRepository::class);
        $participantRepository->method('getParticipantsFromGroups')->willReturn([]);
        $lessonRepository = $this->createMock(TrainingGroupLessonRepository::class);
        $lessonRepository->method('getByGroupIds')->willReturn([]);

        $service = new DebugReportService(
            $this->createMock(TrainingGroupRepository::class),
            $lessonRepository,
            $this->createMock(LessonThemeRepository::class),
            $participantRepository,
            $this->createMock(ActParticipantRepository::class),
            $this->createMock(ParticipantAchievementRepository::class),
            $this->createMock(VisitRepository::class)
        );

        $group = $this->getMockBuilder(TrainingGroupWork::class)
            ->onlyMethods(['attributes', 'getProgramName'])
            ->getMock();
        $group->method('attributes')->willReturn([
            'id', 'number', 'training_program_id', 'start_date', 'finish_date'
        ]);
        $group->method('getProgramName')->willReturn('Программа');
        $attributes = new \ReflectionProperty(\yii\db\BaseActiveRecord::class, '_attributes');
        $attributes->setAccessible(true);
        $attributes->setValue($group, [
            'id' => 1,
            'number' => 'Г-1',
            'training_program_id' => null,
            'start_date' => '2025-01-01',
            'finish_date' => '2025-12-31',
        ]);
        $group->populateRelation('trainingProgramWork', null);

        $data = $service->createManHoursDebugData(
            [$group],
            '2025-01-01',
            '2025-12-31',
            $calculateType
        );
        $headers = DebugReportHelper::$headersMethod();

        $this->assertSame('Дата начала', $headers[1]);
        $this->assertSame('Дата окончания', $headers[2]);
        $this->assertSame('01.01.2025', $data[0][1]);
        $this->assertSame('31.12.2025', $data[0][2]);
        $this->assertSame('Г-1', $data[0][0]);
        $this->assertSame('Программа', $data[0][3]);
        $this->assertCount(count($headers), $data[0]);
    }

    public function getManHoursDebugTypes()
    {
        return [
            [ManHoursReportForm::MAN_HOURS_ALL, 'getManHoursReportHeaders'],
            [ManHoursReportForm::MAN_HOURS_PROGRAM, 'getManHoursProgramReportHeaders'],
        ];
    }

    public function getManHoursReportData()
    {
        $data = new ManHoursReportData();

        return [
            [
                $data
            ],
        ];
    }

}