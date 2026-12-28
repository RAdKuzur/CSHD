<?php

namespace frontend\tests\unit\views;

use Codeception\Test\Unit;
use common\components\dictionaries\base\NomenclatureDictionary;
use frontend\components\GroupParticipantWidget;
use frontend\models\work\educational\training_group\TrainingGroupParticipantWork;
use Symfony\Component\DomCrawler\Crawler;
use Yii;
use yii\data\ArrayDataProvider;

class GroupParticipantGridTest extends Unit
{
    public function testDeductionShowsJournalIconsWithoutSelectingParticipants()
    {
        $html = $this->renderGrid(NomenclatureDictionary::COD_DEL);

        $this->assertStringContainsString('Успешное завершение', $html);
        $this->assertStringNotContainsString('Баллы', $html);
        $grid = new Crawler($html);
        $this->assertCount(1, $grid->filter('#row-1 .svg-primary svg'));
        $this->assertCount(1, $grid->filter('#row-2 .svg-critical svg'));
        $this->assertCount(1, $grid->filter('#row-3 .svg-critical svg'));
        $this->assertCount(0, $grid->filter('input[checked]'));
    }

    public function testDeductionKeepsExistingSelection()
    {
        $html = $this->renderGrid(NomenclatureDictionary::TECHNOPARK_DEL_BUDGET, [2]);

        $this->assertStringContainsString('Успешное завершение', $html);
        $checked = (new Crawler($html))->filter('input[checked]');
        $this->assertCount(1, $checked);
        $this->assertSame('2', $checked->attr('data-id'));
    }

    public function testOtherOrdersHideResults()
    {
        foreach ([NomenclatureDictionary::COD_ADD, NomenclatureDictionary::COD_TRANSFER] as $code) {
            $this->assertStringNotContainsString('Успешное завершение', $this->renderGrid($code));
        }
    }

    public function testCertificatesKeepTextResultsAndPoints()
    {
        $html = $this->renderGrid(null, [], true);

        $this->assertStringContainsString('Баллы', $html);
        $this->assertStringContainsString('>Да<', $html);
        $this->assertSame(2, substr_count($html, '>Нет отметки<'));
    }

    private function renderGrid(?string $code, array $selected = [], bool $showResults = false): string
    {
        $participants = [];
        foreach ([1, 0, null] as $index => $success) {
            $participant = new class extends TrainingGroupParticipantWork {
                public $id;
                public $training_group_id = 10;
                public $trainingGroupWork;
                public $success;
                public $points = 5;

                public function getFullFio()
                {
                    return 'Участник ' . $this->id;
                }
            };
            $participant->id = $index + 1;
            $participant->success = $success;
            $participant->trainingGroupWork = (object)['number' => 'А-101'];
            $participants[] = $participant;
        }

        Yii::$app->request->setUrl('/index.php?r=order/order-training/get-group-participants-by-branch');
        return Yii::$app->view->render(GroupParticipantWidget::GROUP_PARTICIPANT_VIEW, [
            'dataProvider' => new ArrayDataProvider(['allModels' => $participants, 'pagination' => false]),
            'model' => (object)['id' => null],
            'nomenclature' => $code,
            'transferGroups' => [],
            'groupParticipantOption' => $selected,
            'showResults' => $showResults,
        ]);
    }
}
