<?php

namespace frontend\forms\certificate;

use common\components\dictionaries\base\ProjectTypeDictionary;
use common\Model;
use common\repositories\educational\TrainingGroupRepository;
use common\repositories\educational\TrainingProgramRepository;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use frontend\models\work\educational\training_group\TrainingGroupWork;
use Yii;
use yii\db\ActiveQuery;

class IntermediateCertificateForm extends Model
{
    public int $groupId;
    /**
     * @var TrainingGroupWork $group
     */
    public TrainingGroupWork $group;
    /**
     * @var array $programs [id => name]
     */
    public array $programs;

    public int $templateId = 0;
    public int $passedHours = 0;
    public int $totalHours = 0;
    public int $projectType = 0;
    public string $programName = '';
    public string $projectName = '';
    public string $certDate = '';
    public ?array $participants = null;

    public ActiveQuery $groupQuery;
    public ActiveQuery $participantQuery;

    public function __construct(
        int $groupId,
        ?ActiveQuery $groupQuery = null,
        ?ActiveQuery $participantQuery = null,
        $config = [])
    {
        parent::__construct($config);
        $this->groupId = $groupId;
        $this->group = (Yii::createObject(TrainingGroupRepository::class))->get($groupId);
        $this->programs = $this->buildProgramsList();

        // Программа группы выбрана по умолчанию
        $program = $this->group->trainingProgramWork;
        $this->programName = $program ? $program->name : '';

        // Полный объём программы подставляется в «Из (ак. ч.)»
        $this->totalHours = (int)($this->group->trainingProgram->capacity ?? 0);

        // По умолчанию сертификаты выписываются на текущую дату
        $this->certDate = date('Y-m-d');

        if (!$groupQuery) {
            $this->groupQuery = TrainingGroupWork::find()->where(['id' => $groupId]);
        }
        else {
            $this->groupQuery = $groupQuery;
        }

        if (!$participantQuery) {
            $this->participantQuery = TrainingGroupParticipantWork::find()->where('0=1');
        }
        else {
            $this->participantQuery = $participantQuery;
        }
    }

    public function rules()
    {
        return [
            [['templateId', 'passedHours', 'totalHours', 'projectType'], 'integer'],
            [['programName', 'projectName'], 'string', 'max' => 255],
            [['passedHours', 'totalHours', 'projectType', 'programName', 'projectName', 'templateId', 'certDate'], 'required'],
            [['certDate'], 'date', 'format' => 'php:Y-m-d'],
            [['participants'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'passedHours' => 'Пройдено ак. ч.',
            'totalHours' => 'Из ак. ч.',
            'projectType' => 'Тип проекта',
            'programName' => 'Название программы',
            'projectName' => 'Название проекта',
            'certDate' => 'Дата выдачи сертификатов',
            'templateId' => 'Наименование шаблона',
        ];
    }

    public function load($data, $formName = null)
    {
        if (isset($data['group-participant-selection'])) {
            $this->participants = $data['group-participant-selection'];
        }
        return parent::load($data, $formName);
    }

    public function getProjectTypes()
    {
        return (new ProjectTypeDictionary())->getList();
    }

    private function buildProgramsList()
    {
        $programs = (Yii::createObject(TrainingProgramRepository::class))->getAllActual();
        $result = [];
        foreach ($programs as $program) {
            $result[$program->name] = $program->name;
        }

        return $result;
    }
}
