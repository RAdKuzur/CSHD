<?php

namespace backend\controllers\report\form;

use backend\forms\report\DodForm;
use backend\forms\report\ECForm;
use backend\forms\report\SAForm;
use backend\forms\report\StatsReportForm;
use backend\forms\report\TeacherReportForm;
use backend\invokables\ReportDodLoader;
use backend\invokables\ReportECLoader;
use backend\invokables\ReportSALoader;
use backend\services\report\form\DodReportService;
use backend\services\report\form\EffectiveContractReportService;
use backend\services\report\form\StateAssignmentReportService;
use backend\services\report\form\StatsReportService;
use backend\services\report\form\TeacherReportFormService;
use backend\services\report\ReportFacade;
use common\components\dictionaries\base\EventLevelDictionary;
use common\helpers\DateFormatter;
use Yii;
use yii\web\Controller;

class FormReportController extends Controller
{
    private StateAssignmentReportService $stateAssignmentService;
    private DodReportService $dodReportService;
    private EffectiveContractReportService $effectiveContractReportService;
    private TeacherReportFormService $teacherReportFormService;
    private StatsReportService $statsReportService;

    public function __construct(
        $id,
        $module,
        StateAssignmentReportService $stateAssignmentService,
        DodReportService $dodReportService,
        EffectiveContractReportService $effectiveContractReportService,
        TeacherReportFormService $teacherReportFormService,
        StatsReportService $statsReportService,
        $config = []
    )
    {
        parent::__construct($id, $module, $config);
        $this->stateAssignmentService = $stateAssignmentService;
        $this->dodReportService = $dodReportService;
        $this->effectiveContractReportService = $effectiveContractReportService;
        $this->teacherReportFormService = $teacherReportFormService;
        $this->statsReportService = $statsReportService;
    }

    public function actionFormList()
    {
        return $this->render('form-list');
    }

    /**
     * Даты приходят из формы в формате d.m.Y — переводим в Y-m-d для запросов.
     * Если дата уже в Y-m-d (старая страница из кэша), останется без изменений.
     *
     * @param DodForm|SAForm|ECForm $model
     */
    private function normalizeFormDates($model): void
    {
        $model->startDate = DateFormatter::format($model->startDate, DateFormatter::dmY_dot, DateFormatter::Ymd_dash);
        $model->endDate = DateFormatter::format($model->endDate, DateFormatter::dmY_dot, DateFormatter::Ymd_dash);
    }

    public function actionDod()
    {
        $model = new DodForm();

        if ($model->load(Yii::$app->request->post())) {
            $this->normalizeFormDates($model);
            $loader = new ReportDodLoader(
                'report_DOD.xlsx',
                'DOD_report_' .
                        DateFormatter::format(date('Y-m-d'), DateFormatter::Ymd_dash, DateFormatter::Ymd_without_separator)
                        . '.xlsx',
                ReportFacade::generateDod($model, $this->dodReportService)
            );
            $loader();
        }

        return $this->render('dod', [
            'model' => $model
        ]);
    }

    public function actionStateAssignment()
    {
        $model = new SAForm();

        if ($model->load(Yii::$app->request->post())) {
            $this->normalizeFormDates($model);
            $loader = new ReportSALoader(
                'report_GZ.xlsx',
                'SA_report_' .
                        DateFormatter::format(date('Y-m-d'), DateFormatter::Ymd_dash, DateFormatter::Ymd_without_separator)
                        . '.xlsx',
                ReportFacade::generateSA($model, $this->stateAssignmentService)
            );
            $loader();
        }

        return $this->render('state-assignment', [
            'model' => $model
        ]);
    }
    public function actionEffectiveContract(){
        $model = new ECForm();
        if($model->load(Yii::$app->request->post()) && $model->validate()){
            $this->normalizeFormDates($model);

            $loader = new ReportECLoader(
                'report_EC.xlsx',
                'Эффективный_контракт_отчет_на_' . $model->endDate . '.xlsx', // можно вставить в имя файла
                ReportFacade::generateEC($model, $this->effectiveContractReportService),
                $model->endDate // передаём дату в класс
            );


            $loader();
        }
        return $this->render('effective-contract', [
            'model' => $model
        ]);
    }

    public function actionTeacher()
    {
        $model = new TeacherReportForm();
        if($model->load(Yii::$app->request->post())) {
            $data = $this->teacherReportFormService->prepareTeacherReportForm($model);
            $this->teacherReportFormService->createExcelVariantReport($model, $data);
        }
        return $this->render('teacher', [
            'model' => $model
        ]);
    }
    public function actionStats()
    {
        $model = new StatsReportForm();
        if($model->load(Yii::$app->request->post())) {
            $data = $this->statsReportService->statsReport($model->getYear());
            $this->statsReportService->createExcelVariantReport($model, $data);
        }
        return $this->render('stats', [
            'model' => $model
        ]);
    }
}