<?php
    session_start();
require_once 'includes/db.php';
require_once 'includes/notifications.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Initialize variables with default values
$lost_count = 0;
$found_count = 0;
$recent_lost = [];
$recent_found = [];
$unread_notifications = 0;
$recent_notifications = [];
$error = null;

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $item_id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
        $item_type = filter_input(INPUT_POST, 'item_type', FILTER_SANITIZE_STRING);
        $new_status = filter_input(INPUT_POST, 'new_status', FILTER_SANITIZE_STRING);
        
        if (!$item_id || !in_array($item_type, ['lost', 'found']) || 
            !in_array($new_status, ['pending', 'claimed', 'resolved', 'closed'])) {
            throw new Exception("Invalid parameters for status update");
        }

        $table = $item_type === 'lost' ? 'lost' : 'found';
        $stmt = $conn->prepare("UPDATE $table SET status = :status WHERE id = :id AND user_id = :user_id");
        if ($stmt->execute([
            ':status' => $new_status,
            ':id' => $item_id,
            ':user_id' => $user_id
        ])) {
            $_SESSION['success'] = "Item status updated successfully";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        error_log("Status update error: " . $e->getMessage());
    }
    
    // Prevent form resubmission
    header("Location: dashboard.php");
    exit();
}

// Debug function
function debug_to_console($data, $label = '') {
    error_log($label . print_r($data, true));
}

// Get user's statistics
try {
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Count lost items
    $stmt = $conn->prepare("SELECT COUNT(*) as lost_count FROM lost WHERE user_id = :user_id");
    $stmt->execute([':user_id' => $user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $lost_count = $result ? intval($result['lost_count']) : 0;

    // Count found items with detailed error checking
    $found_count_query = "SELECT COUNT(*) as found_count FROM found WHERE user_id = :user_id";
    debug_to_console($found_count_query, "Found count query: ");
    
    $stmt = $conn->prepare($found_count_query);
    if (!$stmt->execute([':user_id' => $user_id])) {
        error_log("Failed to execute found count query: " . print_r($stmt->errorInfo(), true));
        $found_count = 0;
    } else {
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $found_count = $result ? intval($result['found_count']) : 0;
        debug_to_console($result, "Found count result: ");
    }

    // Get recent found items with improved query and error handling
    $recent_found_query = "
        SELECT 
            f.id,
            f.name,
            f.category,
            f.status,
            f.date_found as date,
            f.description,
            f.location,
            'found' as type
        FROM found f
        WHERE f.user_id = :user_id 
        ORDER BY f.date DESC, f.time DESC 
        LIMIT 5
    ";
    debug_to_console($recent_found_query, "Recent found query: ");

    $stmt = $conn->prepare($recent_found_query);
    if (!$stmt->execute([':user_id' => $user_id])) {
        error_log("Failed to execute recent found items query: " . print_r($stmt->errorInfo(), true));
        $recent_found = [];
    } else {
        $recent_found = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        debug_to_console($recent_found, "Recent found results: ");
    }

    // Get recent lost items
    $recent_lost_query = "
        SELECT 
            l.id,
            l.name,
            l.category,
            l.status,
            l.lostdate as date,
            l.description,
            l.lastseen as location,
            'lost' as type
        FROM lost l
        WHERE l.user_id = :user_id 
        ORDER BY l.date DESC, l.time DESC 
        LIMIT 5
    ";
    
    $stmt = $conn->prepare($recent_lost_query);
    if (!$stmt->execute([':user_id' => $user_id])) {
        error_log("Failed to execute recent lost items query: " . print_r($stmt->errorInfo(), true));
        $recent_lost = [];
    } else {
        $recent_lost = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // Add debug information to the page
    $debug_info = [
        'found_count' => $found_count,
        'recent_found_count' => count($recent_found),
        'recent_found' => $recent_found,
        'user_id' => $user_id
    ];
    debug_to_console($debug_info, "Debug information: ");

    // Get unread notifications count
    $unread_notifications = getUnreadNotificationsCount($conn, $user_id) ?: 0;

    // Get recent notifications
    $recent_notifications = getUserNotifications($conn, $user_id, 5) ?: [];

} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $error = "An error occurred while loading the dashboard.";
    debug_to_console($e->getMessage(), "Database Error: ");
}

// Debug output
error_log("Debug - Found count: " . $found_count);
error_log("Debug - Recent found items: " . print_r($recent_found, true));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- =========================
         MODERN DESIGN STYLES
         (No PHP logic changed)
         ========================= -->
    <style>
        :root{
            --primary-color: #1a73e8;      /* match header accent */
            --primary-dark: #1557b0;
            --accent: #ff6b6b;
            --background: #f6f8fb;
            --card-bg: #ffffff;
            --muted: #6b7280;
            --border: #e6e9ef;
            --success: #10b981;
            --danger: #ef4444;
            --glass: rgba(255,255,255,0.6);
        }

        /* Base */
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--background);
            color: #0f172a;
            font-family: 'Inter', system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            font-size: 14px;
            line-height: 1.4;
        }

        a { color: var(--primary-color); text-decoration: none; }
        a:hover { text-decoration: underline; }

        .container {
            max-width: 1180px;
        }

        /* Top welcome */
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.75rem;
        }
        .welcome-section h2 {
            font-size: 1.5rem;
            margin: 0;
            color: #0b1220;
            font-weight: 700;
        }
        .welcome-actions .btn {
            border-radius: 10px;
            padding: 0.6rem 0.95rem;
            font-weight: 600;
            box-shadow: 0 6px 18px rgba(26,115,232,0.08);
        }
        .welcome-actions .btn i { margin-right: .5rem; }

        /* Stats row */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .stat-card {
            background: linear-gradient(180deg, rgba(255,255,255,0.9), var(--card-bg));
            border-radius: 14px;
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid var(--border);
            transition: transform .18s ease, box-shadow .18s ease;
            box-shadow: 0 6px 18px rgba(15,23,42,0.04);
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(15,23,42,0.07);
        }
        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: rgba(26,115,232,0.08);
            color: var(--primary-color);
            font-size: 1.35rem;
        }
        .stat-body { flex: 1; }
        .stat-value { font-size: 1.8rem; font-weight: 800; color: #0b1220; margin-bottom: .2rem; }
        .stat-label { font-size: .82rem; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .6px; }

        /* Main layout */
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 360px;
            gap: 1rem;
            align-items: start;
        }

        /* Card wrapper */
        .card {
            background: var(--card-bg);
            border-radius: 14px;
            padding: 0;
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(15,23,42,0.03);
        }
        .card .card-header {
            padding: 1rem 1.2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: transparent;
            border-bottom: 1px solid var(--border);
        }
        .card .card-body { padding: 1rem; }

        /* Recent items tabs (cleaner) */
        .tabs {
            display: flex;
            gap: .5rem;
        }
        .tabs button {
            background: transparent;
            border: none;
            padding: .5rem .75rem;
            border-radius: 10px;
            cursor: pointer;
            color: var(--muted);
            font-weight: 600;
        }
        .tabs button.active {
            color: #ffffff;
            background: var(--primary-color);
            box-shadow: 0 6px 18px rgba(26,115,232,0.12);
        }

        /* Tables */
        .table-wrapper {
            padding: 0.8rem 1rem 1rem 1rem;
        }
        table.table {
            width: 100%;
            border-collapse: collapse;
            background: transparent;
        }
        table.table thead th {
            text-align: left;
            font-size: 0.78rem;
            color: var(--muted);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .6px;
            padding: .75rem .75rem;
            border-bottom: none;
        }
        table.table tbody tr {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 6px 18px rgba(3,10,24,0.03);
            margin-bottom: .6rem;
            display: table-row;
        }
        table.table tbody td {
            padding: .9rem .8rem;
            vertical-align: middle;
            border-top: 1px solid rgba(0,0,0,0.02);
            font-size: .95rem;
            color: #0b1220;
        }
        table.table tbody td small { display: block; color: var(--muted); font-size: .82rem; margin-top: .4rem; }
#tab-found,
.table button {
    position: relative;
    z-index: 10;
    cursor: pointer;
}
#tab-found,
.table button {
    background: var(--primary-color);
    color: #ffffff;
    border: none;
    padding: 8px 18px;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    transition: background .2s, transform .15s;
}

#tab-found:hover,
.table button:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
}

#tab-found:active,
.table button:active {
    transform: translateY(0);
}
.table tbody tr {
    position: relative;
    z-index: 1;
}

.table td {
    position: relative;
    z-index: 2;
}

        /* status badge */
        .status-badge {
            padding: .45rem .7rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: .82rem;
            display: inline-block;
        }
        .status-pending { background: #fff7ed; color: #c85f00; }
        .status-claimed { background: #e8f0ff; color: var(--primary-color); }
        .status-resolved { background: #eefaf1; color: var(--success); }
        .status-closed { background: #f3f4f6; color: #64748b; }

        /* actions dropdown inside table */
        .action-dropdown .dropdown-menu {
            min-width: 220px;
            border-radius: 10px;
            padding: .4rem;
            box-shadow: 0 10px 30px rgba(2,6,23,0.08);
        }
        .action-dropdown .form-select.form-select-sm {
            font-size: .85rem;
            border-radius: 8px;
        }
        .action-dropdown .btn-sm { border-radius: 8px; }

        /* Notifications panel */
        .notification-list {
            max-height: 340px;
            overflow: auto;
            padding: 0.6rem;
        }
        .notification-item {
            padding: .9rem;
            border-radius: 10px;
            display: flex;
            gap: .75rem;
            align-items: center;
            justify-content: space-between;
            border: 1px solid transparent;
        }
        .notification-item.unread {
            background: rgba(26,115,232,0.06);
            border-left: 4px solid var(--primary-color);
        }
        .notification-item p { margin: 0; font-size: .95rem; color: #0b1220; }
        .notification-item small { color: var(--muted); font-size: .82rem; }

        /* quick actions */
        .quick-actions .btn {
            width: 100%;
            text-align: left;
            background: #fff;
            border-radius: 10px;
            border: 1px solid var(--border);
            padding: .85rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .6rem;
            margin-bottom: .6rem;
            font-weight: 700;
            color: #0b1220;
        }
        .quick-actions .btn i { font-size: 1.05rem; color: var(--muted); }

        /* alerts */
        .alert {
            border-radius: 12px;
            padding: .85rem 1rem;
        }

        /* responsive */
        @media (max-width: 992px) {
            .main-grid { grid-template-columns: 1fr; }
            .stats-row { grid-template-columns: 1fr; }
            .container { padding: 0 1rem; }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container py-4">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                echo htmlspecialchars($_SESSION['success']);
                unset($_SESSION['success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                echo htmlspecialchars($_SESSION['error']);
                unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="welcome-section">
            <div>
                <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                <p style="margin:6px 0 0; color:var(--muted); font-size:.95rem;">
                    Overview of your recent lost & found activity
                </p>
            </div>
            <div class="welcome-actions d-flex">
                <a href="report_lost.php" class="btn btn-primary me-2" style="background:var(--primary-color); border-color:var(--primary-color);">
                    <i class="fas fa-plus"></i> Report Lost Item
                </a>
                <a href="report_found.php" class="btn btn-outline-success" style="background:transparent; border:1px solid var(--primary-color); color:var(--primary-color);">
                    <i class="fas fa-plus"></i> Report Found Item
                </a>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div class="stat-body">
                    <div class="stat-value"><?php echo $lost_count; ?></div>
                    <div class="stat-label">Lost Items</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(16,185,129,0.08); color:var(--success);">
                    <i class="fas fa-hand-holding"></i>
                </div>
                <div class="stat-body">
                    <div class="stat-value"><?php echo $found_count; ?></div>
                    <div class="stat-label">Found Items</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(26,115,232,0.08); color:var(--primary-color);">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-body">
                    <div class="stat-value"><?php echo $unread_notifications; ?></div>
                    <div class="stat-label">Unread Notifications</div>
                </div>
            </div>
        </div>

        <div class="main-grid">
            <!-- Left: Recent Items -->
            <div>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 style="margin:0; font-weight:700;">Recent Items</h5>
                          <div class="btn-group tabs" role="tablist" aria-label="Recent items tabs">
                          <button type="button" class="btn btn-outline-secondary active" data-bs-toggle="list" data-bs-target="#lost-items">
                                Lost Items
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="list" data-bs-target="#found-items">
                                Found Items
                            </button>
                      
                        
                        </div>
                    </div>

                    <div class="card-body">
                        <div id="lost-section" class="table-wrapper">
                            <?php if (empty($recent_lost)): ?>
                                <div class="text-center py-5" style="color:var(--muted);">
                                    <i class="fas fa-search mb-3" style="font-size: 2rem;"></i>
                                    <p>No lost items reported yet</p>
                                </div>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Category</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th style="width:1px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_lost as $item): ?>
                                            <tr>
                                                <td>
                                                    <div style="font-weight:700;"><?php echo htmlspecialchars($item['name']); ?></div>
                                                    <?php if (!empty($item['description'])): ?>
                                                        <small><?php echo htmlspecialchars(substr($item['description'],0,80)) . (strlen($item['description'])>80 ? '...' : ''); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($item['category']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($item['date'])); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $item['status']; ?>">
                                                        <?php echo ucfirst($item['status']); ?>
                                                    </span>
                                                </td>
                                                <td style="text-align:right;">
                                                    <div class="dropdown action-dropdown">
                                                        <button class="btn btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background:transparent; border:none;">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end p-3">
                                                            <li>
                                                                <form action="" method="POST" class="px-0 py-0">
                                                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                                                    <input type="hidden" name="item_type" value="<?php echo $item['type']; ?>">
                                                                    <select name="new_status" class="form-select form-select-sm mb-2" required>
                                                                        <option value="">Select Status</option>
                                                                        <option value="pending">Pending</option>
                                                                        <option value="claimed">Claimed</option>
                                                                        <option value="resolved">Resolved</option>
                                                                        <option value="closed">Closed</option>
                                                                    </select>
                                                                    <button type="submit" name="update_status" class="btn btn-sm btn-primary w-100" style="background:var(--primary-color); border-color:var(--primary-color);">Update</button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>

                        <div id="found-section" class="table-wrapper" style="display:none;">
                            <?php if ($found_count > 0 && empty($recent_found)): ?>
                                <div class="alert alert-warning m-3">
                                    <h6>Debug Information:</h6>
                                    <p>Found Count: <?php echo $found_count; ?></p>
                                    <p>Recent Found Items Count: <?php echo count($recent_found); ?></p>
                                    <p>User ID: <?php echo $user_id; ?></p>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($recent_found)): ?>
                                <div class="text-center py-5" style="color:var(--muted);">
                                    <i class="fas fa-hand-holding mb-3" style="font-size: 2rem;"></i>
                                    <p class="text-muted">
                                        <?php if ($found_count > 0): ?>
                                            There seems to be an issue loading your found items.
                                        <?php else: ?>
                                            No found items reported yet.
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Category</th>
                                            <th>Date</th>
                                            <th>Location</th>
                                            <th>Status</th>
                                            <th style="width:1px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_found as $item): ?>
                                            <tr>
                                                <td>
                                                    <div style="font-weight:700;"><?php echo htmlspecialchars($item['name'] ?? 'N/A'); ?></div>
                                                    <?php if (!empty($item['description'])): ?>
                                                        <small><?php echo htmlspecialchars(substr($item['description'], 0, 50)) . (strlen($item['description']) > 50 ? '...' : ''); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($item['category'] ?? 'N/A'); ?></td>
                                                <td><?php echo isset($item['date']) ? date('M j, Y', strtotime($item['date'])) : 'N/A'; ?></td>
                                                <td><?php echo htmlspecialchars($item['location'] ?? 'N/A'); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo htmlspecialchars($item['status'] ?? 'pending'); ?>">
                                                        <?php echo ucfirst($item['status'] ?? 'pending'); ?>
                                                    </span>
                                                </td>
                                                <td style="text-align:right;">
                                                    <div class="dropdown action-dropdown">
                                                        <button class="btn btn-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background:transparent; border:none;">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end p-3">
                                                            <li>
                                                                <form action="" method="POST" class="px-0 py-0">
                                                                    <input type="hidden" name="item_id" value="<?php echo $item['id'] ?? ''; ?>">
                                                                    <input type="hidden" name="item_type" value="found">
                                                                    <select name="new_status" class="form-select form-select-sm mb-2" required>
                                                                        <option value="">Select Status</option>
                                                                        <option value="pending" <?php echo ($item['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                                        <option value="claimed" <?php echo ($item['status'] ?? '') === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                                                                        <option value="resolved" <?php echo ($item['status'] ?? '') === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                                        <option value="closed" <?php echo ($item['status'] ?? '') === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                                                    </select>
                                                                    <button type="submit" name="update_status" class="btn btn-sm btn-primary w-100" style="background:var(--primary-color); border-color:var(--primary-color);">Update Status</button>
                                                                </form>
                                                            </li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <a href="view_item.php?type=found&id=<?php echo $item['id']; ?>" class="dropdown-item">
                                                                    <i class="fas fa-eye me-2"></i> View Details
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Optional: Additional quick summary card -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 style="margin:0; font-weight:700;">Summary</h5>
                        <small style="color:var(--muted);">Recent activity & quick overview</small>
                    </div>
                    <div class="card-body">
                        <div style="display:flex; gap:1rem; flex-wrap:wrap;">
                            <div style="flex:1; min-width:140px; padding:.8rem; border-radius:10px; background:#fff; border:1px solid var(--border);">
                                <div style="font-size:1.15rem; font-weight:800;"><?php echo $lost_count; ?></div>
                                <div style="color:var(--muted); font-weight:700; font-size:.85rem;">Total Lost</div>
                            </div>
                            <div style="flex:1; min-width:140px; padding:.8rem; border-radius:10px; background:#fff; border:1px solid var(--border);">
                                <div style="font-size:1.15rem; font-weight:800;"><?php echo $found_count; ?></div>
                                <div style="color:var(--muted); font-weight:700; font-size:.85rem;">Total Found</div>
                            </div>
                            <div style="flex:1; min-width:140px; padding:.8rem; border-radius:10px; background:#fff; border:1px solid var(--border);">
                                <div style="font-size:1.15rem; font-weight:800;"><?php echo $unread_notifications; ?></div>
                                <div style="color:var(--muted); font-weight:700; font-size:.85rem;">Unread Notices</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Notifications & Quick Actions -->
            <div>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 style="margin:0; font-weight:700;">Quick Actions</h5>
                        <small style="color:var(--muted);">Common tasks</small>
                    </div>
                    <div class="card-body quick-actions">
                        <a href="browse_items.php" class="btn">
                            <div style="display:flex; align-items:center; gap:.6rem;">
                                <i class="fas fa-search"></i>
                                <span>Browse All Items</span>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <a href="messages.php" class="btn">
                            <div style="display:flex; align-items:center; gap:.6rem;">
                                <i class="fas fa-envelope"></i>
                                <span>Messages</span>
                            </div>
                            <?php if ($unread_notifications > 0): ?>
                                <span class="badge bg-danger"><?php echo $unread_notifications; ?></span>
                            <?php else: ?>
                                <i class="fas fa-chevron-right"></i>
                            <?php endif; ?>
                        </a>
                        <a href="my_items.php" class="btn">
                            <div style="display:flex; align-items:center; gap:.6rem;">
                                <i class="fas fa-list"></i>
                                <span>View All My Items</span>
                            </div>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 style="margin:0; font-weight:700;">Recent Notifications</h5>
                        <?php if ($unread_notifications > 0): ?>
                            <span class="badge bg-danger"><?php echo $unread_notifications; ?> New</span>
                        <?php endif; ?>
                    </div>
                    <div class="notification-list">
                        <?php if (empty($recent_notifications)): ?>
                            <div class="text-center py-5" style="color:var(--muted);">
                                <i class="fas fa-bell mb-3" style="font-size: 1.8rem;"></i>
                                <p class="text-muted">No notifications yet</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_notifications as $notification): ?>
                                <div class="notification-item <?php echo is_null($notification['read_at']) ? 'unread' : ''; ?>">
                                    <div style="flex:1;">
                                        <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <small><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></small>
                                    </div>
                                    <div style="margin-left: .6rem;">
                                        <?php if (is_null($notification['read_at'])): ?>
                                            <span style="font-weight:700; color:var(--primary-color);">New</span>
                                        <?php else: ?>
                                            <i class="fas fa-check" style="color: #8aa0c6;"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

  <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('tab-lost').addEventListener('click', function () {
    document.getElementById('lost-section').style.display = 'block';
    document.getElementById('found-section').style.display = 'none';
    this.classList.add('active-tab');
    document.getElementById('tab-found').classList.remove('active-tab');
});

document.getElementById('tab-found').addEventListener('click', function () {
    document.getElementById('lost-section').style.display = 'none';
    document.getElementById('found-section').style.display = 'block';
    this.classList.add('active-tab');
    document.getElementById('tab-lost').classList.remove('active-tab');
});

        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Auto-hide alerts
        window.setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                new bootstrap.Alert(alert).close();
            });
        }, 5000);

        // Handle tab switching
        document.querySelectorAll('[data-bs-toggle="list"]').forEach(function(button) {
            button.addEventListener('click', function() {
                // Remove active class from all buttons
                document.querySelectorAll('[data-bs-toggle="list"]').forEach(function(btn) {
                    btn.classList.remove('active');
                });
                // Add active class to clicked button
                this.classList.add('active');
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Debug output
            console.log('Found count:', <?php echo json_encode($found_count); ?>);
            console.log('Recent found items:', <?php echo json_encode($recent_found); ?>);
            
            const foundItemsTab = document.querySelector('[data-bs-target="#found-items"]');
            const foundItemsContent = document.querySelector('#found-items');
            
            if (foundItemsTab && foundItemsContent) {
                foundItemsTab.addEventListener('click', function() {
                    console.log('Found items tab clicked');
                    document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('show', 'active'));
                    foundItemsContent.classList.add('show', 'active');
                    
                    document.querySelectorAll('[data-bs-toggle="list"]').forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                });
            }
        });
    </script>
</body>
</html>



