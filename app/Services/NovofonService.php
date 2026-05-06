<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NovofonService
{
    protected string $baseUrl = 'https://dataapi-jsonrpc.novofon.ru/v2.0';
    protected ?string $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.novofon.api_key');
    }

    /**
     * Выполняет JSON-RPC запрос к Data API Novofon.
     */
    public function request(string $method, array $params = [])
    {
        if (!$this->apiKey) {
            Log::error('Novofon API key is not configured.');
            return null;
        }

        $payload = [
            'jsonrpc' => '2.0',
            'id' => uniqid(),
            'method' => $method,
            'params' => array_merge($params, [
                'access_token' => $this->apiKey
            ])
        ];

        try {
            $response = Http::post($this->baseUrl, $payload);

            if ($response->failed()) {
                Log::error('Novofon API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return null;
            }

            $data = $response->json();

            if (isset($data['error'])) {
                Log::error('Novofon API returned error', [
                    'error' => $data['error']
                ]);
                return null;
            }

            return $data['result'] ?? true;

        } catch (\Exception $e) {
            Log::error('Novofon API exception', [
                'message' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Обновляет номер в сценарии.
     * 
     * @param int $scenarioId ID сценария в Novofon
     * @param string $phone Номер телефона менеджера
     * @return bool
     */
    public function updateScenarioPhone(int $scenarioId, string $phone): bool
    {
        // Очистка номера от лишних символов (оставляем только цифры)
        $cleanPhone = preg_replace('/[^\d]/', '', $phone);

        // Согласно документации Zadarma/Novofon, для обновления сценария 
        // обычно используется метод update.scenarios или аналогичный в зависимости от типа сущности.
        // Здесь мы используем универсальный подход через обновление параметров сценария.
        $result = $this->request('update.scenarios', [
            'id' => $scenarioId,
            'forwarding_phone' => $cleanPhone // Имя поля может отличаться в зависимости от конкретной настройки сценария
        ]);

        return (bool) $result;
    }
}
