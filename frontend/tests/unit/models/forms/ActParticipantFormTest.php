<?php

namespace frontend\tests\unit\models\forms;

use Codeception\Test\Unit;
use frontend\models\forms\ActParticipantForm;

class ActParticipantFormTest extends Unit
{
    /**
     * @dataProvider nominationProvider
     */
    public function testNormalizeNomination($value, $expected)
    {
        $this->assertSame($expected, ActParticipantForm::normalizeNomination($value));
    }

    public function nominationProvider()
    {
        return [
            'пустое значение' => ['', null],
            'legacy NULL' => ['NULL', null],
            'legacy NULL с пробелами' => [' null ', null],
            'номинация' => ['  Лучший проект  ', 'Лучший проект'],
            'null в базе' => [null, null],
        ];
    }
}
