<?php

namespace backend\controllers\report\query;

use backend\forms\report\ForeignEventReportForm;
use backend\helpers\DebugReportHelper;
use backend\services\report\ReportFacade;
use backend\services\report\ReportForeignEventService;
use common\components\traits\AccessControl;
use common\helpers\DateFormatter;
use Yii;
use yii\base\InvalidConfigException;
use yii\web\BadRequestHttpException;
use yii\web\Controller;

class ForeignEventReportController extends Controller
{
    use AccessControl;

    private ReportForeignEventService $service;

    public function __construct(
        $id,
        $module,
        ReportForeignEventService $service,
        $config = []
    )
    {
        parent::__construct($id, $module, $config);
        $this->service = $service;
    }

    /**
     * @throws InvalidConfigException
     */
    public function actionForeignEvent()
    {
        $form = Yii::createObject(ForeignEventReportForm::class);
        if ($form->load(Yii::$app->request->post())) {
            // даты приходят из формы в формате d.m.Y — переводим в Y-m-d для запросов
            $form->startDate = DateFormatter::format($form->startDate, DateFormatter::dmY_dot, DateFormatter::Ymd_dash);
            $form->endDate = DateFormatter::format($form->endDate, DateFormatter::dmY_dot, DateFormatter::Ymd_dash);

            $result = ReportFacade::generateParticipantsReport($form, $this->service);

            return $this->render('foreign-event-result', [
                'eventResult' => $result ?? []
            ]);
        }

        return $this->render('foreign-event', [
            'model' => $form
        ]);
    }

    /**
     * Обратная совместимость: старые страницы результатов постят на download-debug-csv.
     * Формат файла можно переопределить параметром format (csv|xlsx).
     */
    public function actionDownloadDebugCsv()
    {
        return $this->actionDownloadDebugXlsx();
    }

    public function actionDownloadDebugXlsx()
    {
        if (Yii::$app->request->isPost) {
            $headers = DebugReportHelper::getEventReportHeaders();
            $format = (string)Yii::$app->request->post('format', DebugReportHelper::FORMAT_XLSX);
            $loader = DebugReportHelper::createDebugLoader($format, $headers, Yii::$app->request->post()['debugData']);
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