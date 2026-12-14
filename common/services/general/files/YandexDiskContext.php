<?php

namespace common\services\general\files;

use RuntimeException;
use Yii;
use yii\httpclient\Client;
use yii\httpclient\Response;

class YandexDiskContext
{
    public const BASE_FOLDER = 'DSSD';
    private const API_URL = 'https://cloud-api.yandex.net/v1/disk/';

    static public function CheckSameFile($filepath)
    {
        $response = self::apiRequest('GET', 'resources', $filepath);

        if ((int)$response->statusCode === 404) {
            return false;
        }

        self::ensureSuccess($response);
        return true;
    }

    static public function GetFileFromDisk($filepath)
    {
        return self::info($filepath);
    }

    static public function UploadFileOnDisk($disk_filepath, $local_filepath, $overwrite = false)
    {
        $response = self::apiRequest('GET', 'resources/upload', $disk_filepath, [
            'overwrite' => $overwrite ? 'true' : 'false',
        ]);
        self::ensureSuccess($response);

        if (!isset($response->data['href'])) {
            throw new RuntimeException('Яндекс.Диск не вернул ссылку для загрузки файла');
        }

        $stream = fopen($local_filepath, 'rb');
        if ($stream === false) {
            throw new RuntimeException("Не удалось открыть файл {$local_filepath} для загрузки");
        }

        try {
            $uploadResponse = (new Client())->createRequest()
                ->setMethod('PUT')
                ->setUrl($response->data['href'])
                ->setHeaders([
                    'Authorization' => 'OAuth ' . Yii::$app->params['yandexApiKey'],
                    'Content-Type' => 'application/octet-stream',
                ])
                ->addOptions([
                    CURLOPT_UPLOAD => true,
                    CURLOPT_INFILE => $stream,
                    CURLOPT_INFILESIZE => filesize($local_filepath),
                ])
                ->send();
        } finally {
            fclose($stream);
        }

        self::ensureSuccess($uploadResponse);
        return true;
    }

    static public function DeleteFileFromDisk($filepath)
    {
        $response = self::apiRequest('DELETE', 'resources', $filepath);
        self::ensureSuccess($response);
        return true;
    }

    static public function info($path)
    {
        $response = self::apiRequest('GET', 'resources/download', $path);
        self::ensureSuccess($response);
        return $response->data;
    }

    private static function apiRequest($method, $endpoint, $path, array $params = []): Response
    {
        return (new Client())->createRequest()
            ->setMethod($method)
            ->setUrl(array_merge([
                self::API_URL . $endpoint,
                'path' => self::normalizePath($path),
            ], $params))
            ->setHeaders([
                'Authorization' => 'OAuth ' . Yii::$app->params['yandexApiKey'],
            ])
            ->send();
    }

    private static function normalizePath($path): string
    {
        return str_starts_with($path, 'disk:/') ? $path : 'disk:/' . ltrim($path, '/');
    }

    private static function ensureSuccess(Response $response): void
    {
        if (!$response->isOk) {
            throw new RuntimeException("Ошибка API Яндекс.Диска: {$response->statusCode} {$response->content}");
        }
    }
    static public function download($url, $filename)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // получаем содержимое как строку
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // следовать редиректам

        $data = curl_exec($ch);

        if(curl_errno($ch)) {
            echo 'Ошибка curl: ' . curl_error($ch);
            exit;
        }

// Заголовки для отдачи файла
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . strlen($data));

// Отдаем файл
        echo $data;
        exit;
    }
    static public function downloadFileContent($url)
    {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true, // <--- важно!
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; YourApp/1.0)',
            CURLOPT_TIMEOUT => 30,
        ]);

        $data = curl_exec($ch);
        return $data;
    }
}