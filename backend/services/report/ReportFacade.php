<?php

namespace backend\services\report;

use backend\forms\report\DodForm;
use backend\forms\report\ECForm;
use backend\forms\report\ForeignEventReportForm;
use backend\forms\report\ManHoursReportForm;
use backend\forms\report\SAForm;
use backend\services\report\form\DodReportService;
use backend\services\report\form\EffectiveContractReportService;
use backend\services\report\form\StateAssignmentReportService;
use backend\services\report\interfaces\ForeignEventServiceInterface;
use backend\services\report\interfaces\ManHoursServiceInterface;
use common\components\logger\base\LogInterface;
use common\components\logger\LogFactory;
use DateTime;
use Yii;
use yii\base\InvalidConfigException;

class ReportFacade
{
    // Режим формирования отчета
    const MODE_PURE = 1; // формирование только отчетных данных. работает быстро
    const MODE_DEBUG = 2; // формирование отчетных данных вместе с подробным исходными данными. работает сильно медленнее MODE_PURE

    /**
     * @param ManHoursReportForm $form
     * @return array
     * @throws InvalidConfigException
     */
    public static function generateManHoursReport(ManHoursReportForm $form, ManHoursServiceInterface $service)
    {
        $manHoursResult = [];
        if ($form->isManHours()) {
            if ((int)$form->method === ManHoursReportForm::MAN_HOURS_PROGRAM) {
                $manHoursResult['manHours'] = $service->calculateManHoursProgram(
                    $form->startDate,
                    $form->endDate,
                    $form->branch,
                    $form->focus,
                    $form->allowRemote,
                    $form->budget,
                    $form->teacher !== '' ? [$form->teacher] : [],
                    $form->mode
                );
            } else {
                $manHoursResult['manHours'] = $service->calculateManHours(
                    $form->startDate,
                    $form->endDate,
                    $form->branch,
                    $form->focus,
                    $form->allowRemote,
                    $form->budget,
                    $form->method,
                    $form->teacher !== '' ? [$form->teacher] : [],
                    $form->mode
                );
            }
        }

        if ($form->isParticipants()) {
            $participantTypes = array_values(array_filter($form->type, function($value) {
                return (int)$value !== ManHoursReportForm::MAN_HOURS_REPORT;
            }));
            $manHoursResult['participants'] =
                $service->calculateParticipantsByPeriod(
                    $form->startDate,
                    $form->endDate,
                    $form->branch,
                    $form->focus,
                    $form->allowRemote,
                    $form->budget,
                    $participantTypes,
                    $form->unic,
                    $form->teacher !== '' ? [$form->teacher] : [],
                    $form->mode
                );
        }

        return $manHoursResult;
    }

    public static function generateParticipantsReport(ForeignEventReportForm $form, ForeignEventServiceInterface $service)
    {
        return self::measureTime('мероприятия', function () use ($form, $service) {
            return $service->calculateEventParticipants(
                $form->startDate,
                $form->endDate,
                $form->branches,
                $form->focuses,
                $form->allowRemotes,
                $form->levels,
                $form->mode
            );
        });
    }

    /**
     * Основная функция генерации отчета типа ДОД
     *
     * @param DodForm $form
     * @param DodReportService $service
     * @return array
     */
    public static function generateDod(DodForm $form, DodReportService $service) : array
    {
        $result = [];
        $result['section3'] = self::measureTime('ДОД (раздел 3)', function () use ($service, $form) {
            return $service->fillSection3($form->startDate, $form->endDate);
        });
        $result['section4'] = self::measureTime('ДОД (раздел 4)', function () use ($service, $form) {
            return $service->fillSection4($form->startDate, $form->endDate);
        });
        $result['section5'] = self::measureTime('ДОД (раздел 5)', function () use ($service, $form) {
            return $service->fillSection5($form->startDate, $form->endDate);
        });
        $result['section10'] = self::measureTime('ДОД (раздел 10)', function () use ($service) {
            return $service->fillSection10();
        });
        $result['section11'] = self::measureTime('ДОД (раздел 11)', function () use ($service) {
            return $service->fillSection11();
        });

        return $result;
    }

    /**
     * Основная функция генерации отчета типа Гос. Задание
     *
     * @param SAForm $form
     * @param StateAssignmentReportService $service
     * @return array
     */
    public static function generateSA(SAForm $form, StateAssignmentReportService $service) : array
    {
        $result = [];
        $result['section31'] = self::measureTime('ГЗ (раздел 3.1)', function () use ($service, $form) {
            return $service->fillSection31($form->startDate, $form->endDate);
        });
        $result['section32'] = self::measureTime('ГЗ (раздел 3.2)', function () use ($service, $form) {
            return $service->fillSection32($form->startDate, $form->endDate, $form->type);
        });

        return $result;
    }
    public static function generateEC(ECForm $form, EffectiveContractReportService $service)
    {
        $result = [];
        $result['sectionDod'] = self::measureTime('ЭК (раздел ДОД)', function () use ($service, $form) {
            return $service->fillDodSection($form->startDate, $form->endDate, $form->budget);
        });
        $result['sectionParticipant'] = self::measureTime('ЭК (раздел участников)', function () use ($service, $form) {
            return $service->fillParticipantSection($form->startDate, $form->endDate, $form->budget);
        });

        return $result;
    }

    /**
     * Замер времени выполнения с записью в лог (таблица log)
     *
     * @param string $label
     * @param callable $fn
     * @return mixed
     */
    private static function measureTime(string $label, callable $fn)
    {
        $startTime = new DateTime();
        $result = $fn();
        $interval = $startTime->diff(new DateTime());
        LogFactory::createBaseLog(LogInterface::LVL_INFO, "Время подсчета {$label}: {$interval->format('%s.%f')}");
        return $result;
    }
}