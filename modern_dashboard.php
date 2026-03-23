<?php 
session_start();
include('DBConnection.php');

// Check if user is logged in
if (!isset($_SESSION["uname"])) {
    header("Location: login.php");
    exit();
}

// Get user information
$uname = $_SESSION['uname'];
$sql = "select * from user where username = '$uname'";
$result = $conn->query($sql);

if($result->num_rows > 0){
    while ($row = $result->fetch_assoc()) {
        $name = $row["first_name"]." ".$row["last_name"];
        $email = $row["email"];
    }
}

// Get dashboard statistics
function getDashboardStats($conn) {
    $stats = [];
    
    // Total users
    $sql = "select count(username) as count from user";
    $result = $conn->query($sql);
    $stats['users'] = $result->fetch_assoc()['count'];
    
    // Total trains
    $sql = "select count(train_no) as count from train";
    $result = $conn->query($sql);
    $stats['trains'] = $result->fetch_assoc()['count'];
    
    // Booked tickets
    $sql = "select count(ticket_no) as count from ticket where status = 'booked'";
    $result = $conn->query($sql);
    $stats['booked'] = $result->fetch_assoc()['count'];
    
    // Cancelled tickets
    $sql = "select count(ticket_no) as count from ticket where status = 'cancelled'";
    $result = $conn->query($sql);
    $stats['cancelled'] = $result->fetch_assoc()['count'];
    
    // Feedback messages
    $sql = "select count(id) as count from contact";
    $result = $conn->query($sql);
    $stats['feedback'] = $result->fetch_assoc()['count'];
    
    return $stats;
}

// Get recent activity
function getRecentActivity($conn) {
    $activities = [];
    
    // Recent bookings
    $sql = "SELECT t.ticket_no, t.date, u.first_name, tr.train_name 
            FROM ticket t 
            JOIN user u ON t.username = u.username 
            JOIN train tr ON t.train_no = tr.train_no 
            WHERE t.status = 'booked' 
            ORDER BY t.date DESC 
            LIMIT 5";
    $result = $conn->query($sql);
    while($row = $result->fetch_assoc()) {
        $activities[] = [
            'type' => 'booking',
            'title' => 'New booking: ' . $row['train_name'],
            'user' => $row['first_name'],
            'time' => $row['date'],
            'icon' => '🎫'
        ];
    }
    
    // Recent cancellations
    $sql = "SELECT t.ticket_no, t.date, u.first_name, tr.train_name 
            FROM ticket t 
            JOIN user u ON t.username = u.username 
            JOIN train tr ON t.train_no = tr.train_no 
            WHERE t.status = 'cancelled' 
            ORDER BY t.date DESC 
            LIMIT 3";
    $result = $conn->query($sql);
    while($row = $result->fetch_assoc()) {
        $activities[] = [
            'type' => 'cancellation',
            'title' => 'Ticket cancelled: ' . $row['train_name'],
            'user' => $row['first_name'],
            'time' => $row['date'],
            'icon' => '❌'
        ];
    }
    
    // Sort by date
    usort($activities, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    return array_slice($activities, 0, 5);
}

$stats = getDashboardStats($conn);
$activities = getRecentActivity($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modern Railway Dashboard</title>
    <link rel="stylesheet" href="asset/css/modern-dashboard.css">
    <link rel="stylesheet" href="asset/font-awesome/css/all.min.css">
    <script src="asset/js/jquery-3.4.1.slim.min.js"></script>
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
                        <a href="modern_dashboard.php" class="nav-link active">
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
                        <a href="contact-us.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-envelope"></i></span>
                            Contact Us
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="Adminlogin.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-user-shield"></i></span>
                            Admin Panel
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
                    <h1 class="page-title">Dashboard Overview</h1>
                    <div class="user-info">
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($name); ?></div>
                            <div class="user-role">Passenger</div>
                        </div>
                        <div class="user-avatar"><?php echo strtoupper(substr($name, 0, 1)); ?></div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <span style="color: var(--text-secondary);">Welcome back!</span>
                    <div class="live-indicator">
                        <span class="live-dot"></span>
                        Live System
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-value"><?php echo $stats['users']; ?></div>
                            <div class="stat-label">Registered Users</div>
                        </div>
                        <div class="stat-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        12% from last month
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-value"><?php echo $stats['trains']; ?></div>
                            <div class="stat-label">Available Trains</div>
                        </div>
                        <div class="stat-icon trains">
                            <i class="fas fa-train"></i>
                        </div>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        8% from last month
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-value"><?php echo $stats['booked']; ?></div>
                            <div class="stat-label">Booked Tickets</div>
                        </div>
                        <div class="stat-icon booked">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        23% from last month
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-value"><?php echo $stats['cancelled']; ?></div>
                            <div class="stat-label">Cancelled Tickets</div>
                        </div>
                        <div class="stat-icon cancelled">
                            <i class="fas fa-times-circle"></i>
                        </div>
                    </div>
                    <div class="stat-change negative">
                        <i class="fas fa-arrow-down"></i>
                        5% from last month
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-value"><?php echo $stats['feedback']; ?></div>
                            <div class="stat-label">Feedback Messages</div>
                        </div>
                        <div class="stat-icon feedback">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        18% from last month
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Booking Trends</h3>
                        <div class="chart-options">
                            <button class="chart-option active">Week</button>
                            <button class="chart-option">Month</button>
                            <button class="chart-option">Year</button>
                        </div>
                    </div>
                    <div style="height: 300px; display: flex; align-items: center; justify-content: center; background: var(--light-bg); border-radius: 8px;">
                        <canvas id="bookingChart" style="max-width: 100%; max-height: 100%;"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Train Categories</h3>
                    </div>
                    <div style="height: 300px; display: flex; align-items: center; justify-content: center; background: var(--light-bg); border-radius: 8px;">
                        <canvas id="categoryChart" style="max-width: 100%; max-height: 100%;"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="activity-card">
                <div class="chart-header">
                    <h3 class="chart-title">Recent Activity</h3>
                </div>
                <ul class="activity-list">
                    <?php foreach($activities as $activity): ?>
                    <li class="activity-item">
                        <div class="activity-icon" style="background: <?php echo $activity['type'] == 'booking' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)'; ?>; color: <?php echo $activity['type'] == 'booking' ? 'var(--secondary-color)' : 'var(--danger-color)'; ?>;">
                            <?php echo $activity['icon']; ?>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                            <div class="activity-time">by <?php echo htmlspecialchars($activity['user']); ?> • <?php echo date('M d, Y', strtotime($activity['time'])); ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="train_list.php" class="action-btn">
                    <div class="action-icon">🚂</div>
                    <div>Book New Ticket</div>
                </a>
                <a href="pnrstatus.php" class="action-btn">
                    <div class="action-icon">🔍</div>
                    <div>Check PNR Status</div>
                </a>
                <a href="trainschedule.php" class="action-btn">
                    <div class="action-icon">📅</div>
                    <div>View Schedule</div>
                </a>
                <a href="contact-us.php" class="action-btn">
                    <div class="action-icon">💬</div>
                    <div>Contact Support</div>
                </a>
            </div>
        </main>
    </div>

    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // Booking Trends Chart
        const bookingCtx = document.getElementById('bookingChart').getContext('2d');
        new Chart(bookingCtx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Bookings',
                    data: [12, 19, 15, 25, 22, 30, 28],
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Train Categories Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: ['Express', 'Superfast', 'Passenger', 'Shatabdi'],
                datasets: [{
                    data: [35, 25, 30, 10],
                    backgroundColor: [
                        '#2563eb',
                        '#10b981',
                        '#f59e0b',
                        '#ef4444'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Chart option switching
        document.querySelectorAll('.chart-option').forEach(button => {
            button.addEventListener('click', function() {
                document.querySelectorAll('.chart-option').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                // Here you would typically update the chart data based on the selected period
            });
        });

        // Auto-refresh dashboard data every 30 seconds
        setInterval(() => {
            // Add live data refresh logic here
            console.log('Refreshing dashboard data...');
        }, 30000);
    </script>
</body>
</html>
