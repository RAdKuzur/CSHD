<?php

namespace backend\helpers;

use backend\forms\report\ManHoursReportForm;
use common\models\scaffold\TrainingGroupLesson;
use frontend\models\work\educational\journal\VisitLesson;
use frontend\models\work\educational\journal\VisitWork;
use yii\helpers\ArrayHelper;

class ReportHelper
{
    /**
     * Вспомогательная функция проверки учета занятия в отчете по человеко-часам
     *
     * @param VisitLesson $visitLesson
     * @param string $startDate
     * @param string $endDate
     * @param int $calculateType
     * @param int[] $teacherLessonIds
     * @return int
     */
    public static function checkVisitLesson(VisitLesson $visitLesson, string $startDate, string $endDate, int $calculateType, array $teacherLessonIds = []): int
    {
        $conditionTeacher = true;
        if (count($teacherLessonIds) > 0) {
            $conditionTeacher = in_array($visitLesson->lessonId, $teacherLessonIds);
        }

        if (
            $visitLesson->lesson &&
            ($visitLesson->lesson->lesson_date >= $startDate && $visitLesson->lesson->lesson_date <= $endDate) &&
            (($visitLesson->status == VisitWork::ATTENDANCE || $visitLesson->status == VisitWork::DISTANCE) ||
                ($calculateType == ManHoursReportForm::MAN_HOURS_ALL && $visitLesson->status == VisitWork::NO_ATTENDANCE)) &&
            $conditionTeacher
        ) {
            return 1;
        }

        return 0;
    }

//    public static function calculateAttendanceOptimized(string $lessonsJson, int $calculateType)
//    {
//        $count = self::calculateVisitsByType($lessonsJson, VisitWork::ATTENDANCE)
//            + self::calculateVisitsByType($lessonsJson, VisitWork::DISTANCE);
//        if ($calculateType == ManHoursReportForm::MAN_HOURS_ALL) {
//            $count += self::calculateVisitsByType($lessonsJson, VisitWork::NO_ATTENDANCE);
//        }
//
//        return $count;
//    }

    public static function calculateAttendanceOptimized(
        string $lessonsJson,
        int $calculateType,
        string $startDate,
        string $endDate
    ): int {
        $count = 0;
        $lessons = json_decode($lessonsJson, true);

        // Шаг 1: собрать все lesson_id
        $lessonIds = [];
        foreach ($lessons as $lesson) {
            $lessonIds[] = $lesson['lesson_id'];
        }
        $lessonIds = array_unique($lessonIds);

        if (empty($lessonIds)) {
            return 0;
        }

        // Шаг 2: одним запросом получить все уроки с датами
        $lessonsData = TrainingGroupLesson::find()
            ->select(['id', 'lesson_date'])
            ->where(['id' => $lessonIds])
            ->asArray()
            ->all();

        // Шаг 3: построить карту id => дата
        $lessonDateMap = [];
        foreach ($lessonsData as $ld) {
            $lessonDateMap[$ld['id']] = $ld['lesson_date'];
        }

        // Шаг 4: посчитать по нужным условиям, используя массив с датами
        foreach ($lessons as $lesson) {
            $lessonId = $lesson['lesson_id'];
            if (!isset($lessonDateMap[$lessonId])) {
                // урока нет в базе, пропускаем
                continue;
            }

            $lessonDate = $lessonDateMap[$lessonId];
            if ($lessonDate >= $startDate && $lessonDate <= $endDate) {
                if (in_array($lesson['status'], [VisitWork::ATTENDANCE, VisitWork::DISTANCE]) && $calculateType == ManHoursReportForm::MAN_HOURS_FAIR) {
                    $count++;
                } elseif (
                    $calculateType == ManHoursReportForm::MAN_HOURS_ALL && !in_array($lesson['status'], [VisitWork::NONE])
                ) {
                    $count++;
                }
            }
        }

        return $count;
    }
    /**
     * Чистый подсчет человеко-часов по декодированным записям посещений.
     * Не обращается к БД: даты уроков и уроки выбранных педагогов передаются картами.
     * Семантика полностью совпадает с checkVisitLesson().
     *
     * @param array[] $visitLessons список декодированных json-записей вида [['lesson_id' => int, 'status' => int], ...]
     * @param array $lessonDateMap карта [lesson_id => lesson_date (Y-m-d)]
     * @param string $startDate
     * @param string $endDate
     * @param int $calculateType
     * @param array $teacherLessonIdMap карта [lesson_id => true] уроков выбранных педагогов (пустая — без фильтра)
     * @return int
     */
    public static function countVisitLessons(
        array $visitLessons,
        array $lessonDateMap,
        string $startDate,
        string $endDate,
        int $calculateType,
        array $teacherLessonIdMap = []
    ): int {
        $count = 0;
        $hasTeacherFilter = count($teacherLessonIdMap) > 0;

        foreach ($visitLessons as $entries) {
            foreach ($entries as $entry) {
                $lessonId = $entry['lesson_id'];

                if (!isset($lessonDateMap[$lessonId])) {
                    continue;
                }
                if ($hasTeacherFilter && !isset($teacherLessonIdMap[$lessonId])) {
                    continue;
                }

                $lessonDate = $lessonDateMap[$lessonId];
                if ($lessonDate < $startDate || $lessonDate > $endDate) {
                    continue;
                }

                $status = $entry['status'];
                if ($status == VisitWork::ATTENDANCE || $status == VisitWork::DISTANCE) {
                    $count++;
                } elseif ($calculateType == ManHoursReportForm::MAN_HOURS_ALL && $status == VisitWork::NO_ATTENDANCE) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Собирает карту [lesson_id => lesson_date] одним запросом по списку id
     *
     * @param int[] $lessonIds
     * @return array
     */
    public static function getLessonDateMap(array $lessonIds): array
    {
        if (empty($lessonIds)) {
            return [];
        }

        return ArrayHelper::map(
            TrainingGroupLesson::find()
                ->select(['id', 'lesson_date'])
                ->where(['id' => $lessonIds])
                ->asArray()
                ->all(),
            'id',
            'lesson_date'
        );
    }

    private static function calculateVisitsByType(string $lessonsJson, int $type)
    {
        $pattern = '/"status":' . $type . '/';
        preg_match_all($pattern, $lessonsJson, $matches);
        return count($matches[0]);
    }
}