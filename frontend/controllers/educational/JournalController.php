<?php

namespace frontend\controllers\educational;

use common\components\access\pbac\data\PbacLessonData;
use common\components\access\pbac\PbacLessonAccess;
use common\helpers\ButtonsFormatter;
use common\helpers\html\HtmlBuilder;
use common\repositories\educational\TrainingGroupRepository;
use common\repositories\educational\VisitRepository;
use common\repositories\general\UserRepository;
use frontend\forms\journal\JournalForm;
use frontend\forms\journal\ThematicPlanForm;
use frontend\models\work\educational\journal\ParticipantLessons;
use frontend\models\work\educational\journal\VisitLesson;
use frontend\models\work\educational\training_group\TrainingGroupWork;
use frontend\services\educational\JournalService;
use Yii;
use yii\web\Controller;

class JournalController extends Controller
{
    private JournalService $service;
    private UserRepository $userRepository;
    private TrainingGroupRepository $groupRepository;

    public function __construct(
        $id,
        $module,
        JournalService $service,
        UserRepository $userRepository,
        TrainingGroupRepository $groupRepository,
        $config = [])
    {
        parent::__construct($id, $module, $config);
        $this->service = $service;
        $this->userRepository = $userRepository;
        $this->groupRepository = $groupRepository;
    }

    public function actionView($id)
    {
        $form = new JournalForm($id);
        $plan = new ThematicPlanForm($id);

        $links = array_merge(
            ButtonsFormatter::anyOneLink(
                'Редактировать журнал',
                Yii::$app->frontUrls::JOURNAL_UPDATE,
                ButtonsFormatter::BTN_PRIMARY,
                '',
                ButtonsFormatter::createParameterLink($id)
            ),
            ButtonsFormatter::anyOneLink(
                'Редактировать УТП',
                Yii::$app->frontUrls::JOURNAL_EDIT_PLAN,
                ButtonsFormatter::BTN_SUCCESS,
                '',
                ButtonsFormatter::createParameterLink($id)
            )
        );
        $buttonHtml = HtmlBuilder::createGroupButton($links);

        $otherLinks = array_merge(
            ButtonsFormatter::anyOneLink(
                'Создать УТП',
                Yii::$app->frontUrls::LESSON_THEMES_CREATE,
                ButtonsFormatter::BTN_SUCCESS,
                '',
                ButtonsFormatter::createParameterLink($id, 'groupId')
            ),
            ButtonsFormatter::anyOneLink(
                'Очистить УТП',
                Yii::$app->frontUrls::JOURNAL_DELETE_PLAN,
                ButtonsFormatter::BTN_WARNING,
                '',
                ButtonsFormatter::createParameterLink($id)
            ),
//            ButtonsFormatter::anyOneLink(
//                'Удалить журнал',
//                Yii::$app->frontUrls::JOURNAL_DELETE,
//                ButtonsFormatter::BTN_DANGER,
//                '',
//                ButtonsFormatter::createParameterLink($id),
//            ),
        );
        $otherButtonHtml = HtmlBuilder::createGroupButton($otherLinks);

        return $this->render('view', [
            'model' => $form,
            'plan' => $plan,
            'buttonsAct' => $buttonHtml,
            'otherButtonsAct' => $otherButtonHtml,
        ]);
    }

    public function actionUpdate($id)
    {
        $access = new PbacLessonAccess(
            new PbacLessonData(
                $this->userRepository->get(Yii::$app->rubac->authId()),
                $this->groupRepository->get($id)
            )
        );
        $allowedLessonsId = $access->getAllowedLessonIds();

        if (Yii::$app->request->isPost) {
            $saved = $this->groupRepository->withJournalLock($id, function () use ($id) {
                $form = new JournalForm($id);
                $participantIds = array_column($form->visits, 'training_group_participant_id');
                if (!$form->load(Yii::$app->request->post())) {
                    return false;
                }

                foreach ($form->participantLessons as $participantLesson) {
                    /** @var ParticipantLessons $participantLesson */
                    if (!in_array($participantLesson->trainingGroupParticipantId, $participantIds)) {
                        continue;
                    }

                    $this->service->setVisitStatusParticipant(
                        $participantLesson->trainingGroupParticipantId,
                        $participantLesson->lessonIds
                    );
                    $this->service->setParticipantFinishData(
                        $participantLesson->trainingGroupParticipantId,
                        $participantLesson->groupProjectThemeId,
                        $participantLesson->points,
                        $participantLesson->successFinishing
                    );
                }

                return true;
            });

            if ($saved) {
                return $this->redirect(['view', 'id' => $id]);
            }
        }

        $form = new JournalForm($id);

        $isFullEditAccess =
            Yii::$app->rubac->checkPermission(Yii::$app->rubac->authId(), 'edit_branch_groups') ||
            Yii::$app->rubac->checkPermission(Yii::$app->rubac->authId(), 'edit_all_groups');

        return $this->render('update', [
            'model' => $form,
            'permissionsLessons' => $allowedLessonsId,
            'isFullEditAccess' => $isFullEditAccess,
        ]);
    }

    public function actionEditPlan($id)
    {
        $form = new ThematicPlanForm($id);

        if ($form->load(Yii::$app->request->post())) {
            $this->service->saveThematicPlan($form->lessonThemes);
            return $this->redirect(['view', 'id' => $id]);
        }

        return $this->render('edit-plan', [
            'model' => $form
        ]);
    }

    public function actionDeletePlan($id)
    {
        $this->service->deleteThematicPlan($id);
        return $this->redirect(['view', 'id' => $id]);
    }
}