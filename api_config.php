<?php
// Railway API Configuration
define('RAILWAY_API_KEY', 'YOUR_RAILWAY_API_KEY_HERE'); // Replace with actual API key
define('RAILWAY_API_BASE_URL', 'https://api.railwayapi.com/v2/');

// Alternative free APIs for live train status
define('TRAIN_STATUS_API_URL', 'https://api.railwayapi.com/v2/live-status/');
define('TRAIN_BETWEEN_API_URL', 'https://api.railwayapi.com/v2/between/source/destination/date/');
define('PNR_STATUS_API_URL', 'https://api.railwayapi.com/v2/pnr-status/pnr/');

// Enable/Disable API features
define('ENABLE_LIVE_TRAIN_STATUS', true);
define('ENABLE_AUTO_REFRESH', true);
define('REFRESH_INTERVAL', 30); // seconds

// Cache settings (to reduce API calls)
define('ENABLE_API_CACHE', true);
define('CACHE_DURATION', 300); // 5 minutes in seconds

// Error handling
define('API_TIMEOUT', 10); // seconds
define('MAX_RETRIES', 3);

// Database cache table (optional)
/*
CREATE TABLE IF NOT EXISTS api_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cache_key VARCHAR(255) UNIQUE,
    cache_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP
);
*/
?>
