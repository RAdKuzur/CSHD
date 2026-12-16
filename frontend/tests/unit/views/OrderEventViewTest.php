<?php

namespace frontend\tests\unit\views;

use Codeception\Test\Unit;
use frontend\forms\OrderEventForm;
use frontend\models\forms\ActParticipantForm;
use frontend\models\work\team\ActParticipantWork;
use Yii;
use yii\web\Controller;

class OrderEventViewTest extends Unit
{
    private Controller $controller;

    protected function _before()
    {
        $this->controller = new Controller('order-event', Yii::$app);
        Yii::$app->controller = $this->controller;
        Yii::$app->request->setUrl('/index.php?r=order/order-event/update&id=1');
    }

    public function testOrderFormRendersNominationsWithoutAnimationLoops()
    {
        $html = $this->controller->view->renderFile(
            Yii::getAlias('@frontend/views/order/order-event/_form.php'),
            [
                'model' => new OrderEventForm(),
                'people' => [],
                'modelActs' => [new ActParticipantForm()],
                'nominations' => ['Исследовательский проект'],
                'teams' => [],
                'actTable' => null,
                'participants' => [],
                'company' => [],
                'scanFile' => '',
                'docFiles' => '',
                'id' => 1,
            ],
            $this->controller
        );

        $this->assertStringContainsString('ActParticipantForm[0][nomination]', $html);
        $this->assertStringContainsString('DOMContentLoaded', $html);
        $this->assertStringNotContainsString('requestAnimationFrame(', $html);
        $this->assertStringNotContainsString('prepareAndSubmit(', $html);
        $this->assertStringContainsString('personalParticipants', $html);
    }

    public function testActFormRendersAllFieldsAsEditable()
    {
        $modelAct = ActParticipantForm::fill(
            [10],
            1,
            null,
            [1],
            1,
            ActParticipantWork::TYPE_TEAM,
            null,
            'Исследовательский проект',
            1,
            'Команда'
        );
        $act = (object)['id' => 1];

        $html = $this->controller->view->renderFile(
            Yii::getAlias('@frontend/views/order/order-event/act-update.php'),
            [
                'act' => $act,
                'modelActs' => [$modelAct],
                'people' => [],
                'nominations' => ['Исследовательский проект'],
                'teams' => ['Команда'],
                'defaultTeam' => 'Команда',
                'tables' => '',
                'participants' => [],
                'orderId' => 1,
            ],
            $this->controller
        );

        foreach (['participant', 'firstTeacher', 'secondTeacher', 'branch', 'focus', 'form', 'nomination', 'team'] as $field) {
            $this->assertStringContainsString("ActParticipantForm[0][{$field}]", $html);
        }
        $this->assertStringContainsString('ActParticipantForm[0][type]', $html);
        $this->assertStringNotContainsString('requestAnimationFrame(', $html);
    }
}
