<?php

namespace backend\invokables;

use common\helpers\common\HeaderWizard;
use common\helpers\creators\ExcelCreator;
use Hidehalo\Nanoid\Client;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yii;

/**
 * Класс для создания и выгрузки XLSX-файла
 */
class XlsxLoader
{
    /**
     * Данные для создания XLSX-файла
     *
     * @var string[] $headers заголовки столбцов
     * @var string $data данные файла (json-строка с матрицей строк)
     */
    private array $headers;
    private string $data;

    public function __construct(
        array $headers,
        string $data
    )
    {
        $this->headers = $headers;
        $this->data = $data;
    }

    public function __invoke()
    {
        $data = json_decode($this->data, true);
        $writer = new Xlsx(
            ExcelCreator::createXlsxFile(
                $data,
                $this->headers
            )
        );

        HeaderWizard::setExcelLoadHeaders((Yii::createObject(Client::class))->generateId(10) . '.xlsx');
        $writer->save('php://output');
        exit;
    }
}
