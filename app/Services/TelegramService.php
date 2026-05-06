<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    protected $botToken;
    protected $chatIds;
    protected $apiBaseUrl;
    
    public function __construct()
    {
        $this->botToken = (string) (config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN', ''));
        $this->chatIds = [];
        $apiUrl = rtrim(config('services.telegram.api_url', 'https://api.telegram.org'), '/');
        $this->apiBaseUrl = "{$apiUrl}/bot{$this->botToken}";
        
        $additionalChatIds = config('services.telegram.additional_chat_ids', []);
        if (!empty($additionalChatIds)) {
            if (is_string($additionalChatIds)) {
                $additionalChatIds = explode(',', $additionalChatIds);
                $additionalChatIds = array_map('trim', $additionalChatIds);
            }
            $this->chatIds = array_merge($this->chatIds, $additionalChatIds);
        }
    }

    protected function telegramHttp()
    {
        $apiUrl = config('services.telegram.api_url', 'https://api.telegram.org');
        // CURLOPT_RESOLVE нужен только для прямого обращения к api.telegram.org
        // (обход проблем с DNS). Если используется прокси (Cloudflare Worker) —
        // RESOLVE не нужен и только мешает.
        if (str_contains($apiUrl, 'api.telegram.org')) {
            return Http::timeout(15)->withOptions([
                'curl' => [
                    CURLOPT_RESOLVE => ['api.telegram.org:443:149.154.167.220'],
                ],
            ]);
        }
        return Http::timeout(15);
    }
    
    public function sendOrderNotification($orderData)
    {
        try {
            $message = $this->formatOrderMessage($orderData);
            $success = true;
            
            foreach ($this->chatIds as $chatId) {
                $response = $this->telegramHttp()->post("{$this->apiBaseUrl}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                ]);
                
                if (!$response->successful()) {
                    Log::warning("TelegramService: Ошибка отправки в группу {$chatId}: " . $response->body());
                    $success = false;
                }
            }
            
            return $success;
        } catch (\Exception $e) {
            Log::error('TelegramService: Исключение при отправке: ' . $e->getMessage());
            return false;
        }
    }
    
    private function formatOrderMessage($data)
    {
        $productInfo = '';
        if (isset($data['product_id']) && $data['product_id']) {
            try {
                $product = \App\Models\OldProduct::find($data['product_id']);
                if ($product) {
                    $productUrl = route('product.show', ['id' => $product->id, 'slug' => $product->slug ?: \Str::slug($product->name)]);
                    $productInfo = "\n\n<b>📦 Товар:</b>\n";
                    $productInfo .= "ID: {$product->id}\n";
                    $productInfo .= "Название: {$product->name}\n";
                    if ($product->model) {
                        $productInfo .= "Артикул: {$product->model}\n";
                    }
                    $price = $product->special > 0 ? $product->special : $product->price;
                    $productInfo .= "Цена: " . number_format($price, 0, ',', ' ') . " ₽\n";
                    $productInfo .= "Ссылка: <a href=\"{$productUrl}\">Перейти к товару</a>";
                }
            } catch (\Exception $e) {
                Log::warning('TelegramService: Ошибка загрузки товара: ' . $e->getMessage());
            }
        }
        
        $dateTime = now()->format('d.m.Y H:i:s');
        
        $message = "🆕 <b>Новая заявка с сайта</b>\n\n";
        $message .= "🕐 <b>Дата и время:</b> {$dateTime}\n";
        $message .= "👤 <b>Имя:</b> {$data['name']}\n";
        $message .= "📞 <b>Телефон:</b> {$data['phone']}\n";
        
        if (!empty($data['email'])) {
            $message .= "📧 <b>Email:</b> {$data['email']}\n";
        }
        
        $message .= $productInfo;
        
        return $message;
    }

    public function sendMessage($chatIdOrUsername, $text, $parseMode = 'HTML', array $options = [])
    {
        try {
            $payload = array_merge([
                'chat_id' => $chatIdOrUsername,
                'text' => $text,
                'parse_mode' => $parseMode,
            ], $options);

            $response = $this->telegramHttp()->post("{$this->apiBaseUrl}/sendMessage", $payload);

            if (!$response->successful()) {
                Log::warning("TelegramService: Ошибка отправки сообщения: " . $response->body());
                return null;
            }

            $result = $response->json();
            return $result['result']['message_id'] ?? true;
        } catch (\Exception $e) {
            Log::error('TelegramService: Исключение: ' . $e->getMessage());
            return null;
        }
    }

    public function sendChatNotification($chatId, $conversationId, $visitorName, $message, $productName = null)
    {
        $text = "💬 <b>Новое сообщение</b>\n\n";
        
        if ($visitorName) {
            $text .= "👤 {$visitorName}\n";
        } else {
            $text .= "👤 Гость\n";
        }
        
        if ($productName) {
            $text .= "📦 " . mb_substr($productName, 0, 50) . "\n";
        }
        
        $text .= "\n{$message}";
        
        $text .= "\n\n<code>#CHAT{$conversationId}</code>";

        $keyboard = [];
        
        if ($productName) {
            $conversation = \App\Models\ChatConversation::find($conversationId);
            if ($conversation && $conversation->product_id) {
                $productUrl = "https://woodstream.online/shop/{$conversation->product_id}/" . \Str::slug($productName);
                $keyboard[] = [
                    ['text' => '📦 Посмотреть товар', 'url' => $productUrl]
                ];
            }
        }

        if (!empty($keyboard)) {
            $messageId = $this->sendMessageWithKeyboard($chatId, $text, $keyboard);
        } else {
            $messageId = $this->sendMessage($chatId, $text);
        }

        if ($messageId && is_numeric($messageId)) {
            Log::info('Chat notification sent', [
                'conversation_id' => $conversationId,
                'telegram_message_id' => $messageId,
                'telegram_chat_id' => $chatId,
            ]);
        } else {
            Log::warning('Failed to get message_id from Telegram', [
                'chat_id' => $chatId,
                'conversation_id' => $conversationId,
            ]);
        }

        return $messageId;
    }
    
    public function sendMessageWithKeyboard($chatIdOrUsername, $text, $keyboard, $parseMode = 'HTML')
    {
        try {
            $payload = [
                'chat_id' => $chatIdOrUsername,
                'text' => $text,
                'parse_mode' => $parseMode,
                'reply_markup' => json_encode([
                    'inline_keyboard' => $keyboard
                ])
            ];
            
            $response = $this->telegramHttp()->post("{$this->apiBaseUrl}/sendMessage", $payload);

            if (!$response->successful()) {
                Log::warning("TelegramService: Ошибка отправки сообщения: " . $response->body());
                return null;
            }

            $result = $response->json();
            return $result['result']['message_id'] ?? true;
        } catch (\Exception $e) {
            Log::error('TelegramService: Исключение: ' . $e->getMessage());
            return null;
        }
    }

    public function sendToAllChats($text)
    {
        $success = true;
        
        foreach ($this->chatIds as $chatId) {
            if (!$this->sendMessage($chatId, $text)) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    public function answerCallback($callbackId, $text, $showAlert = false)
    {
        try {
            $this->telegramHttp()->post("{$this->apiBaseUrl}/answerCallbackQuery", [
                'callback_query_id' => $callbackId,
                'text' => $text,
                'show_alert' => $showAlert,
            ]);
            return true;
        } catch (\Exception $e) {
            Log::error('TelegramService answerCallback error: ' . $e->getMessage());
            return false;
        }
    }

    public function editMessageText($chatIdOrUsername, $messageId, $text, $parseMode = 'HTML', array $options = []): bool
    {
        try {
            $payload = array_merge([
                'chat_id' => $chatIdOrUsername,
                'message_id' => $messageId,
                'text' => $text,
                'parse_mode' => $parseMode,
            ], $options);

            $response = $this->telegramHttp()->post("{$this->apiBaseUrl}/editMessageText", $payload);

            if (!$response->successful()) {
                Log::warning("TelegramService: Ошибка редактирования сообщения: " . $response->body(), [
                    'chat_id' => $chatIdOrUsername,
                    'message_id' => $messageId,
                ]);
                return false;
            }

            return true;
        } catch (\Exception $e) {
            Log::error('TelegramService editMessageText error: ' . $e->getMessage(), [
                'chat_id' => $chatIdOrUsername,
                'message_id' => $messageId,
            ]);
            return false;
        }
    }
}
