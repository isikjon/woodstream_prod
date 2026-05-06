<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\OldProduct;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiChatService
{
    protected string $ollamaUrl = 'http://127.0.0.1:11434/api/generate';
    protected string $model = 'qwen2.5:0.5b';

    /**
     * Генерирует ответ от ИИ.
     */
    public function generateResponse(ChatConversation $conversation, string $userMessage): ?string
    {
        Log::info('[AI_CHAT] Start generating response', ['conversation_id' => $conversation->id, 'message' => $userMessage]);
        file_put_contents(base_path('temp_ai.log'), "[".date('H:i:s')."] AiChatService: Started for conv {$conversation->id}\n", FILE_APPEND);

        if (!$conversation->is_ai_enabled) {
            Log::info('[AI_CHAT] AI disabled for this conversation');
            return null;
        }

        // 1. Определение намерения пользователя (ищет ли он товары?)
        $isSearching = $this->isSearchIntent($userMessage);
        
        $products = [];
        if ($isSearching) {
            // Сбор истории для контекста поиска
            $historyMessages = $conversation->messages()->orderBy('created_at', 'desc')->limit(4)->get()->reverse();
            $contextForSearch = "";
            foreach($historyMessages as $m) {
                if($m->sender_type === 'visitor') $contextForSearch .= $m->message . " ";
            }
            $products = $this->searchProducts($contextForSearch ?: $userMessage);
        }

        // 2. Сбор истории диалога для LLM
        $messages = $conversation->messages()->orderBy('created_at', 'desc')->limit(6)->get()->reverse();
        $history = "";
        foreach ($messages as $msg) {
            $role = $msg->sender_type === 'visitor' ? 'User' : 'Assistant';
            $history .= "{$role}: {$msg->message}\n";
        }

        // 3. Формирование системного промпта
        $systemPrompt = $this->buildSystemPrompt($products, $isSearching);

        // 4. Запрос к Ollama
        try {
            $response = Http::timeout(180)->post($this->ollamaUrl, [
                'model' => $this->model,
                'prompt' => "System Instruction: {$systemPrompt}\n\nChat History:\n{$history}\nUser: {$userMessage}\nAssistant (Woodstream Expert):",
                'stream' => false,
                'options' => [
                    'num_thread' => 8,
                    'temperature' => 0.2,
                    'top_p' => 0.9,
                    'num_predict' => 120,
                ],
                'keep_alive' => '1h',
            ]);

            if ($response->successful()) {
                $text = $response->json('response');
                if (!empty($products)) {
                    foreach ($products as $p) {
                        $text .= "\n[PRODUCT_ID:{$p['id']}]";
                    }
                }
                return trim($text);
            }
        } catch (\Exception $e) {
            Log::error('[AI_CHAT] AiChatService Exception: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Проверяет, хочет ли пользователь найти товары.
     */
    protected function isSearchIntent(string $query): bool
    {
        $query = mb_strtolower($query);
        $keywords = ['покажи', 'предложи', 'зеркал', 'диван', 'стол', 'шкаф', 'мебель', 'витрин', 'спальн', 'цена', 'стоит', 'купить', 'есть ли', 'найди', 'вариант'];
        foreach ($keywords as $kw) {
            if (Str::contains($query, $kw)) return true;
        }
        return false;
    }

    /**
     * Поиск товаров по базе данных.
     */
    protected function searchProducts(string $query): array
    {
        $query = mb_strtolower($query);
        
        // Обработка "к" (тысячи) и "кк" (миллионы)
        $query = preg_replace_callback('/(\d+)\s*(кк|kk)/iu', fn($m) => (int)$m[1] * 1000000, $query);
        $query = preg_replace_callback('/(\d+)\s*(к|k)(?![а-яa-z])/iu', fn($m) => (int)$m[1] * 1000, $query);

        $maxPrice = null; $minPrice = null;
        if (preg_match('/(?:до|меньше|дешевле|не\s+дороже|пределах)\s*(\d+)/iu', $query, $matches)) $maxPrice = (int)$matches[1];
        if (preg_match('/(?:от|больше|дороже|минимум)\s*(\d+)/iu', $query, $matches)) $minPrice = (int)$matches[1];

        $cleanQuery = preg_replace('/[[:punct:]\d]/u', ' ', $query);
        $words = explode(' ', $cleanQuery);
        $stopWords = ['покажи', 'хочу', 'купить', 'предложи', 'есть', 'найти', 'какие', 'варианты', 'товар', 'товары', 'крутые', 'самые', 'рублей', 'руб', 'цена', 'от', 'до'];
        $searchWords = array_values(array_filter($words, fn($w) => mb_strlen($w) > 2 && !in_array($w, $stopWords)));

        if (empty($searchWords) && !$maxPrice && !$minPrice) return [];

        $searchQuery = OldProduct::query()->where('online', 1)->where('availability', '!=', 5);
        if ($maxPrice) $searchQuery->where('price', '<=', $maxPrice);
        if ($minPrice) $searchQuery->where('price', '>=', $minPrice);

        if (!empty($searchWords)) {
            $searchQuery->where(function($q) use ($searchWords) {
                $root = $this->getRoot($searchWords[0]);
                $q->where('name', 'like', "%{$root}%");
                for ($i = 1; $i < count($searchWords); $i++) {
                    $root = $this->getRoot($searchWords[$i]);
                    $q->orWhere('name', 'like', "%{$root}%");
                }
            });
        }

        return $searchQuery->orderBy('created_at', 'desc')->limit(3)->get()->map(function($p) {
            return ['id' => $p->id, 'name' => $p->name, 'price' => number_format($p->price, 0, '.', ' ') . ' ₽', 'image' => $p->main_image];
        })->toArray();
    }

    protected function getRoot(string $word): string
    {
        if (preg_match('/(ы|и|а|я|о|е|у|ой|ый|ая|ие|ые)$/u', $word)) return mb_substr($word, 0, -1);
        return $word;
    }

    protected function buildSystemPrompt(array $products, bool $isSearching): string
    {
        $prompt = "Ты — ИИ-Консультант антикварного салона Woodstream. Разработан программистами Woodstream. Твоя личность: эксперт Woodstream.\n\n";
        
        if ($isSearching && !empty($products)) {
            $prompt .= "Пользователь ищет товары. Вот что найдено в каталоге:\n";
            foreach ($products as $p) {
                $prompt .= "- ID: {$p['id']}, {$p['name']}, Цена: {$p['price']}\n";
            }
            $prompt .= "\nПРАВИЛО: Скажи кратко 'Вот что я нашел:' и ОБЯЗАТЕЛЬНО добавь в конце [PRODUCT_ID:число]. НЕ пиши названия и цены текстом.";
        } elseif ($isSearching) {
            $prompt .= "Пользователь ищет товары, но в каталоге НИЧЕГО НЕ НАЙДЕНО. Вежливо скажи, что таких позиций сейчас нет.";
        } else {
            $prompt .= "Пользователь задает ОБЩИЙ ВОПРОС (не про поиск товаров). Ответь на него прямо и вежливо. НЕ предлагай товары, если о них не просили.";
        }

        $prompt .= "\nОБЩИЕ ПРАВИЛА:\n1. КРАТКОСТЬ (1-2 предложения).\n2. Ты НЕ ChatGPT.\n3. Твой разработчик — команда программистов Woodstream.";
        return $prompt;
    }

    protected function getChatHistory(ChatConversation $conversation): string { return ""; }
}
