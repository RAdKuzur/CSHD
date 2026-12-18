<?php

namespace backend\helpers;

use backend\invokables\CsvLoader;
use backend\invokables\XlsxLoader;
use frontend\models\work\dictionaries\PersonInterface;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use Yii;

class DebugReportHelper
{
    const FORMAT_CSV = 'csv';
    const FORMAT_XLSX = 'xlsx';
    const PARTICIPANT_BASE_COLUMNS_COUNT = 19;
    const PARTICIPANT_EXPERT_COLUMNS_COUNT = 4;

    /**
     * Создает загрузчик подробного отчета в выбранном формате.
     * При неизвестном формате используется xlsx.
     *
     * @param string $format csv|xlsx
     * @param string[] $headers заголовки столбцов
     * @param string $data json-строка с матрицей строк
     * @return CsvLoader|XlsxLoader
     */
    public static function createDebugLoader(string $format, array $headers, string $data)
    {
        return $format === self::FORMAT_CSV
            ? new CsvLoader($headers, $data)
            : new XlsxLoader($headers, $data);
    }

    /**
     * Форматирует справочную информацию об участнике в CSV-строку
     *
     * @param TrainingGroupParticipantWork $participant
     * @return array
     */
    // В классе DebugReportHelper

    public static function createParticipantsDataCsv(TrainingGroupParticipantWork $participant)
    {
        // Для обратной совместимости оставляем старый метод, но используем оптимизированный внутри
        $services = self::getServices();
        return self::processParticipantData($participant, $services);
    }

    /**
     * Создание отладочных данных участников с батчевой оптимизацией
     */
    public static function createParticipantDebugData(array $participants): array
    {
        $data = [];
        $batchSize = 100;
        $batches = array_chunk($participants, $batchSize);

        $services = self::getServices();

        foreach ($batches as $batch) {
            // Предзагружаем все связи для всего батча
            $preloadedParticipants = self::preloadBatchData($batch);

            foreach ($preloadedParticipants as $participant) {
                $data[] = self::processParticipantData($participant, $services);
            }

            unset($batch, $preloadedParticipants);
            gc_collect_cycles();
        }

        return $data;
    }

    /**
     * Предзагрузка данных для всего батча участников
     */
    private static function preloadBatchData(array $participants): array
    {
        $participantIds = array_map(fn($p) => $p->id, $participants);

        return TrainingGroupParticipantWork::find()
            ->where(['id' => $participantIds])
            ->with([
                'trainingGroupWork.trainingProgramWork',
                'trainingGroupWork.teachersWork.teacherWork' => function($query) {
                    $query->orderBy(['id' => SORT_ASC])->limit(1);
                },
                'trainingGroupWork.expertsWork.expertWork.peopleWork.peoplePositionCompanyBranchWork.companyWork',
                'trainingGroupWork.expertsWork.expertWork.peopleWork.peoplePositionCompanyBranchWork.positionWork',
                'groupProjectThemesWork.projectThemeWork',
                'participantWork'
            ])
            ->indexBy('id')
            ->all();
    }

    /**
     * Обработка данных одного участника (оптимизированная версия)
     */
    /**
     * Обработка данных одного участника (оптимизированная версия)
     */
    private static function processParticipantData(TrainingGroupParticipantWork $participant, array $services): array
    {
        $trainingGroup = $participant->trainingGroupWork;
        $trainingProgram = $trainingGroup->trainingProgramWork;
        $groupProjectTheme = $participant->groupProjectThemesWork;

        // Быстрое получение связанных данных
        $branch = $services['branches']->get($trainingGroup->branch);
        $focus = $services['focus']->get($trainingProgram->focus);
        $thematicDirection = $services['thematicDirection']->get($trainingProgram->thematic_direction);
        $allowRemote = $services['allowRemote']->get($trainingProgram->allow_remote);
        $projectType = $services['projectType']->get($groupProjectTheme->projectThemeWork->project_type);

        // Учитель - безопасные проверки с учетом возможных null
        $teacher = '';
        if (isset($trainingGroup->teachersWork[0]) &&
            $trainingGroup->teachersWork[0]->teacherWork !== null) {
            $teacher = $trainingGroup->teachersWork[0]->teacherWork->getFIO(PersonInterface::FIO_SURNAME_INITIALS);
        }

        $expertsData = [];
        foreach ($trainingGroup->expertsWork as $expertWork) {
            if ($expertWork->expertWork === null) {
                continue;
            }

            $expertCompany = '';
            $expertPosition = '';
            if (isset($expertWork->expertWork->peopleWork->peoplePositionCompanyBranchWork[0])) {
                $positionData = $expertWork->expertWork->peopleWork->peoplePositionCompanyBranchWork[0];
                $expertCompany = $positionData->companyWork->name ?? '';
                $expertPosition = $positionData->positionWork->name ?? '';
            }

            $expertsData[] = $expertWork->expertWork->getFIO(PersonInterface::FIO_FULL);
            $expertsData[] = $expertWork->getExpertTypeString();
            $expertsData[] = $expertCompany;
            $expertsData[] = $expertPosition;
        }

        return array_merge([
            $participant->participantWork->getFIO(PersonInterface::FIO_FULL),
            $trainingGroup->number,
            $trainingGroup->start_date,
            $trainingGroup->finish_date,
            $branch,
            $participant->participantWork->getSexString(),
            $participant->participantWork->birthdate,
            $services['benefits']->get($participant->participantWork->benefits),
            $focus,
            $teacher,
            $trainingGroup->getBudgetString(),
            $thematicDirection,
            $trainingProgram->name,
            $trainingProgram->capacity,
            $allowRemote,
            $participant->success,
            $groupProjectTheme->projectThemeWork->name,
            $trainingGroup->protection_date,
            $projectType,
        ], $expertsData ?: ['', '', '', '']);
    }
    /**
     * Получение сервисов для оптимизации
     */
    private static function getServices(): array
    {
        return [
            'branches' => Yii::$app->branches,
            'focus' => Yii::$app->focus,
            'thematicDirection' => Yii::$app->thematicDirection,
            'allowRemote' => Yii::$app->allowRemote,
            'projectType' => Yii::$app->projectType,
            'benefits' => Yii::$app->benefits,
        ];
    }

    public static function getParticipantsReportHeaders(int $expertsCount = 1): array
    {
        $headers = [
            'ФИО обучающегося',
            'Группа',
            'Дата начала занятий',
            'Дата окончания занятий',
            'Отдел',
            'Пол',
            'Дата рождения',
            'Льготы',
            'Направленность',
            'Педагог',
            'Основа',
            'Тематическое направление',
            'Образовательная программа',
            'Объем, ак. час. программы',
            'Форма реализации',
            'Успешное завершение',
            'Тема проекта',
            'Дата защиты',
            'Тип проекта',
        ];

        for ($expertNumber = 1; $expertNumber <= max(1, $expertsCount); $expertNumber++) {
            $suffix = $expertNumber === 1 ? '' : ' ' . $expertNumber;
            $headers[] = 'ФИО эксперта' . $suffix;
            $headers[] = 'Тип эксперта' . $suffix;
            $headers[] = 'Место работы эксперта' . $suffix;
            $headers[] = 'Должность эксперта' . $suffix;
        }

        return $headers;
    }

    public static function getManHoursReportHeaders()
    {
        return [
            'Группа',
            'Дата начала',
            'Дата окончания',
            'Образовательная программа',
            'Направленность',
            'Кол-во занятий выбранного педагога',
            'Кол-во занятий всех педагогов',
            'Кол-во учеников',
            'Кол-во ч/ч'
        ];
    }

    public static function getManHoursProgramReportHeaders()
    {
        return [
            'Группа',
            'Дата начала',
            'Дата окончания',
            'Образовательная программа',
            'Направленность',
            'Объем программы (ак. ч.)',
            'Кол-во занятий в расписании',
            'Кол-во учеников',
            'Кол-во ч/ч (прогноз)',
        ];
    }

    public static function getEventReportHeaders()
    {
        return [
            'Мероприятия',
            'Организатор',
            'Уровень',
            'Дата начала',
            'Дата окончания',
            'Кол-во инд. участников',
            'Кол-во команд',
            'Призеры инд.',
            'Призеры-команды',
            'Победители инд.',
            'Победители-команды',
        ];
    }

}