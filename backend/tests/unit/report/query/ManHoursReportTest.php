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
use common\helpers\creators\ExcelCreator;
use common\repositories\act_participant\ActParticipantRepository;
use common\repositories\educational\LessonThemeRepository;
use common\repositories\educational\TrainingGroupLessonRepository;
use common\repositories\educational\TrainingGroupParticipantRepository;
use common\repositories\educational\TrainingGroupRepository;
use common\repositories\educational\VisitRepository;
use common\repositories\event\ParticipantAchievementRepository;
use frontend\models\work\dictionaries\CompanyWork;
use frontend\models\work\dictionaries\ForeignEventParticipantsWork;
use frontend\models\work\dictionaries\PositionWork;
use frontend\models\work\educational\training_group\GroupProjectThemesWork;
use frontend\models\work\educational\training_group\TrainingGroupExpertWork;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use frontend\models\work\educational\training_group\TrainingGroupWork;
use frontend\models\work\educational\training_program\TrainingProgramWork;
use frontend\models\work\general\PeoplePositionCompanyBranchWork;
use frontend\models\work\general\PeopleStampWork;
use frontend\models\work\general\PeopleWork;
use frontend\models\work\ProjectThemeWork;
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

    public function testParticipantsReportHeadersContainColumnsForEachExpert()
    {
        $headers = DebugReportHelper::getParticipantsReportHeaders(3);

        $this->assertCount(31, $headers);
        $this->assertSame('ФИО эксперта', $headers[19]);
        $this->assertSame('Должность эксперта', $headers[22]);
        $this->assertSame('ФИО эксперта 2', $headers[23]);
        $this->assertSame('Должность эксперта 2', $headers[26]);
        $this->assertSame('ФИО эксперта 3', $headers[27]);
        $this->assertSame('Должность эксперта 3', $headers[30]);
    }

    public function testParticipantDebugDataContainsAllExperts()
    {
        $program = $this->createModel(TrainingProgramWork::class, [
            'focus' => 1,
            'thematic_direction' => 1,
            'allow_remote' => 1,
            'name' => 'Программа',
            'capacity' => 72,
        ]);
        $projectTheme = $this->createModel(ProjectThemeWork::class, [
            'name' => 'Проект',
            'project_type' => 1,
        ]);
        $groupProjectTheme = $this->createModel(GroupProjectThemesWork::class);
        $groupProjectTheme->populateRelation('projectThemeWork', $projectTheme);

        $firstPeople = $this->createModel(PeopleWork::class, [
            'firstname' => 'Иван',
            'surname' => 'Иванов',
            'patronymic' => 'Иванович',
        ]);
        $company = $this->createModel(CompanyWork::class, ['name' => 'Компания 1']);
        $position = $this->createModel(PositionWork::class, ['name' => 'Должность 1']);
        $positionData = $this->createModel(PeoplePositionCompanyBranchWork::class);
        $positionData->populateRelation('companyWork', $company);
        $positionData->populateRelation('positionWork', $position);
        $firstPeople->populateRelation('peoplePositionCompanyBranchWork', [$positionData]);
        $firstExpertStamp = $this->createModel(PeopleStampWork::class, ['surname' => 'Иванов']);
        $firstExpertStamp->populateRelation('peopleWork', $firstPeople);
        $firstExpert = $this->createModel(TrainingGroupExpertWork::class, [
            'expert_type' => TrainingGroupExpertWork::TYPE_EXTERNAL,
        ]);
        $firstExpert->populateRelation('expertWork', $firstExpertStamp);

        $secondPeople = $this->createModel(PeopleWork::class, [
            'firstname' => 'Петр',
            'surname' => 'Петров',
            'patronymic' => 'Петрович',
        ]);
        $secondPeople->populateRelation('peoplePositionCompanyBranchWork', []);
        $secondExpertStamp = $this->createModel(PeopleStampWork::class, ['surname' => 'Петров']);
        $secondExpertStamp->populateRelation('peopleWork', $secondPeople);
        $secondExpert = $this->createModel(TrainingGroupExpertWork::class, [
            'expert_type' => TrainingGroupExpertWork::TYPE_INTERNAL,
        ]);
        $secondExpert->populateRelation('expertWork', $secondExpertStamp);

        $group = $this->createModel(TrainingGroupWork::class, [
            'number' => 'Г-1',
            'branch' => 1,
            'start_date' => '2025-01-01',
            'finish_date' => '2025-12-31',
            'protection_date' => '2025-12-20',
        ], ['getBudgetString' => 'Бюджет']);
        $group->populateRelation('trainingProgramWork', $program);
        $group->populateRelation('teachersWork', []);
        $group->populateRelation('expertsWork', [$firstExpert, $secondExpert]);

        $participantPerson = $this->createModel(ForeignEventParticipantsWork::class, [
            'firstname' => 'Алексей',
            'surname' => 'Алексеев',
            'patronymic' => 'Алексеевич',
            'birthdate' => '2010-01-01',
            'sex' => 0,
            'benefits' => 0,
        ]);
        $participant = $this->createModel(TrainingGroupParticipantWork::class, ['success' => 1]);
        $participant->populateRelation('participantWork', $participantPerson);
        $participant->populateRelation('trainingGroupWork', $group);
        $participant->populateRelation('groupProjectThemesWork', $groupProjectTheme);

        $previousApp = Yii::$app;
        $dictionary = new class() {
            public function get($value)
            {
                return (string)$value;
            }
        };
        Yii::$app = (object)array_fill_keys(
            ['branches', 'focus', 'thematicDirection', 'allowRemote', 'projectType', 'benefits'],
            $dictionary
        );
        try {
            $data = DebugReportHelper::createParticipantsDataCsv($participant);
        } finally {
            Yii::$app = $previousApp;
        }

        $this->assertSame([
            'Иванов Иван Иванович',
            'Внешний',
            'Компания 1',
            'Должность 1',
            'Петров Петр Петрович',
            'Внутренний',
            '',
            '',
        ], array_slice($data, DebugReportHelper::PARTICIPANT_BASE_COLUMNS_COUNT));

        $headers = DebugReportHelper::getParticipantsReportHeaders(2);
        $this->assertCount(count($headers), $data);
        $spreadsheet = ExcelCreator::createXlsxFile([$data], $headers);
        $sheet = $spreadsheet->getActiveSheet();
        $this->assertSame('ФИО эксперта 2', $sheet->getCell('X1')->getValue());
        $this->assertSame('Петров Петр Петрович', $sheet->getCell('X2')->getValue());
        $this->assertSame('Должность эксперта 2', $sheet->getCell('AA1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    private function createModel(string $class, array $attributes = [], array $methods = [])
    {
        $model = $this->getMockBuilder($class)
            ->onlyMethods(array_merge(['attributes'], array_keys($methods)))
            ->getMock();
        $model->method('attributes')->willReturn(array_keys($attributes));
        foreach ($methods as $method => $result) {
            $model->method($method)->willReturn($result);
        }
        $this->setModelAttributes($model, $attributes);

        return $model;
    }

    private function setModelAttributes($model, array $attributes)
    {
        $property = new \ReflectionProperty(\yii\db\BaseActiveRecord::class, '_attributes');
        $property->setAccessible(true);
        $property->setValue($model, $attributes);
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