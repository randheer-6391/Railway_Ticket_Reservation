<?php 
session_start();
include('DBConnection.php');

// Check if admin is logged in
if(!isset($_SESSION["admin_uname"])){
    header("location: ./Adminlogin.php?logout=1");
    exit();
}

// Get comprehensive admin statistics
function getAdminStats($conn) {
    $stats = [];
    
    // Basic counts
    $stats['users'] = $conn->query("select count(username) as count from user")->fetch_assoc()['count'];
    $stats['trains'] = $conn->query("select count(train_no) as count from train")->fetch_assoc()['count'];
    $stats['booked'] = $conn->query("select count(ticket_no) as count from ticket where status = 'booked'")->fetch_assoc()['count'];
    $stats['cancelled'] = $conn->query("select count(ticket_no) as count from ticket where status = 'cancelled'")->fetch_assoc()['count'];
    $stats['contact'] = $conn->query("select count(id) as count from contact")->fetch_assoc()['count'];
    
    // Revenue calculation (assuming fare represents revenue)
    $revenue_query = "SELECT SUM(s.fare) as total_revenue FROM ticket t JOIN station s ON t.station_no = s.station_no WHERE t.status = 'booked'";
    $stats['revenue'] = $conn->query($revenue_query)->fetch_assoc()['total_revenue'] ?? 0;
    
    // Today's bookings
    $today_bookings = "select count(ticket_no) as count from ticket where status = 'booked' and date = CURDATE()";
    $stats['today_bookings'] = $conn->query($today_bookings)->fetch_assoc()['count'];
    
    // This month's bookings
    $month_bookings = "select count(ticket_no) as count from ticket where status = 'booked' and MONTH(date) = MONTH(CURDATE()) and YEAR(date) = YEAR(CURDATE())";
    $stats['month_bookings'] = $conn->query($month_bookings)->fetch_assoc()['count'];
    
    // Most popular routes
    $popular_routes = "SELECT s.source, s.destination, COUNT(*) as bookings FROM ticket t JOIN station s ON t.station_no = s.station_no WHERE t.status = 'booked' GROUP BY s.source, s.destination ORDER BY bookings DESC LIMIT 5";
    $routes_result = $conn->query($popular_routes);
    $stats['popular_routes'] = [];
    while($row = $routes_result->fetch_assoc()) {
        $stats['popular_routes'][] = $row;
    }
    
    // Train utilization
    $train_utilization = "SELECT tr.train_name, COUNT(t.ticket_no) as bookings, tr.seat_avail FROM train tr LEFT JOIN ticket t ON tr.train_no = t.train_no AND t.status = 'booked' GROUP BY tr.train_no, tr.train_name, tr.seat_avail ORDER BY bookings DESC LIMIT 10";
    $util_result = $conn->query($train_utilization);
    $stats['train_utilization'] = [];
    while($row = $util_result->fetch_assoc()) {
        $row['utilization'] = $row['seat_avail'] > 0 ? round(($row['bookings'] / $row['seat_avail']) * 100, 1) : 0;
        $stats['train_utilization'][] = $row;
    }
    
    return $stats;
}

// Get recent admin activity
function getAdminActivity($conn) {
    $activities = [];
    
    // Recent bookings
    $sql = "SELECT t.ticket_no, t.date, u.first_name, u.username, tr.train_name, s.source, s.destination 
            FROM ticket t 
            JOIN user u ON t.username = u.username 
            JOIN train tr ON t.train_no = tr.train_no 
            JOIN station s ON t.station_no = s.station_no 
            ORDER BY t.date DESC 
            LIMIT 10";
    $result = $conn->query($sql);
    while($row = $result->fetch_assoc()) {
        $activities[] = [
            'type' => 'booking',
            'title' => 'New booking: ' . $row['train_name'],
            'details' => $row['source'] . ' to ' . $row['destination'],
            'user' => $row['first_name'] . ' (' . $row['username'] . ')',
            'time' => $row['date'],
            'ticket_no' => $row['ticket_no']
        ];
    }
    
    return $activities;
}

$stats = getAdminStats($conn);
$activities = getAdminActivity($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Indian Railways</title>
    <link rel="stylesheet" href="asset/css/modern-dashboard.css">
    <link rel="stylesheet" href="asset/font-awesome/css/all.min.css">
    <script src="asset/js/jquery-3.4.1.slim.min.js"></script>
    <style>
        .admin-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .revenue-card {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .revenue-card .stat-label,
        .revenue-card .stat-change {
            color: rgba(255, 255, 255, 0.8);
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .data-table th,
        .data-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .data-table th {
            background: var(--light-bg);
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .utilization-bar {
            width: 100%;
            height: 8px;
            background: var(--border-color);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .utilization-fill {
            height: 100%;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }
        
        .utilization-fill.high {
            background: var(--danger-color);
        }
        
        .utilization-fill.medium {
            background: var(--accent-color);
        }
        
        .utilization-fill.low {
            background: var(--secondary-color);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo">IR</div>
                <div class="sidebar-title">Admin Panel</div>
            </div>
            
            <nav>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="modern_admin_dashboard.php" class="nav-link active">
                            <span class="nav-icon"><i class="fas fa-tachometer-alt"></i></span>
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="admin_viewtrains.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-train"></i></span>
                            Manage Trains
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="admin_addtrains.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-plus"></i></span>
                            Add Train
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="admin_viewtickets.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-ticket-alt"></i></span>
                            View Tickets
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="admin_viewfeedbacks.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-comments"></i></span>
                            Feedbacks
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="index.php" class="nav-link">
                            <span class="nav-icon"><i class="fas fa-home"></i></span>
                            User Portal
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="Adminlogin.php?logout=1" class="nav-link">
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
                    <h1 class="page-title">Admin Dashboard</h1>
                    <div class="user-info">
                        <div class="user-details">
                            <div class="user-name">Administrator</div>
                            <div class="user-role">System Admin</div>
                        </div>
                        <div class="user-avatar" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <i class="fas fa-user-shield"></i>
                        </div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <span class="admin-badge">ADMIN ACCESS</span>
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
                            <div class="stat-label">Total Users</div>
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
                            <div class="stat-label">Active Trains</div>
                        </div>
                        <div class="stat-icon trains">
                            <i class="fas fa-train"></i>
                        </div>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        3 new trains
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

                <div class="stat-card revenue-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-value">₹<?php echo number_format($stats['revenue']); ?></div>
                            <div class="stat-label">Total Revenue</div>
                        </div>
                        <div class="stat-icon" style="background: rgba(255, 255, 255, 0.2); color: white;">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                    <div class="stat-change" style="background: rgba(255, 255, 255, 0.2); color: white;">
                        <i class="fas fa-arrow-up"></i>
                        18% from last month
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-value"><?php echo $stats['today_bookings']; ?></div>
                            <div class="stat-label">Today's Bookings</div>
                        </div>
                        <div class="stat-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i>
                        8% from yesterday
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Revenue Analytics</h3>
                        <div class="chart-options">
                            <button class="chart-option active">Week</button>
                            <button class="chart-option">Month</button>
                            <button class="chart-option">Year</button>
                        </div>
                    </div>
                    <div style="height: 300px; display: flex; align-items: center; justify-content: center; background: var(--light-bg); border-radius: 8px;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Booking Status</h3>
                    </div>
                    <div style="height: 300px; display: flex; align-items: center; justify-content: center; background: var(--light-bg); border-radius: 8px;">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Popular Routes -->
            <div class="chart-card" style="margin-bottom: 2rem;">
                <div class="chart-header">
                    <h3 class="chart-title">Most Popular Routes</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Route</th>
                            <th>Total Bookings</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($stats['popular_routes'] as $route): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($route['source'] . ' → ' . $route['destination']); ?></td>
                            <td><?php echo $route['bookings']; ?></td>
                            <td>
                                <div class="utilization-bar">
                                    <div class="utilization-fill high" style="width: <?php echo min(100, ($route['bookings'] / 10) * 100); ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Train Utilization -->
            <div class="chart-card" style="margin-bottom: 2rem;">
                <div class="chart-header">
                    <h3 class="chart-title">Train Utilization</h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Train Name</th>
                            <th>Bookings</th>
                            <th>Capacity</th>
                            <th>Utilization</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($stats['train_utilization'] as $train): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($train['train_name']); ?></td>
                            <td><?php echo $train['bookings']; ?></td>
                            <td><?php echo $train['seat_avail']; ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <div class="utilization-bar">
                                        <div class="utilization-fill <?php echo $train['utilization'] > 80 ? 'high' : ($train['utilization'] > 50 ? 'medium' : 'low'); ?>" style="width: <?php echo $train['utilization']; ?>%;"></div>
                                    </div>
                                    <span style="font-weight: 600; color: <?php echo $train['utilization'] > 80 ? 'var(--danger-color)' : ($train['utilization'] > 50 ? 'var(--accent-color)' : 'var(--secondary-color)'); ?>;">
                                        <?php echo $train['utilization']; ?>%
                                    </span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Recent Activity -->
            <div class="activity-card">
                <div class="chart-header">
                    <h3 class="chart-title">Recent Bookings</h3>
                </div>
                <ul class="activity-list">
                    <?php foreach($activities as $activity): ?>
                    <li class="activity-item">
                        <div class="activity-icon" style="background: rgba(37, 99, 235, 0.1); color: var(--primary-color);">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                            <div class="activity-time">
                                Ticket #<?php echo $activity['ticket_no']; ?> • 
                                <?php echo htmlspecialchars($activity['details']); ?> • 
                                by <?php echo htmlspecialchars($activity['user']); ?> • 
                                <?php echo date('M d, Y H:i', strtotime($activity['time'])); ?>
                            </div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="admin_addtrains.php" class="action-btn">
                    <div class="action-icon">➕</div>
                    <div>Add New Train</div>
                </a>
                <a href="admin_viewtickets.php" class="action-btn">
                    <div class="action-icon">🎫</div>
                    <div>Manage Tickets</div>
                </a>
                <a href="admin_viewfeedbacks.php" class="action-btn">
                    <div class="action-icon">💬</div>
                    <div>View Feedbacks</div>
                </a>
                <a href="admin_deletetrains.php" class="action-btn">
                    <div class="action-icon">🗑️</div>
                    <div>Remove Trains</div>
                </a>
            </div>
        </main>
    </div>

    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Revenue (₹)',
                    data: [45000, 52000, 48000, 61000, 58000, 72000, 69000],
                    backgroundColor: 'rgba(16, 185, 129, 0.8)',
                    borderColor: '#10b981',
                    borderWidth: 1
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
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: ['Booked', 'Cancelled', 'Available'],
                datasets: [{
                    data: [<?php echo $stats['booked']; ?>, <?php echo $stats['cancelled']; ?>, <?php echo $stats['trains'] * 50 - $stats['booked'] - $stats['cancelled']; ?>],
                    backgroundColor: [
                        '#10b981',
                        '#ef4444',
                        '#6b7280'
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

        // Auto-refresh admin dashboard every 30 seconds
        setInterval(() => {
            console.log('Refreshing admin dashboard...');
            // Add AJAX call to refresh data
        }, 30000);
    </script>
</body>
</html>
