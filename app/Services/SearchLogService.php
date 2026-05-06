<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class SearchLogService
{
    private $logFile = 'search_logs.json';
    private $statsFile = 'search_stats.json';
    
    public function logSearch($query, $productId = null, $ipAddress = null, $userAgent = null)
    {
        try {
            $logEntry = [
                'timestamp' => now()->timestamp,
                'date' => now()->toDateTimeString(),
                'query' => $query,
                'product_id' => $productId,
                'ip' => $ipAddress,
            ];
            
            $logsPath = storage_path('logs/search');
            if (!is_dir($logsPath)) {
                mkdir($logsPath, 0755, true);
            }
            
            $logFilePath = $logsPath . '/' . date('Y-m-d') . '.log';
            file_put_contents($logFilePath, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
            
            if ($productId) {
                $this->updateStats($productId);
            }
        } catch (\Exception $e) {
            \Log::warning('SearchLogService: Ошибка записи лога: ' . $e->getMessage());
        }
    }
    
    private function updateStats($productId)
    {
        $statsPath = storage_path('logs/search/stats.json');
        $stats = [];
        
        if (file_exists($statsPath)) {
            $statsData = file_get_contents($statsPath);
            $stats = json_decode($statsData, true) ?: [];
        }
        
        if (!isset($stats[$productId])) {
            $stats[$productId] = 0;
        }
        
        $stats[$productId]++;
        
        file_put_contents($statsPath, json_encode($stats), LOCK_EX);
    }
    
    public function getPopularProducts($limit = 4)
    {
        $cacheKey = 'search_popular_products_v2';
        
        return Cache::remember($cacheKey, 3600, function() use ($limit) {
            $statsPath = storage_path('logs/search/stats.json');
            
            if (!file_exists($statsPath)) {
                return null;
            }
            
            $statsData = file_get_contents($statsPath);
            $stats = json_decode($statsData, true);
            
            if (!$stats || !is_array($stats)) {
                return null;
            }
            
            arsort($stats);
            
            $popularProductIds = array_slice(array_keys($stats), 0, $limit);
            
            return $popularProductIds;
        });
    }
    
    public function logClick($productId, $ipAddress = null, $userAgent = null)
    {
        $this->updateStats($productId);
        
        $logEntry = [
            'timestamp' => now()->timestamp,
            'date' => now()->toDateTimeString(),
            'type' => 'click',
            'product_id' => $productId,
            'ip' => $ipAddress,
        ];
        
        $logsPath = storage_path('logs/search');
        if (!is_dir($logsPath)) {
            mkdir($logsPath, 0755, true);
        }
        
        $logFilePath = $logsPath . '/' . date('Y-m-d') . '.log';
        file_put_contents($logFilePath, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
}

