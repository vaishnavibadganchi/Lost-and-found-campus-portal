<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = null;

// Handle status update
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
            $success_message = "Item status updated successfully";
            
            // Create notification for status change
            $item_query = $conn->prepare("SELECT name FROM $table WHERE id = ?");
            $item_query->execute([$item_id]);
            $item_name = $item_query->fetchColumn();
            
            $message = "Status of your " . $item_type . " item '" . $item_name . "' has been updated to " . ucfirst($new_status);
            createNotification($conn, $user_id, $item_id, $item_type, 'status_update', $message);
        }
    } catch (Exception $e) {
        error_log("Status update error: " . $e->getMessage());
        $error = "Failed to update item status: " . $e->getMessage();
    }
}

// Initialize variables with default values
$lost_items = [];
$found_items = [];
$all_items = [];
$error = null;
$active_tab = isset($_GET['type']) ? $_GET['type'] : 'all';

try {
    // Enable PDO error mode
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all items (both lost and found)
    $lost_items_query = "
        SELECT 
            l.id,
            l.name,
            l.category,
            l.description,
            l.lastseen as location,
            l.lostdate as date_reported,
            l.status,
            l.image,
            'lost' as type
        FROM lost l 
        WHERE l.user_id = :user_id 
        ORDER BY l.date DESC, l.time DESC
    ";

    $found_items_query = "
        SELECT 
            f.id,
            f.name,
            f.category,
            f.description,
            f.location,
            f.date_found,
            f.status,
            f.image,
            'found' as type
        FROM found f 
        WHERE f.user_id = :user_id 
        ORDER BY f.date DESC, f.time DESC
    ";

    // Debug log the queries
    error_log("Lost items query: " . $lost_items_query);
    error_log("Found items query: " . $found_items_query);

    // Execute lost items query
    try {
        $stmt = $conn->prepare($lost_items_query);
        $stmt->execute([':user_id' => $user_id]);
        $lost_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Lost items count: " . count($lost_items));
    } catch (PDOException $e) {
        error_log("Error fetching lost items: " . $e->getMessage());
        throw new Exception("Failed to fetch lost items: " . $e->getMessage());
    }

    // Execute found items query
    try {
        $stmt = $conn->prepare($found_items_query);
        $stmt->execute([':user_id' => $user_id]);
        $found_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Found items count: " . count($found_items));
    } catch (PDOException $e) {
        error_log("Error fetching found items: " . $e->getMessage());
        throw new Exception("Failed to fetch found items: " . $e->getMessage());
    }

    // Combine and sort all items by date
    $all_items = array_merge($lost_items, $found_items);
    usort($all_items, function($a, $b) {
        $date_a = strtotime($a['date_reported'] ?? $a['date_found'] ?? $a['date']);
        $date_b = strtotime($b['date_reported'] ?? $b['date_found'] ?? $b['date']);
        return $date_b - $date_a;
    });

    error_log("Total items count: " . count($all_items));

} catch (Exception $e) {
    error_log("My Items error: " . $e->getMessage());
    $error = "An error occurred while loading your items: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Items - Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #1557b0;
            --secondary-color: #626ee3;
            --success-color: #0f9d58;
            --warning-color: #f6b93b;
            --danger-color: #e74c3c;
            --background-color: #f8f9fc;
            --card-color: #ffffff;
            --text-primary: #2d3436;
            --text-secondary: #636e72;
            --border-color: #e9ecef;
        }

        body {
            background-color: var(--background-color);
            color: var(--text-primary);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .page-header {
            background-color: var(--card-color);
            border-bottom: 1px solid var(--border-color);
            padding: 2rem 0;
            margin-bottom: 2rem;
        }

        .nav-tabs {
            border-bottom: 2px solid var(--border-color);
            margin-bottom: 2rem;
        }

        .nav-tabs .nav-link {
            border: none;
            color: var(--text-secondary);
            font-weight: 500;
            padding: 1rem 1.5rem;
            position: relative;
            transition: all 0.2s;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background: none;
            border: none;
        }

        .nav-tabs .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 2px;
            background-color: var(--primary-color);
        }

        .item-card {
            background: var(--card-color);
            border-radius: 12px;
            border: none;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
            transition: transform 0.2s, box-shadow 0.2s;
            margin-bottom: 1.5rem;
        }

        .item-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .item-card .card-body {
            padding: 1.5rem;
        }

        .item-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-badge::before {
            content: '';
            display: inline-block;
            width: 0.5rem;
            height: 0.5rem;
            border-radius: 50%;
            background: currentColor;
            opacity: 0.8;
        }

        .status-pending { 
            background-color: #fff8e6; 
            color: #b7791f; 
        }
        .status-claimed { 
            background-color: #ebf5ff; 
            color: #1a73e8; 
        }
        .status-resolved { 
            background-color: #ecfdf5; 
            color: #0f9d58; 
        }
        .status-closed { 
            background-color: #f1f5f9; 
            color: #64748b; 
        }

        .item-type {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
            z-index: 1;
        }

        .item-type.lost {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
        }

        .item-type.found {
            background-color: rgba(15, 157, 88, 0.1);
            color: var(--success-color);
        }

        .btn {
            font-weight: 500;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="mb-0">My Items</h2>
                <div class="d-flex gap-3">
                    <a href="report_lost.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Report Lost Item
                    </a>
                    <a href="report_found.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Report Found Item
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <ul class="nav nav-tabs">
            <li class="nav-item">
                <a class="nav-link <?php echo $active_tab === 'all' ? 'active' : ''; ?>" href="?type=all">All Items</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_tab === 'lost' ? 'active' : ''; ?>" href="?type=lost">Lost Items</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_tab === 'found' ? 'active' : ''; ?>" href="?type=found">Found Items</a>
            </li>
        </ul>

        <div class="row">
            <?php
            $items_to_display = [];
            switch ($active_tab) {
                case 'lost':
                    $items_to_display = $lost_items;
                    break;
                case 'found':
                    $items_to_display = $found_items;
                    break;
                default:
                    $items_to_display = $all_items;
            }
            ?>

            <?php if (empty($items_to_display)): ?>
                <div class="col-12">
                    <div class="empty-state">
                        <i class="fas <?php echo $active_tab === 'found' ? 'fa-hand-holding' : 'fa-search'; ?>"></i>
                        <h3>No Items Found</h3>
                        <p>You haven't reported any <?php echo $active_tab === 'all' ? '' : $active_tab . ' '; ?>items yet.</p>
                        <a href="<?php echo $active_tab === 'found' ? 'report_found.php' : 'report_lost.php'; ?>" class="btn btn-primary">
                            Report <?php echo $active_tab === 'found' ? 'Found' : 'Lost'; ?> Item
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($items_to_display as $item): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="item-card">
                            <div class="position-relative">
                                <span class="item-type <?php echo $item['type']; ?>">
                                    <?php echo ucfirst($item['type']); ?>
                                </span>
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" class="item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title mb-2"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <p class="text-muted small mb-3">
                                    <i class="fas fa-calendar-alt me-2"></i>
                                    <?php echo date('M j, Y', strtotime($item['date_reported'] ?? $item['date_found'] ?? $item['date'])); ?>
                                </p>
                                <?php if (!empty($item['description'])): ?>
                                    <p class="card-text mb-3"><?php echo htmlspecialchars(substr($item['description'], 0, 100)) . (strlen($item['description']) > 100 ? '...' : ''); ?></p>
                                <?php endif; ?>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="status-badge status-<?php echo htmlspecialchars($item['status']); ?>">
                                        <?php echo ucfirst($item['status']); ?>
                                    </span>
                                    <?php if (!empty($item['location'])): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?php echo htmlspecialchars($item['location']); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="view_item.php?type=<?php echo $item['type']; ?>&id=<?php echo $item['id']; ?>" class="btn btn-outline-primary w-100">
                                        View Details
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <form action="" method="POST" class="px-3 py-2">
                                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                                <input type="hidden" name="item_type" value="<?php echo $item['type']; ?>">
                                                <select name="new_status" class="form-select form-select-sm mb-2" required>
                                                    <option value="">Update Status</option>
                                                    <option value="pending" <?php echo $item['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="claimed" <?php echo $item['status'] === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                                                    <option value="resolved" <?php echo $item['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                    <option value="closed" <?php echo $item['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                                </select>
                                                <button type="submit" name="update_status" class="btn btn-sm btn-primary w-100">Update</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 