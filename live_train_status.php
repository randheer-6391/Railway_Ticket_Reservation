<?php 
session_start();
include('DBConnection.php');
include('train_status_api.php');

// Check if user is logged in
if (!isset($_SESSION["uname"])) {
    header("Location: login.php");
    exit();
}

// Initialize API
$trainAPI = new TrainStatusAPI($conn);

// Handle form submissions
$trainNumber = isset($_POST['train_number']) ? $_POST['train_number'] : '';
$pnrNumber = isset($_POST['pnr_number']) ? $_POST['pnr_number'] : '';
$source = isset($_POST['source']) ? $_POST['source'] : '';
$destination = isset($_POST['destination']) ? $_POST['destination'] : '';
$date = isset($_POST['date']) ? $_POST['date'] : date('Y-m-d');

$trainStatus = null;
$pnrStatus = null;
$trainsBetween = null;

if ($trainNumber) {
    $trainStatus = $trainAPI->getLiveTrainStatus($trainNumber);
}

if ($pnrNumber) {
    $pnrStatus = $trainAPI->getPNRStatus($pnrNumber);
}

if ($source && $destination && $date) {
    $trainsBetween = $trainAPI->getTrainsBetween($source, $destination, $date);
}

// Get all trains for dropdown
$allTrains = $conn->query("SELECT train_no, train_name FROM train ORDER BY train_no");
$stations = $conn->query("SELECT DISTINCT source FROM station UNION SELECT DISTINCT destination FROM station ORDER BY source");

// Get user information
$uname = $_SESSION['uname'];
$sql = "select * from user where username = '$uname'";
$result = $conn->query($sql);
if($result->num_rows > 0){
    while ($row = $result->fetch_assoc()) {
        $name = $row["first_name"]." ".$row["last_name"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Train Status - Indian Railways</title>
    <link rel="stylesheet" href="asset/css/modern-dashboard.css">
    <link rel="stylesheet" href="asset/font-awesome/css/all.min.css">
    <script src="asset/js/jquery-3.4.1.slim.min.js"></script>
    <style>
        .status-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-color);
        }
        
        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .status-badge.on-time {
            background: rgba(16, 185, 129, 0.1);
            color: var(--secondary-color);
        }
        
        .status-badge.delayed {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .status-badge.early {
            background: rgba(245, 158, 11, 0.1);
            color: var(--accent-color);
        }
        
        .train-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .info-item {
            padding: 1rem;
            background: var(--light-bg);
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
        }
        
        .info-label {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .tab-container {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid var(--border-color);
        }
        
        .tab-button {
            padding: 1rem 2rem;
            background: none;
            border: none;
            color: var(--text-secondary);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .tab-button.active {
            color: var(--primary-color);
        }
        
        .tab-button.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--primary-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .search-form {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .form-input {
            padding: 0.75rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .train-list {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
        }
        
        .train-item {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        
        .train-item:hover {
            background: var(--light-bg);
        }
        
        .train-item:last-child {
            border-bottom: none;
        }
        
        .train-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .train-name {
            font-weight: 700;
            font-size: 1.125rem;
            color: var(--text-primary);
        }
        
        .train-number {
            color: var(--text-secondary);
            font-weight: 600;
        }
        
        .train-route {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }
        
        .train-time {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .live-indicator-pulse {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: var(--secondary-color);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.2); }
            100% { opacity: 1; transform: scale(1); }
        }
        
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid var(--border-color);
            border-radius: 50%;
            border-top-color: var(--primary-color);
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">IR</div>
                <div class="sidebar-title">Indian Railways</div>
            </div>
            
            <nav>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="modern_dashboard.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-home"></i></span>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="train_list.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-train"></i></span>
                            Book Ticket
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="live_train_status.php" class="nav-link active">
                            <span class="nav-icon"><i class="fas fa-satellite-dish"></i></span>
                            Live Status
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pnrstatus.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-search"></i></span>
                            PNR Status
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="trainschedule.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-calendar"></i></span>
                            Train Schedule
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php?logout=1" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
                            Logout
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="content-header">
                <div class="header-top">
                    <h1 class="page-title">Live Train Status</h1>
                    <div class="user-info">
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($name); ?></div>
                            <div class="user-role">Passenger</div>
                        </div>
                        <div class="user-avatar"><?php echo strtoupper(substr($name, 0, 1)); ?></div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <span style="color: var(--text-secondary);">Real-time train tracking</span>
                    <div class="live-indicator">
                        <span class="live-dot"></span>
                        Live Tracking
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tab-container">
                <button class="tab-button active" onclick="switchTab('train-status')">
                    <i class="fas fa-train"></i> Train Status
                </button>
                <button class="tab-button" onclick="switchTab('pnr-status')">
                    <i class="fas fa-ticket-alt"></i> PNR Status
                </button>
                <button class="tab-button" onclick="switchTab('trains-between')">
                    <i class="fas fa-route"></i> Trains Between
                </button>
            </div>

            <!-- Train Status Tab -->
            <div id="train-status" class="tab-content active">
                <div class="search-form">
                    <form method="post" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Train Number</label>
                                <select name="train_number" class="form-input" required>
                                    <option value="">Select Train</option>
                                    <?php while($train = $allTrains->fetch_assoc()): ?>
                                    <option value="<?php echo $train['train_no']; ?>" <?php echo ($trainNumber == $train['train_no']) ? 'selected' : ''; ?>>
                                        <?php echo $train['train_no'] . ' - ' . htmlspecialchars($train['train_name']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-search"></i> Get Live Status
                        </button>
                    </form>
                </div>

                <?php if ($trainStatus): ?>
                    <div class="status-card">
                        <div class="status-header">
                            <h2>Train #<?php echo htmlspecialchars($trainNumber); ?></h2>
                            <?php 
                            $statusInfo = formatTrainStatus($trainStatus);
                            $statusClass = strtolower(str_replace(' ', '-', $statusInfo['status']));
                            ?>
                            <div class="status-badge <?php echo $statusClass; ?>">
                                <span><?php echo $statusInfo['icon']; ?></span>
                                <?php echo htmlspecialchars($statusInfo['status']); ?>
                            </div>
                        </div>
                        
                        <div class="train-info-grid">
                            <div class="info-item">
                                <div class="info-label">Train Name</div>
                                <div class="info-value"><?php echo htmlspecialchars($trainStatus['train']['train_name'] ?? 'N/A'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Current Status</div>
                                <div class="info-value"><?php echo htmlspecialchars($statusInfo['message']); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Source</div>
                                <div class="info-value"><?php echo htmlspecialchars($trainStatus['train']['source'] ?? 'N/A'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Destination</div>
                                <div class="info-value"><?php echo htmlspecialchars($trainStatus['train']['destination'] ?? 'N/A'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Departure</div>
                                <div class="info-value"><?php echo htmlspecialchars($trainStatus['train']['depart_time'] ?? 'N/A'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Arrival</div>
                                <div class="info-value"><?php echo htmlspecialchars($trainStatus['train']['arrival_time'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1.5rem; padding: 1rem; background: rgba(37, 99, 235, 0.1); border-radius: 8px;">
                            <div style="display: flex; align-items: center; gap: 0.5rem; color: var(--primary-color); font-weight: 600;">
                                <span class="live-indicator-pulse"></span>
                                Last updated: <?php echo date('H:i:s'); ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- PNR Status Tab -->
            <div id="pnr-status" class="tab-content">
                <div class="search-form">
                    <form method="post" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">PNR Number</label>
                                <input type="text" name="pnr_number" class="form-input" placeholder="Enter PNR Number" value="<?php echo htmlspecialchars($pnrNumber); ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-search"></i> Check PNR Status
                        </button>
                    </form>
                </div>

                <?php if ($pnrStatus): ?>
                    <div class="status-card">
                        <div class="status-header">
                            <h2>PNR #<?php echo htmlspecialchars($pnrNumber); ?></h2>
                            <div class="status-badge on-time">
                                <span>✅</span>
                                <?php echo htmlspecialchars($pnrStatus['chart_status'] ?? 'CONFIRMED'); ?>
                            </div>
                        </div>
                        
                        <?php if (isset($pnrStatus['pnr_data']) && !empty($pnrStatus['pnr_data'])): ?>
                            <?php foreach($pnrStatus['pnr_data'] as $passenger): ?>
                            <div class="train-info-grid">
                                <div class="info-item">
                                    <div class="info-label">Passenger Name</div>
                                    <div class="info-value"><?php echo htmlspecialchars($passenger['p_name']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Train</div>
                                    <div class="info-value"><?php echo htmlspecialchars($passenger['train_name']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Age</div>
                                    <div class="info-value"><?php echo htmlspecialchars($passenger['p_age']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Gender</div>
                                    <div class="info-value"><?php echo htmlspecialchars($passenger['p_gender']); ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Seat</div>
                                    <div class="info-value"><?php echo $passenger['seat_no'] ?: 'To be allocated'; ?></div>
                                </div>
                                <div class="info-item">
                                    <div class="info-label">Booking Status</div>
                                    <div class="info-value"><?php echo htmlspecialchars($passenger['status']); ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Trains Between Tab -->
            <div id="trains-between" class="tab-content">
                <div class="search-form">
                    <form method="post" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Source Station</label>
                                <select name="source" class="form-input" required>
                                    <option value="">Select Source</option>
                                    <?php while($station = $stations->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($station['source']); ?>" <?php echo ($source == $station['source']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($station['source']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Destination Station</label>
                                <select name="destination" class="form-input" required>
                                    <option value="">Select Destination</option>
                                    <?php 
                                    $stations->data_seek(0); // Reset pointer
                                    while($station = $stations->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo htmlspecialchars($station['source']); ?>" <?php echo ($destination == $station['source']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($station['source']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Travel Date</label>
                                <input type="date" name="date" class="form-input" value="<?php echo htmlspecialchars($date); ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-search"></i> Find Trains
                        </button>
                    </form>
                </div>

                <?php if ($trainsBetween && isset($trainsBetween['trains']) && !empty($trainsBetween['trains'])): ?>
                    <div class="train-list">
                        <?php foreach($trainsBetween['trains'] as $train): ?>
                        <div class="train-item">
                            <div class="train-header">
                                <div>
                                    <div class="train-name"><?php echo htmlspecialchars($train['train_name']); ?></div>
                                    <div class="train-number">#<?php echo htmlspecialchars($train['train_no']); ?></div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: var(--primary-color);">₹<?php echo number_format($train['fare']); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($train['class'] ?? 'ALL'); ?></div>
                                </div>
                            </div>
                            <div class="train-route">
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($train['source']); ?></span>
                                <span><i class="fas fa-arrow-right"></i></span>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($train['destination']); ?></span>
                            </div>
                            <div class="train-time">
                                <div>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($train['depart_time']); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);">Departure</div>
                                </div>
                                <div style="text-align: center;">
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);"><?php echo htmlspecialchars($train['duration']); ?></div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($train['arrival_time']); ?></div>
                                    <div style="font-size: 0.875rem; color: var(--text-secondary);">Arrival</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($trainsBetween): ?>
                    <div class="status-card">
                        <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                            <i class="fas fa-train" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                            <p>No trains found between <?php echo htmlspecialchars($source); ?> and <?php echo htmlspecialchars($destination); ?> on <?php echo date('d M Y', strtotime($date)); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        // Auto-refresh functionality
        let refreshInterval;
        
        function startAutoRefresh() {
            if (ENABLE_AUTO_REFRESH) {
                refreshInterval = setInterval(() => {
                    console.log('Auto-refreshing train status...');
                    // Add AJAX call to refresh current status
                    if (document.getElementById('train-status').classList.contains('active') && <?php echo $trainNumber ? 'true' : 'false'; ?>) {
                        // Refresh current train status
                        location.reload();
                    }
                }, REFRESH_INTERVAL * 1000);
            }
        }
        
        function stopAutoRefresh() {
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        }
        
        // Start auto-refresh when page loads
        window.addEventListener('load', startAutoRefresh);
        
        // Stop auto-refresh when page is hidden
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stopAutoRefresh();
            } else {
                startAutoRefresh();
            }
        });
    </script>
</body>
</html>
