<?php

namespace backend\services\report;

use backend\forms\report\ManHoursReportForm;
use backend\helpers\DebugReportHelper;
use backend\helpers\ReportHelper;
use common\helpers\DateFormatter;
use common\repositories\act_participant\ActParticipantRepository;
use common\repositories\educational\LessonThemeRepository;
use common\repositories\educational\TrainingGroupLessonRepository;
use common\repositories\educational\TrainingGroupParticipantRepository;
use common\repositories\educational\TrainingGroupRepository;
use common\repositories\educational\VisitRepository;
use common\repositories\event\ParticipantAchievementRepository;
use frontend\models\work\educational\journal\VisitWork;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use frontend\models\work\educational\training_group\TrainingGroupWork;
use frontend\models\work\event\ForeignEventWork;
use frontend\models\work\event\ParticipantAchievementWork;
use frontend\models\work\team\ActParticipantWork;
use Yii;
use yii\helpers\ArrayHelper;

class DebugReportService
{
    private TrainingGroupRepository $groupRepository;
    private TrainingGroupLessonRepository $lessonRepository;
    private LessonThemeRepository $lessonThemeRepository;
    private TrainingGroupParticipantRepository $participantRepository;
    private ActParticipantRepository $actParticipantRepository;
    private ParticipantAchievementRepository $participantAchievementRepository;
    private VisitRepository $visitRepository;

    public function __construct(
        TrainingGroupRepository $groupRepository,
        TrainingGroupLessonRepository $lessonRepository,
        LessonThemeRepository $lessonThemeRepository,
        TrainingGroupParticipantRepository $participantRepository,
        ActParticipantRepository $actParticipantRepository,
        ParticipantAchievementRepository $participantAchievementRepository,
        VisitRepository $visitRepository
    )
    {
        $this->groupRepository = $groupRepository;
        $this->lessonRepository = $lessonRepository;
        $this->lessonThemeRepository = $lessonThemeRepository;
        $this->participantRepository = $participantRepository;
        $this->actParticipantRepository = $actParticipantRepository;
        $this->participantAchievementRepository = $participantAchievementRepository;
        $this->visitRepository = $visitRepository;
    }

    /**
     * @param TrainingGroupParticipantWork[] $participants
     * @return string[][]
     */
    public function createParticipantDebugData(array $participants): array
    {
        return DebugReportHelper::createParticipantDebugData($participants);
    }


    /**
     * @param TrainingGroupWork[] $groups
     * @param string $startDate
     * @param string $endDate
     * @param int $calculateType
     * @param int[] $teacherIds
     * @return string[][]
     */
    public function createManHoursDebugData(
        array $groups,
        string $startDate,
        string $endDate,
        int $calculateType,
        array $teacherIds = []
    ): array {
        $data = [];
        if (empty($groups)) {
            return $data;
        }

        $groupIds = ArrayHelper::getColumn($groups, 'id');

        // Все участники отфильтрованных групп одним запросом
        $participants = $this->participantRepository->getParticipantsFromGroups($groupIds);
        $studentsCountByGroup = [];
        $groupIdByParticipantId = [];
        foreach ($participants as $participant) {
            $studentsCountByGroup[$participant->training_group_id] = ($studentsCountByGroup[$participant->training_group_id] ?? 0) + 1;
            $groupIdByParticipantId[$participant->id] = $participant->training_group_id;
        }

        // Все занятия отфильтрованных групп одним запросом
        $lessons = $this->lessonRepository->getByGroupIds($groupIds);
        $lessonsCountByGroup = [];
        $groupIdByLessonId = [];
        $lessonDateMap = [];
        foreach ($lessons as $lesson) {
            $lessonsCountByGroup[$lesson->training_group_id] = ($lessonsCountByGroup[$lesson->training_group_id] ?? 0) + 1;
            $groupIdByLessonId[$lesson->id] = $lesson->training_group_id;
            $lessonDateMap[$lesson->id] = $lesson->lesson_date;
        }

        // Уроки выбранных педагогов одним запросом (одинаковы для всех групп)
        $teacherLessonIdMap = [];
        if (!empty($teacherIds)) {
            $teacherLessonIdMap = array_fill_keys(
                ArrayHelper::getColumn(
                    $this->lessonThemeRepository->getByTeacherIds($teacherIds),
                    'training_group_lesson_id'
                ),
                true
            );
        }

        if ($calculateType === ManHoursReportForm::MAN_HOURS_PROGRAM) {
            foreach ($groups as $group) {
                // 1. Объем программы (capacity, ак. ч.)
                $capacity = 0;
                if (!empty($group->trainingProgramWork)) {
                    $capacity = (float)($group->trainingProgramWork->capacity ?? 0);
                } elseif (!empty($group->training_program_id)) {
                    $capacity = (float)(\frontend\models\work\educational\training_program\TrainingProgramWork::find()
                        ->select('capacity')
                        ->where(['id' => $group->training_program_id])
                        ->scalar() ?? 0);
                }

                // 2. Кол-во занятий в расписании (непосредственно число уроков группы)
                $lessonsScheduleCount = $lessonsCountByGroup[$group->id] ?? 0;

                // 3. Прогноз ч/ч: Ученики * Объем программы
                $studentsCount = $studentsCountByGroup[$group->id] ?? 0;
                $manHoursCount = $studentsCount * $capacity;

                // Строго под getManHoursProgramReportHeaders()
                $data[] = [
                    (string)$group->number,        // 'Группа'
                    DateFormatter::format($group->start_date, DateFormatter::Ymd_dash, DateFormatter::dmY_dot),
                    DateFormatter::format($group->finish_date, DateFormatter::Ymd_dash, DateFormatter::dmY_dot),
                    $group->getProgramName(),     // 'Образовательная программа'
                    $this->getGroupFocusName($group), // 'Направленность'
                    (string)$capacity,            // 'Объем программы (ак. ч.)'
                    (string)$lessonsScheduleCount,// 'Кол-во занятий в расписании'
                    (string)$studentsCount,       // 'Кол-во учеников'
                    (string)$manHoursCount,       // 'Кол-во ч/ч (прогноз)'
                ];
            }

            return $data;
        }

        // Кол-во тем занятий по каждой группе одним запросом
        $allLessonIds = array_keys($groupIdByLessonId);
        $themes = !empty($allLessonIds) ? $this->lessonThemeRepository->getByLessonIds($allLessonIds) : [];
        $allThemesCountByGroup = [];
        foreach ($themes as $theme) {
            $groupId = $groupIdByLessonId[$theme->training_group_lesson_id] ?? null;
            if ($groupId !== null) {
                $allThemesCountByGroup[$groupId] = ($allThemesCountByGroup[$groupId] ?? 0) + 1;
            }
        }

        // Кол-во занятий группы, проводимых выбранным педагогом
        $teacherThemesCountByGroup = [];
        if (!empty($teacherLessonIdMap)) {
            foreach ($groupIdByLessonId as $lessonId => $groupId) {
                if (isset($teacherLessonIdMap[$lessonId])) {
                    $teacherThemesCountByGroup[$groupId] = ($teacherThemesCountByGroup[$groupId] ?? 0) + 1;
                }
            }
        }

        // Все посещения участников отфильтрованных групп одним запросом
        $decodedVisitsByGroup = [];
        $visits = !empty($groupIdByParticipantId) ?
            $this->visitRepository->getByTrainingGroupParticipants(array_keys($groupIdByParticipantId)) :
            [];
        foreach ($visits as $visit) {
            /** @var VisitWork $visit */
            $groupId = $groupIdByParticipantId[$visit->training_group_participant_id] ?? null;
            if ($groupId !== null) {
                $decodedVisitsByGroup[$groupId][] = json_decode($visit->lessons, true) ?: [];
            }
        }

        foreach ($groups as $group) {
            $visitsCount = ReportHelper::countVisitLessons(
                $decodedVisitsByGroup[$group->id] ?? [],
                $lessonDateMap,
                $startDate,
                $endDate,
                $calculateType,
                $teacherLessonIdMap
            );

            // Строго под getManHoursReportHeaders()
            $data[] = [
                (string)$group->number,
                DateFormatter::format($group->start_date, DateFormatter::Ymd_dash, DateFormatter::dmY_dot),
                DateFormatter::format($group->finish_date, DateFormatter::Ymd_dash, DateFormatter::dmY_dot),
                $group->getProgramName(),
                $this->getGroupFocusName($group),
                (string)(!empty($teacherIds) ? ($teacherThemesCountByGroup[$group->id] ?? 0) : ($allThemesCountByGroup[$group->id] ?? 0)),
                (string)($allThemesCountByGroup[$group->id] ?? 0),
                (string)($studentsCountByGroup[$group->id] ?? 0),
                (string)$visitsCount,
            ];
        }

        return $data;
    }


    /**
     * Название направленности из образовательной программы группы
     *
     * @param TrainingGroupWork $group
     * @return string
     */
    private function getGroupFocusName(TrainingGroupWork $group): string
    {
        $program = $group->trainingProgramWork;
        if (empty($program)) {
            return '';
        }

        return (string)Yii::$app->focus->get($program->focus);
    }

    /**
     * @param ForeignEventWork[] $events
     * @return string[][]
     */
    public function createEventDebugData(array $events)
    {
        $data = [];
        foreach ($events as $event) {
            $soloParts = $this->actParticipantRepository->getByForeignEventIds([$event->id], [ActParticipantWork::TYPE_SOLO]);
            $teamParts = $this->actParticipantRepository->getByForeignEventIds([$event->id], [ActParticipantWork::TYPE_TEAM]);

            $soloPrizes = $this->participantAchievementRepository->getByForeignEvent($event->id, [ParticipantAchievementWork::TYPE_PRIZE], [ActParticipantWork::TYPE_SOLO]);
            $teamPrizes = $this->participantAchievementRepository->getByForeignEvent($event->id, [ParticipantAchievementWork::TYPE_PRIZE], [ActParticipantWork::TYPE_TEAM]);

            $soloWinners = $this->participantAchievementRepository->getByForeignEvent($event->id, [ParticipantAchievementWork::TYPE_WINNER], [ActParticipantWork::TYPE_SOLO]);
            $teamWinners = $this->participantAchievementRepository->getByForeignEvent($event->id, [ParticipantAchievementWork::TYPE_WINNER], [ActParticipantWork::TYPE_TEAM]);

            $data[] = [
                $event->name,
                $event->organizerWork->name,
                Yii::$app->eventLevel->get($event->level),
                DateFormatter::format($event->begin_date, DateFormatter::Ymd_dash, DateFormatter::dmY_dot),
                DateFormatter::format($event->end_date, DateFormatter::Ymd_dash, DateFormatter::dmY_dot),
                (string)count($soloParts),
                (string)count($teamParts),
                (string)count($soloPrizes),
                (string)count($teamPrizes),
                (string)count($soloWinners),
                (string)count($teamWinners),
            ];
        }

        return $data;
    }
}