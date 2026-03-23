<?php
include('DBConnection.php');

// Create API cache table
$sql = "CREATE TABLE IF NOT EXISTS api_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cache_key VARCHAR(255) UNIQUE,
    cache_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    INDEX idx_cache_key (cache_key),
    INDEX idx_expires_at (expires_at)
)";

if ($conn->query($sql)) {
    echo "✅ API cache table created successfully!<br>";
} else {
    echo "❌ Error creating API cache table: " . $conn->error . "<br>";
}

// Create train_live_status table for storing live train data
$sql = "CREATE TABLE IF NOT EXISTS train_live_status (
    id INT AUTO_INCREMENT PRIMARY KEY,
    train_no INT(6) NOT NULL,
    current_station VARCHAR(100),
    next_station VARCHAR(100),
    delay_minutes INT DEFAULT 0,
    status ENUM('On Time', 'Delayed', 'Early', 'Cancelled') DEFAULT 'On Time',
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    live_data JSON,
    INDEX idx_train_no (train_no),
    INDEX idx_last_updated (last_updated),
    FOREIGN KEY (train_no) REFERENCES train(train_no) ON DELETE CASCADE
)";

if ($conn->query($sql)) {
    echo "✅ Train live status table created successfully!<br>";
} else {
    echo "❌ Error creating train live status table: " . $conn->error . "<br>";
}

// Create user_activity_log table for tracking user actions
$sql = "CREATE TABLE IF NOT EXISTS user_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(20) NOT NULL,
    action VARCHAR(50) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (username) REFERENCES user(username) ON DELETE CASCADE
)";

if ($conn->query($sql)) {
    echo "✅ User activity log table created successfully!<br>";
} else {
    echo "❌ Error creating user activity log table: " . $conn->error . "<br>";
}

// Create system_metrics table for dashboard analytics
$sql = "CREATE TABLE IF NOT EXISTS system_metrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    metric_name VARCHAR(50) NOT NULL,
    metric_value DECIMAL(10,2) NOT NULL,
    metric_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_metric_name_date (metric_name, metric_date),
    INDEX idx_created_at (created_at)
)";

if ($conn->query($sql)) {
    echo "✅ System metrics table created successfully!<br>";
} else {
    echo "❌ Error creating system metrics table: " . $conn->error . "<br>";
}

echo "<br><strong>Database setup completed!</strong><br>";
echo "You can now use the modern dashboard with live train status features.<br>";

// Insert some sample metrics
$today = date('Y-m-d');
$metrics = [
    ['daily_bookings', rand(50, 150), $today],
    ['daily_revenue', rand(50000, 200000), $today],
    ['active_users', rand(20, 80), $today],
    ['api_calls', rand(100, 500), $today]
];

foreach ($metrics as $metric) {
    $sql = "INSERT INTO system_metrics (metric_name, metric_value, metric_date) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('sds', $metric[0], $metric[1], $metric[2]);
    $stmt->execute();
}

echo "✅ Sample metrics data inserted for dashboard analytics.<br>";

// Create a stored procedure for cleaning expired cache
$sql = "DELIMITER //
CREATE PROCEDURE CleanExpiredCache()
BEGIN
    DELETE FROM api_cache WHERE expires_at < NOW();
    DELETE FROM train_live_status WHERE last_updated < DATE_SUB(NOW(), INTERVAL 1 HOUR);
END //
DELIMITER ;";

if ($conn->multi_query($sql)) {
    echo "✅ Stored procedure for cleaning expired cache created successfully!<br>";
} else {
    echo "❌ Error creating stored procedure: " . $conn->error . "<br>";
}

echo "<br><strong>Setup complete! Your modern railway system is ready.</strong><br>";
echo "<a href='modern_dashboard.php'>Go to Modern Dashboard</a>";
?>
