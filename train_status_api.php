<?php
require_once 'api_config.php';
require_once 'DBConnection.php';

class TrainStatusAPI {
    private $conn;
    private $apiKey;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->apiKey = RAILWAY_API_KEY;
    }
    
    /**
     * Get live train status from API
     */
    public function getLiveTrainStatus($trainNumber) {
        // Check cache first
        $cacheKey = "live_status_" . $trainNumber;
        $cachedData = $this->getCachedData($cacheKey);
        
        if ($cachedData !== false) {
            return $cachedData;
        }
        
        // API call
        $url = TRAIN_STATUS_API_URL . $trainNumber . '/apikey/' . $this->apiKey . '/';
        $response = $this->makeAPICall($url);
        
        if ($response && isset($response['status']) && $response['status'] == 200) {
            // Cache the result
            $this->setCachedData($cacheKey, $response);
            return $response;
        }
        
        // Fallback to database data if API fails
        return $this->getTrainFromDatabase($trainNumber);
    }
    
    /**
     * Get trains between two stations
     */
    public function getTrainsBetween($source, $destination, $date) {
        $cacheKey = "trains_between_" . md5($source . $destination . $date);
        $cachedData = $this->getCachedData($cacheKey);
        
        if ($cachedData !== false) {
            return $cachedData;
        }
        
        $url = TRAIN_BETWEEN_API_URL . $source . '/' . $destination . '/' . $date . '/apikey/' . $this->apiKey . '/';
        $response = $this->makeAPICall($url);
        
        if ($response && isset($response['status']) && $response['status'] == 200) {
            $this->setCachedData($cacheKey, $response);
            return $response;
        }
        
        // Fallback to database
        return $this->getTrainsFromDatabase($source, $destination);
    }
    
    /**
     * Get PNR status
     */
    public function getPNRStatus($pnrNumber) {
        $cacheKey = "pnr_status_" . $pnrNumber;
        $cachedData = $this->getCachedData($cacheKey);
        
        if ($cachedData !== false) {
            return $cachedData;
        }
        
        $url = PNR_STATUS_API_URL . $pnrNumber . '/apikey/' . $this->apiKey . '/';
        $response = $this->makeAPICall($url);
        
        if ($response && isset($response['status']) && $response['status'] == 200) {
            $this->setCachedData($cacheKey, $response);
            return $response;
        }
        
        // Fallback to database
        return $this->getPNRFromDatabase($pnrNumber);
    }
    
    /**
     * Make API call with error handling
     */
    private function makeAPICall($url) {
        if (!ENABLE_LIVE_TRAIN_STATUS) {
            return false;
        }
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => API_TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'Railway-Booking-System/1.0'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response === false || $httpCode !== 200) {
            return false;
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Get cached data
     */
    private function getCachedData($key) {
        if (!ENABLE_API_CACHE) {
            return false;
        }
        
        $sql = "SELECT cache_data FROM api_cache WHERE cache_key = ? AND expires_at > NOW()";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return json_decode($row['cache_data'], true);
        }
        
        return false;
    }
    
    /**
     * Set cached data
     */
    private function setCachedData($key, $data) {
        if (!ENABLE_API_CACHE) {
            return;
        }
        
        $jsonData = json_encode($data);
        $expiresAt = date('Y-m-d H:i:s', time() + CACHE_DURATION);
        
        // Delete existing cache
        $sql = "DELETE FROM api_cache WHERE cache_key = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('s', $key);
        $stmt->execute();
        
        // Insert new cache
        $sql = "INSERT INTO api_cache (cache_key, cache_data, expires_at) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('sss', $key, $jsonData, $expiresAt);
        $stmt->execute();
    }
    
    /**
     * Fallback: Get train from database
     */
    private function getTrainFromDatabase($trainNumber) {
        $sql = "SELECT t.*, s.source, s.destination, s.arrival_time, s.depart_time, s.duration, s.fare 
                FROM train t 
                JOIN station s ON t.train_no = s.train_no 
                WHERE t.train_no = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $trainNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $train = $result->fetch_assoc();
            return [
                'status' => 200,
                'train' => $train,
                'message' => 'Data from database (API unavailable)',
                'live_status' => 'On Time',
                'delay_minutes' => 0
            ];
        }
        
        return ['status' => 404, 'message' => 'Train not found'];
    }
    
    /**
     * Fallback: Get trains between stations from database
     */
    private function getTrainsFromDatabase($source, $destination) {
        $sql = "SELECT t.*, s.source, s.destination, s.arrival_time, s.depart_time, s.duration, s.fare 
                FROM train t 
                JOIN station s ON t.train_no = s.train_no 
                WHERE s.source = ? AND s.destination = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ss', $source, $destination);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $trains = [];
        while ($row = $result->fetch_assoc()) {
            $trains[] = $row;
        }
        
        return [
            'status' => 200,
            'trains' => $trains,
            'message' => 'Data from database (API unavailable)'
        ];
    }
    
    /**
     * Fallback: Get PNR from database
     */
    private function getPNRFromDatabase($pnrNumber) {
        $sql = "SELECT t.*, p.*, u.first_name, u.last_name, tr.train_name 
                FROM ticket t 
                JOIN passanger p ON t.ticket_no = p.ticket_no 
                JOIN user u ON t.username = u.username 
                JOIN train tr ON t.train_no = tr.train_no 
                WHERE t.ticket_no = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $pnrNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $pnrData = $result->fetch_all(MYSQLI_ASSOC);
            return [
                'status' => 200,
                'pnr_data' => $pnrData,
                'message' => 'Data from database (API unavailable)',
                'chart_status' => 'CNF' // Confirmed
            ];
        }
        
        return ['status' => 404, 'message' => 'PNR not found'];
    }
    
    /**
     * Clean expired cache entries
     */
    public function cleanExpiredCache() {
        $sql = "DELETE FROM api_cache WHERE expires_at < NOW()";
        $this->conn->query($sql);
    }
    
    /**
     * Get API usage statistics
     */
    public function getAPIStats() {
        $sql = "SELECT COUNT(*) as total_entries, 
                       COUNT(CASE WHEN expires_at > NOW() THEN 1 END) as active_entries 
                FROM api_cache";
        $result = $this->conn->query($sql);
        return $result->fetch_assoc();
    }
}

// Helper function to format train status
function formatTrainStatus($statusData) {
    if (!$statusData || $statusData['status'] != 200) {
        return [
            'status' => 'Unknown',
            'message' => 'Status unavailable',
            'color' => '#6b7280',
            'icon' => '❓'
        ];
    }
    
    $liveStatus = $statusData['live_status'] ?? 'On Time';
    $delayMinutes = $statusData['delay_minutes'] ?? 0;
    
    if ($delayMinutes > 0) {
        return [
            'status' => 'Delayed',
            'message' => "Delayed by {$delayMinutes} minutes",
            'color' => '#ef4444',
            'icon' => '⏰'
        ];
    } elseif ($delayMinutes < 0) {
        return [
            'status' => 'Early',
            'message' => "Running " . abs($delayMinutes) . " minutes early",
            'color' => '#10b981',
            'icon' => '⚡'
        ];
    } else {
        return [
            'status' => 'On Time',
            'message' => 'Running on schedule',
            'color' => '#10b981',
            'icon' => '✅'
        ];
    }
}
?>
