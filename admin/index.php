<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];

// Total counts
$stmt = $db->query("SELECT COUNT(*) as count FROM projects");
$stats['projects'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM skills");
$stats['skills'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM certificates");
$stats['certificates'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM services");
$stats['services'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM messages WHERE status = 'unread'");
$stats['unread_messages'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'");
$stats['pending_appointments'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM subscribers WHERE is_active = 1");
$stats['subscribers'] = $stmt->fetch()['count'];

// Visitor analytics
$stmt = $db->query("SELECT COUNT(*) as count FROM visits_analytics WHERE visit_date = CURDATE()");
$stats['today_visits'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM visits_analytics WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$stats['week_visits'] = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM visits_analytics WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$stats['month_visits'] = $stmt->fetch()['count'];

// Recent messages
$stmt = $db->query("SELECT * FROM messages ORDER BY created_at DESC LIMIT 5");
$recent_messages = $stmt->fetchAll();

// Recent appointments
$stmt = $db->query("SELECT a.*, s.title as service_title FROM appointments a LEFT JOIN services s ON a.service_id = s.id ORDER BY a.created_at DESC LIMIT 5");
$recent_appointments = $stmt->fetchAll();

// Top projects
$stmt = $db->query("SELECT name, views FROM projects ORDER BY views DESC LIMIT 5");
$top_projects = $stmt->fetchAll();

// Daily visits for chart (last 30 days)
$stmt = $db->query("
    SELECT visit_date, COUNT(*) as count 
    FROM visits_analytics 
    WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY visit_date 
    ORDER BY visit_date
");
$daily_visits = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <h1 class="text-2xl font-semibold text-gray-900">Dashboard</h1>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <!-- Stats Grid -->
        <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Projects -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-folder text-3xl text-blue-600"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Projects</dt>
                                <dd class="text-3xl font-semibold text-gray-900"><?= $stats['projects'] ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-5 py-3">
                    <a href="projects.php" class="text-sm text-blue-600 hover:text-blue-900">View all</a>
                </div>
            </div>
            
            <!-- Skills -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-code text-3xl text-green-600"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Total Skills</dt>
                                <dd class="text-3xl font-semibold text-gray-900"><?= $stats['skills'] ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-5 py-3">
                    <a href="skills.php" class="text-sm text-green-600 hover:text-green-900">View all</a>
                </div>
            </div>
            
            <!-- Messages -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-envelope text-3xl text-yellow-600"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Unread Messages</dt>
                                <dd class="text-3xl font-semibold text-gray-900"><?= $stats['unread_messages'] ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-5 py-3">
                    <a href="messages.php" class="text-sm text-yellow-600 hover:text-yellow-900">View all</a>
                </div>
            </div>
            
            <!-- Appointments -->
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar text-3xl text-purple-600"></i>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">Pending Appointments</dt>
                                <dd class="text-3xl font-semibold text-gray-900"><?= $stats['pending_appointments'] ?></dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-5 py-3">
                    <a href="appointments.php" class="text-sm text-purple-600 hover:text-purple-900">View all</a>
                </div>
            </div>
        </div>
        
        <!-- Visitor Stats -->
        <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 overflow-hidden shadow rounded-lg">
                <div class="p-5 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium opacity-90">Today's Visits</p>
                            <p class="text-3xl font-bold"><?= $stats['today_visits'] ?></p>
                        </div>
                        <i class="fas fa-eye text-4xl opacity-50"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-gradient-to-r from-green-500 to-green-600 overflow-hidden shadow rounded-lg">
                <div class="p-5 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium opacity-90">This Week</p>
                            <p class="text-3xl font-bold"><?= $stats['week_visits'] ?></p>
                        </div>
                        <i class="fas fa-chart-line text-4xl opacity-50"></i>
                    </div>
                </div>
            </div>
            
            <div class="bg-gradient-to-r from-purple-500 to-purple-600 overflow-hidden shadow rounded-lg">
                <div class="p-5 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium opacity-90">This Month</p>
                            <p class="text-3xl font-bold"><?= $stats['month_visits'] ?></p>
                        </div>
                        <i class="fas fa-chart-bar text-4xl opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Tables -->
        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Visitor Chart -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Visitor Trend (Last 30 Days)</h3>
                <canvas id="visitorChart"></canvas>
            </div>
            
            <!-- Top Projects -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Top Viewed Projects</h3>
                <div class="space-y-3">
                    <?php foreach ($top_projects as $project): ?>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-700"><?= htmlspecialchars($project['name']) ?></span>
                            <span class="text-sm font-medium text-blue-600"><?= $project['views'] ?> views</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Recent Messages -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Recent Messages</h3>
                </div>
                <div class="divide-y divide-gray-200">
                    <?php foreach ($recent_messages as $msg): ?>
                        <div class="px-6 py-4 hover:bg-gray-50">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($msg['name']) ?></p>
                                    <p class="text-sm text-gray-500 truncate"><?= htmlspecialchars($msg['subject']) ?></p>
                                    <p class="text-xs text-gray-400 mt-1"><?= date('M d, Y H:i', strtotime($msg['created_at'])) ?></p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $msg['status'] === 'unread' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800' ?>">
                                    <?= ucfirst($msg['status']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="px-6 py-3 bg-gray-50">
                    <a href="messages.php" class="text-sm text-blue-600 hover:text-blue-900">View all messages →</a>
                </div>
            </div>
            
            <!-- Recent Appointments -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Recent Appointments</h3>
                </div>
                <div class="divide-y divide-gray-200">
                    <?php foreach ($recent_appointments as $apt): ?>
                        <div class="px-6 py-4 hover:bg-gray-50">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($apt['name']) ?></p>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($apt['service_title']) ?></p>
                                    <p class="text-xs text-gray-400 mt-1"><?= date('M d, Y', strtotime($apt['preferred_date'])) ?> at <?= date('H:i', strtotime($apt['preferred_time'])) ?></p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    <?php
                                    $statusColors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        'completed' => 'bg-blue-100 text-blue-800'
                                    ];
                                    echo $statusColors[$apt['status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>">
                                    <?= ucfirst($apt['status']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="px-6 py-3 bg-gray-50">
                    <a href="appointments.php" class="text-sm text-blue-600 hover:text-blue-900">View all appointments →</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Visitor Chart
const ctx = document.getElementById('visitorChart').getContext('2d');
const visitorChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($daily_visits, 'visit_date')) ?>,
        datasets: [{
            label: 'Visitors',
            data: <?= json_encode(array_column($daily_visits, 'count')) ?>,
            borderColor: 'rgb(59, 130, 246)',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
