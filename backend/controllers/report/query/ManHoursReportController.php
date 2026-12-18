<?php

namespace backend\controllers\report\query;

use backend\forms\report\ManHoursReportForm;
use backend\helpers\DebugReportHelper;
use backend\services\report\mock\ReportManHoursMockService;
use backend\services\report\ReportFacade;
use backend\services\report\ReportManHoursService;
use common\components\traits\AccessControl;
use common\helpers\DateFormatter;
use Yii;
use yii\base\InvalidConfigException;
use yii\web\BadRequestHttpException;
use yii\web\Controller;

class ManHoursReportController extends Controller
{
    use AccessControl;

    private ReportManHoursService $service;

    public function __construct(
        $id,
        $module,
        ReportManHoursService $service,
        $config = []
    )
    {
        parent::__construct($id, $module, $config);
        $this->service = $service;
    }

    /**
     * @throws InvalidConfigException
     */
    public function actionManHours()
    {
        $form = Yii::createObject(ManHoursReportForm::class);
        if ($form->load(Yii::$app->request->post())) {
            // даты приходят из формы в формате d.m.Y — переводим в Y-m-d для запросов
            $form->startDate = DateFormatter::format($form->startDate, DateFormatter::dmY_dot, DateFormatter::Ymd_dash);
            $form->endDate = DateFormatter::format($form->endDate, DateFormatter::dmY_dot, DateFormatter::Ymd_dash);

            $result = ReportFacade::generateManHoursReport($form, $this->service);

            return $this->render('man-hours-result', [
                'model' => $form, // <-- Передаем форму в качестве $model
                'manHoursResult' => $result['manHours'] ?? [],
                'participantsResult' => $result['participants'] ?? []
            ]);
        }

        return $this->render('man-hours', [
            'model' => $form
        ]);
    }

    /**
     * Обратная совместимость: старые страницы результатов постят на download-debug-csv.
     * Формат файла можно переопределить параметром format (csv|xlsx).
     */
    public function actionDownloadDebugCsv(string $type)
    {
        return $this->actionDownloadDebugXlsx($type);
    }

    public function actionDownloadDebugXlsx(string $type)
    {
        if (Yii::$app->request->isPost) {
            $debugData = Yii::$app->request->post('debugData', '[]');
            switch ($type) {
                case ManHoursReportForm::MAN_HOURS_PROGRAM:
                    $headers = DebugReportHelper::getManHoursProgramReportHeaders();
                    break;
                case ManHoursReportForm::MAN_HOURS_REPORT:
                    $headers = DebugReportHelper::getManHoursReportHeaders();
                    break;
                default:
                    $rows = json_decode($debugData, true) ?: [];
                    $maxColumnsCount = !empty($rows) ? max(array_map('count', $rows)) : 0;
                    $expertsCount = (int)ceil(
                        max(0, $maxColumnsCount - DebugReportHelper::PARTICIPANT_BASE_COLUMNS_COUNT) /
                        DebugReportHelper::PARTICIPANT_EXPERT_COLUMNS_COUNT
                    );
                    $headers = DebugReportHelper::getParticipantsReportHeaders($expertsCount);
            }
            $format = (string)Yii::$app->request->post('format', DebugReportHelper::FORMAT_XLSX);
            $loader = DebugReportHelper::createDebugLoader($format, $headers, $debugData);
            $loader();
        }
        else {
            throw new BadRequestHttpException('Для данного эндпоинта допустимы только POST-запросы');
        }
    }

    public function beforeAction($action)
    {
        $result = $this->checkActionAccess($action);
        if ($result['url'] !== '') {
            $this->redirect($result['url']);
            return $result['status'];
        }

        return parent::beforeAction($action);
    }
}