<?php

namespace frontend\helpers;

use frontend\models\work\dictionaries\ForeignEventParticipantsWork;
use frontend\models\work\educational\CertificateWork;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use Yii;

class CertificateHelper
{
    public static function getGenderVerbs(ForeignEventParticipantsWork $participant)
    {
        if ($participant->isFemale()){
            return ['прошла', 'выполнила', 'выступила', 'представила', 'приняла'];
        }
        else {
            return ['прошел', 'выполнил', 'выступил', 'представил', 'принял'];
        }
    }

    public static function getMainText(
        TrainingGroupParticipantWork $participant,
        array $genderVerbs,
        int $maxPoints = 100,
        bool $showSuccess = true
    ) {
        $typeText = '';
        if ($participant->trainingGroupWork->trainingProgramWork->isProjectCertificate()) {
            if ($participant->groupProjectThemesWork){
                $typeText = ', ' . $genderVerbs[1] . ' '. mb_strtolower($participant->groupProjectThemesWork->projectThemeWork->getProjectTypeString()) .' проект "'
                    . $participant->groupProjectThemesWork->projectThemeWork->name . '" и ' . $genderVerbs[2] . ' на научной конференции.';
            }
        }
        if ($participant->trainingGroupWork->trainingProgramWork->isControlWorkCertificate()) {
            $typeText = ', ' . $genderVerbs[1] . ' итоговую контрольную работу с результатом '
                . $participant->points .' из '.$maxPoints.' баллов.';
        }
        if ($participant->trainingGroupWork->trainingProgramWork->isOpenLessonCertificate()) {
            if ($participant->groupProjectThemesWork) {
                $typeText = ', ' . $genderVerbs[1] . ' ' . mb_strtolower($participant->groupProjectThemesWork->projectThemeWork->getProjectTypeString()) . ' проект "'
                    . $participant->groupProjectThemesWork->projectThemeWork->name . '" и ' . $genderVerbs[3] . ' его в публичном выступлении на открытом уроке.';
            }
        }

        $prefix = $showSuccess ? 'успешно ' : '';
        return $prefix . $genderVerbs[0] . ' обучение по дополнительной общеразвивающей программе
                            "'.$participant->trainingGroupWork->trainingProgramWork->name.'" в объеме '
                            .$participant->trainingGroupWork->trainingProgram->capacity .' ак. ч.'. $typeText;
    }

    public static function getIntermediateText(CertificateWork $certificate, array $genderVerbs)
    {
        $projectType = mb_strtolower(Yii::$app->projectType->get($certificate->project_type));

        return 'успешно '. $genderVerbs[0] . ' обучение по дополнительной общеразвивающей программе
                            "'. $certificate->program_name .'" в объеме '
                            . $certificate->passed_hours .' из '. $certificate->total_hours .' ак. ч., '
                            . $genderVerbs[1] .' '. $projectType .' проект "'
                            . $certificate->project_name .'" и '. $genderVerbs[2] .' на научной конференции.';
    }

    public static function getPointText(TrainingGroupParticipantWork $participant, int $maxPoints = 100) {
        return 'с результатом '. $participant->points .' из '. $maxPoints .' возможных баллов.';
    }

    public static function getTextSize(int $textLength)
    {
        if ($textLength >= 1070) {
            return 13;
        }

        if ($textLength >= 920) {
            return 15;
        }

        if ($textLength >= 650) {
            return 17;
        }

        return 19;
    }
}
