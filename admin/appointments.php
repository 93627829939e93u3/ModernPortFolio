<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $id = (int)$_POST['id'];
        $status = sanitize($_POST['status']);
        $admin_notes = sanitize($_POST['admin_notes']);
        
        // Valid statuses
        $valid_statuses = ['pending', 'approved', 'rejected', 'completed', 'cancelled'];
        if (!in_array($status, $valid_statuses)) {
            $error = 'Invalid status';
        } else {
            // Get appointment details
            $stmt = $db->prepare("SELECT a.*, s.title as service_title FROM appointments a LEFT JOIN services s ON a.service_id = s.id WHERE a.id = ?");
            $stmt->execute([$id]);
            $appointment = $stmt->fetch();
            
            if ($appointment) {
                // Update appointment
                $stmt = $db->prepare("UPDATE appointments SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$status, $admin_notes, $id]);
                
                // Send email notification
                if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
                    require_once __DIR__ . '/../includes/Email.php';
                    $emailService = new Email();
                    
                    $appointment['status'] = $status;
                    $appointment['admin_notes'] = $admin_notes;
                    
                    $emailService->sendAppointmentUpdate($appointment, $status);
                }
                
                $success = 'Appointment status updated successfully!';
            } else {
                $error = 'Appointment not found';
            }
        }
    }
    
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$id]);
        $success = 'Appointment deleted successfully';
    }
}

// Get filter and search
$filter = $_GET['filter'] ?? 'all';
$search = sanitize($_GET['search'] ?? '');
$page = (int)($_GET['page'] ?? 1);
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Build query
$where = "1=1";
$params = [];

if ($filter !== 'all') {
    $where .= " AND status = ?";
    $params[] = $filter;
}

if (!empty($search)) {
    $where .= " AND (name LIKE ? OR email LIKE ? OR tracking_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Get total count
$stmt = $db->prepare("SELECT COUNT(*) as count FROM appointments WHERE $where");
$stmt->execute($params);
$total = $stmt->fetch()['count'];
$total_pages = ceil($total / ITEMS_PER_PAGE);

// Get appointments
$stmt = $db->prepare("SELECT a.*, s.title as service_title FROM appointments a LEFT JOIN services s ON a.service_id = s.id WHERE $where ORDER BY a.created_at DESC LIMIT ? OFFSET ?");
$params[] = ITEMS_PER_PAGE;
$params[] = $offset;
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Get status counts
$stmt = $db->query("SELECT status, COUNT(*) as count FROM appointments GROUP BY status");
$status_counts = [];
foreach ($stmt->fetchAll() as $row) {
    $status_counts[$row['status']] = $row['count'];
}

include 'includes/header.php';
?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 md:px-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">Appointments</h1>
            <div class="text-sm text-gray-500">
                Total: <strong><?= $total ?></strong>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success): ?>
            <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Filter Tabs -->
        <div class="mb-6 flex flex-wrap gap-2 border-b border-gray-200">
            <a href="?filter=all" class="px-4 py-2 font-medium <?= $filter === 'all' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700' ?>">
                All (<?= $total ?>)
            </a>
            <a href="?filter=pending" class="px-4 py-2 font-medium <?= $filter === 'pending' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700' ?>">
                Pending (<?= $status_counts['pending'] ?? 0 ?>)
            </a>
            <a href="?filter=approved" class="px-4 py-2 font-medium <?= $filter === 'approved' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700' ?>">
                Approved (<?= $status_counts['approved'] ?? 0 ?>)
            </a>
            <a href="?filter=completed" class="px-4 py-2 font-medium <?= $filter === 'completed' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700' ?>">
                Completed (<?= $status_counts['completed'] ?? 0 ?>)
            </a>
            <a href="?filter=rejected" class="px-4 py-2 font-medium <?= $filter === 'rejected' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-gray-500 hover:text-gray-700' ?>">
                Rejected (<?= $status_counts['rejected'] ?? 0 ?>)
            </a>
        </div>

        <!-- Search Bar -->
        <div class="mb-6">
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <input type="text" name="search" placeholder="Search by name, email or tracking ID..." value="<?= htmlspecialchars($search) ?>" 
                       class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>
        </div>

        <!-- Appointments Table -->
        <?php if (empty($appointments)): ?>
            <div class="text-center py-12 bg-gray-50 rounded-lg border border-gray-200">
                <i class="fas fa-inbox text-4xl text-gray-400 mb-4"></i>
                <p class="text-gray-500">No appointments found</p>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Tracking ID</th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Name</th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Email</th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Service</th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Date & Time</th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Status</th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $apt): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm">
                                    <a href="#" onclick="viewAppointment(<?= $apt['id'] ?>)" class="text-blue-600 hover:underline font-mono">
                                        <?= htmlspecialchars($apt['tracking_id']) ?>
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-sm"><?= htmlspecialchars($apt['name']) ?></td>
                                <td class="px-6 py-4 text-sm"><a href="mailto:<?= htmlspecialchars($apt['email']) ?>" class="text-blue-600 hover:underline"><?= htmlspecialchars($apt['email']) ?></a></td>
                                <td class="px-6 py-4 text-sm"><?= htmlspecialchars($apt['service_title'] ?? 'N/A') ?></td>
                                <td class="px-6 py-4 text-sm">
                                    <div><?= date('M d, Y', strtotime($apt['preferred_date'])) ?></div>
                                    <div class="text-gray-500"><?= date('H:i A', strtotime($apt['preferred_time'])) ?></div>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <?php
                                    $status_colors = [
                                        'pending' => 'yellow',
                                        'approved' => 'green',
                                        'rejected' => 'red',
                                        'completed' => 'blue',
                                        'cancelled' => 'gray'
                                    ];
                                    $color = $status_colors[$apt['status']] ?? 'gray';
                                    ?>
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-<?= $color ?>-100 text-<?= $color ?>-800">
                                        <?= ucfirst($apt['status']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm space-x-2">
                                    <button onclick="editAppointment(<?= $apt['id'] ?>)" class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form action="" method="POST" class="inline" onsubmit="return confirm('Delete this appointment?')">
                                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $apt['id'] ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-800">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="mt-6 flex justify-center gap-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&filter=<?= htmlspecialchars($filter) ?>&search=<?= htmlspecialchars($search) ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="px-4 py-2 bg-blue-600 text-white rounded-lg"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&filter=<?= htmlspecialchars($filter) ?>&search=<?= htmlspecialchars($search) ?>" 
                               class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&filter=<?= htmlspecialchars($filter) ?>&search=<?= htmlspecialchars($search) ?>" 
                           class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Modal for editing appointment -->
<div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center overflow-y-auto">
    <div class="bg-white rounded-lg p-6 max-w-3xl w-full mx-4 my-8">
        <h2 class="text-2xl font-bold mb-6">Appointment Details & Update</h2>
        <form id="editForm" method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" id="editId">
            
            <!-- Contact Information Section -->
            <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-blue-900 mb-4">
                    <i class="fas fa-user-circle mr-2"></i>User Contact Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-white p-3 rounded border border-blue-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Name</label>
                        <p id="detailName" class="text-lg font-semibold text-gray-900"></p>
                    </div>
                    <div class="bg-white p-3 rounded border border-blue-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Email</label>
                        <p id="detailEmail" class="text-lg font-semibold text-gray-900">
                            <a id="emailLink" href="#" class="text-blue-600 hover:underline"></a>
                        </p>
                    </div>
                    <div class="bg-white p-3 rounded border border-blue-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Phone</label>
                        <p id="detailPhone" class="text-lg font-semibold text-gray-900">
                            <a id="phoneLink" href="#" class="text-blue-600 hover:underline"></a>
                        </p>
                    </div>
                    <div class="bg-white p-3 rounded border border-blue-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Contact Method</label>
                        <p id="detailContactMethod" class="text-lg font-semibold text-gray-900"></p>
                    </div>
                </div>
            </div>
            
            <!-- Appointment Details Section -->
            <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-green-900 mb-4">
                    <i class="fas fa-calendar-alt mr-2"></i>Appointment Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-white p-3 rounded border border-green-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Tracking ID</label>
                        <p id="detailTrackingId" class="text-lg font-mono font-semibold text-gray-900"></p>
                    </div>
                    <div class="bg-white p-3 rounded border border-green-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Service</label>
                        <p id="detailService" class="text-lg font-semibold text-gray-900"></p>
                    </div>
                    <div class="bg-white p-3 rounded border border-green-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Preferred Date</label>
                        <p id="detailDate" class="text-lg font-semibold text-gray-900"></p>
                    </div>
                    <div class="bg-white p-3 rounded border border-green-100">
                        <label class="text-xs font-semibold text-gray-500 uppercase">Preferred Time</label>
                        <p id="detailTime" class="text-lg font-semibold text-gray-900"></p>
                    </div>
                </div>
                <div class="mt-4 bg-white p-3 rounded border border-green-100">
                    <label class="text-xs font-semibold text-gray-500 uppercase">Description</label>
                    <p id="detailDescription" class="text-gray-700 mt-2"></p>
                </div>
            </div>
            
            <!-- Status & Notes Section -->
            <div class="space-y-4 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Update Status</label>
                    <select name="status" id="editStatus" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Admin Notes (will be emailed to user)</label>
                    <textarea name="admin_notes" id="editNotes" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500" placeholder="Add any notes about this appointment..."></textarea>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    Update Appointment & Notify User
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function editAppointment(id) {
    // Get appointment data
    fetch(`/ModernPortFolio/admin/api/appointment.php?id=${id}`)
        .then(r => r.json())
        .then(apt => {
            // Set form values
            document.getElementById('editId').value = apt.id;
            document.getElementById('editStatus').value = apt.status;
            document.getElementById('editNotes').value = apt.admin_notes || '';
            
            // Populate contact information
            document.getElementById('detailName').textContent = apt.name;
            
            const emailLink = document.getElementById('emailLink');
            emailLink.textContent = apt.email;
            emailLink.href = `mailto:${apt.email}`;
            
            const phone = apt.phone || 'N/A';
            if (phone !== 'N/A') {
                const phoneLink = document.getElementById('phoneLink');
                phoneLink.textContent = phone;
                phoneLink.href = `tel:${phone}`;
            } else {
                document.getElementById('detailPhone').textContent = 'N/A';
            }
            
            document.getElementById('detailContactMethod').textContent = apt.contact_method ? apt.contact_method.charAt(0).toUpperCase() + apt.contact_method.slice(1) : 'Email';
            
            // Populate appointment information
            document.getElementById('detailTrackingId').textContent = apt.tracking_id;
            document.getElementById('detailService').textContent = apt.service_title;
            document.getElementById('detailDate').textContent = new Date(apt.preferred_date).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'});
            document.getElementById('detailTime').textContent = apt.preferred_time;
            document.getElementById('detailDescription').textContent = apt.description || 'No description provided';
            
            // Show modal
            document.getElementById('editModal').classList.remove('hidden');
        })
        .catch(err => {
            alert('Error loading appointment details: ' + err);
            console.error(err);
        });
}

function closeModal() {
    document.getElementById('editModal').classList.add('hidden');
}

function viewAppointment(id) {
    editAppointment(id);
}
</script>

<?php include 'includes/footer.php'; ?>
