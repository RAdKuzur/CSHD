<?php

namespace frontend\services\educational;

use common\helpers\files\FilesHelper;
use common\repositories\educational\CertificateRepository;
use common\repositories\educational\CertificateTemplatesRepository;
use common\repositories\educational\TrainingGroupParticipantRepository;
use common\repositories\educational\TrainingGroupRepository;
use frontend\components\wizards\CertificateWizard;
use frontend\forms\certificate\CertificateForm;
use frontend\forms\certificate\IntermediateCertificateForm;
use frontend\models\work\educational\CertificateWork;
use Yii;
use yii\db\ActiveQuery;
use yii\helpers\FileHelper;

class CertificateService
{
    private CertificateRepository $repository;
    private TrainingGroupRepository $groupRepository;
    private TrainingGroupParticipantRepository $participantRepository;

    public function __construct(
        CertificateRepository $repository,
        TrainingGroupRepository $groupRepository,
        TrainingGroupParticipantRepository $participantRepository
    )
    {
        $this->repository = $repository;
        $this->groupRepository = $groupRepository;
        $this->participantRepository = $participantRepository;
    }

    /**
     * Функция сохранения сертификатов в БД
     *
     * @param CertificateForm $form
     * @return int[]
     */
    public function saveAllCertificates(CertificateForm $form)
    {
        $participants = $form->participants ?? [];
        $eligible = $this->buildParticipantQuery($form->templateId)
            ->andWhere(['training_group_participant.id' => $participants]);
        if (!$participants || (int)$eligible->count() !== count($participants)) {
            $form->addError('participants', 'Проверьте список получателей и выберите доступных обучающихся.');
            return [];
        }

        $currentNumber = $this->generateNumber();
        $ids = [];
        foreach ($participants as $participantId) {
            $ids[] = $this->repository->save(
                CertificateWork::fill(
                    $currentNumber,
                    $form->templateId,
                    $participantId,
                    CertificateWork::STATUS_CREATE
                )
            );
            $currentNumber++;
        }

        return $ids;
    }

    public function getAllCertificatesByGroupId(int $groupId) {
        return $this->repository->getCertificatesByGroupIdWithoEagerLoading($groupId);
    }

    public function generateNumber()
    {
        return $this->repository->maxCertificateNumber() + 1;
    }
    private function getCurrentCertificateNumber()
    {
        return $this->repository->getCount() + 1;
    }

    public function uploadCertificates(array $certificateIds)
    {
        FilesHelper::createDirectory(Yii::$app->basePath.'/download/'.Yii::$app->user->identity->getId().'/');
        foreach ($certificateIds as $id) {
            /** @var CertificateWork $certificate */
            $certificate = $this->repository->get($id);
            $participant = $certificate->trainingGroupParticipantWork;
            CertificateWizard::downloadCertificate($certificate, $participant, CertificateWizard::DESTINATION_SERVER);
        }
    }

    public function uploadCertificatesByCertificates(array $certificates) {
        FilesHelper::createDirectory(Yii::$app->basePath.'/download/'.Yii::$app->user->identity->getId().'/');
        foreach ($certificates as $certificate) {
            /** @var CertificateWork $certificate */
            $participant = $certificate->trainingGroupParticipantWork;
            CertificateWizard::downloadCertificate($certificate, $participant, CertificateWizard::DESTINATION_SERVER);
        }
    }

    public function updateCertificateTemplate(CertificateWork $certificate, int $templateId)
    {
        $certificate->certificate_template_id = $templateId;

        if (!$certificate->save()) {
            throw new \yii\db\Exception('Ошибка при обновлении шаблона сертификата');
        }

        return true;
    }

    public function massUpdateCertificateTemplate(array $certificateIds, int $templateId)
    {
        $count = 0;

        foreach ($certificateIds as $id) {
            $certificate = CertificateWork::findOne($id);
            if ($certificate) {
                $certificate->certificate_template_id = $templateId;
                if ($certificate->save()) {
                    $count++;
                }
            }
        }

        return $count;
    }

    public function downloadCertificates()
    {
        CertificateWizard::archiveDownload();
    }

    /**
     * Сохранение промежуточных сертификатов в БД
     *
     * @param \frontend\forms\certificate\IntermediateCertificateForm $form
     * @return int[]
     */
    public function saveIntermediateCertificates(IntermediateCertificateForm $form)
    {
        $currentNumber = $this->generateNumber();
        $ids = [];
        if (is_array($form->participants)) {
            foreach ($form->participants as $participantId) {
                $ids[] = $this->repository->save(
                    CertificateWork::fill(
                        $currentNumber,
                        $form->templateId,
                        $participantId,
                        CertificateWork::STATUS_CREATE,
                        [
                            'programName' => $form->programName,
                            'projectType' => $form->projectType,
                            'projectName' => $form->projectName,
                            'passedHours' => $form->passedHours,
                            'totalHours' => $form->totalHours,
                            'certDate' => $form->certDate,
                        ]
                    )
                );
                $currentNumber++;
            }
        }

        return $ids;
    }

    /**
     * Шаблон для промежуточных сертификатов: ищется по имени с «промежуточн»,
     * если не найден — используется первый (стандартный)
     *
     * @return \frontend\models\work\CertificateTemplatesWork|null
     */
    public function getIntermediateTemplate()
    {
        $templatesRepository = Yii::createObject(CertificateTemplatesRepository::class);
        $template = $templatesRepository->getByNameLike(CertificateWork::INTERMEDIATE);
        if (!$template) {
            $templates = $templatesRepository->getAll();
            $template = $templates[0] ?? null;
        }

        return $template;
    }

    public function buildGroupQuery(?int $groupId)
    {
        return $groupId ? $this->groupRepository->getQueryById($groupId) : null;
    }

    public function buildParticipantQuery(int $templateId): ActiveQuery
    {
        $template = Yii::createObject(CertificateTemplatesRepository::class)->get($templateId);
        if (!$template) {
            throw new \yii\web\BadRequestHttpException('Шаблон сертификата не найден.');
        }

        return $this->participantRepository->getParticipantsWithoutCertificates(
            $template->name !== CertificateWork::BUDGET_WITHOUT_SUCCESS
        );
    }
}
