<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = null;
$success = null;

// Get item details
$item_id = $_GET['id'] ?? null;
$item_type = $_GET['type'] ?? null;

if (!$item_id || !in_array($item_type, ['lost', 'found'])) {
    header("Location: my_items.php");
    exit();
}

try {
    // Get item details
    $table = $item_type === 'lost' ? 'lost' : 'found';
    $date_field = $item_type === 'lost' ? 'lostdate' : 'date_found';
    
    $query = "
        SELECT i.*, u.username, u.email
        FROM $table i
        JOIN registration u ON i.user_id = u.id
        WHERE i.id = :item_id
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([':item_id' => $item_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        throw new Exception("Item not found");
    }

    // Handle status update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
        $new_status = filter_input(INPUT_POST, 'new_status', FILTER_SANITIZE_STRING);
        
        if (!in_array($new_status, ['pending', 'claimed', 'resolved', 'closed'])) {
            throw new Exception("Invalid status");
        }
        
        $update = $conn->prepare("UPDATE $table SET status = :status WHERE id = :id AND user_id = :user_id");
        if ($update->execute([
            ':status' => $new_status,
            ':id' => $item_id,
            ':user_id' => $user_id
        ])) {
            $success = "Item status updated successfully";
            // Refresh item details
            $stmt->execute([':item_id' => $item_id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }

} catch (Exception $e) {
    error_log("View item error: " . $e->getMessage());
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Item - Lost and Found</title>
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

        .item-image {
            width: 100%;
            max-height: 400px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .item-details {
            background: var(--card-color);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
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
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .item-type.lost {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
        }

        .item-type.found {
            background-color: rgba(15, 157, 88, 0.1);
            color: var(--success-color);
        }

        .detail-row {
            display: flex;
            align-items: flex-start;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            width: 140px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .detail-value {
            flex: 1;
            color: var(--text-primary);
        }

        .btn {
            font-weight: 500;
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .actions-card {
            background: var(--card-color);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="<?php echo $_SESSION['role'] === 'admin' ? 'admin_panel.php' : 'my_items.php'; ?>" class="btn btn-link text-secondary px-0 mb-2">
                        <i class="fas fa-arrow-left me-2"></i> Back to <?php echo $_SESSION['role'] === 'admin' ? 'Admin Panel' : 'My Items'; ?>
                    </a>
                    <h2 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h2>
                </div>
                <?php if ($item['user_id'] === $user_id): ?>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#updateStatusModal">
                            Update Status
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <?php if (!empty($item['image'])): ?>
                    <img src="<?php echo htmlspecialchars($item['image']); ?>" class="item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                <?php endif; ?>

                <div class="item-details mb-4">
                    <span class="item-type <?php echo $item_type; ?>">
                        <i class="fas <?php echo $item_type === 'lost' ? 'fa-search' : 'fa-hand-holding'; ?> me-2"></i>
                        <?php echo ucfirst($item_type); ?> Item
                    </span>

                    <div class="detail-row">
                        <div class="detail-label">Status</div>
                        <div class="detail-value">
                            <span class="status-badge status-<?php echo htmlspecialchars($item['status']); ?>">
                                <?php echo ucfirst($item['status']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">Category</div>
                        <div class="detail-value"><?php echo htmlspecialchars($item['category']); ?></div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-label">Date</div>
                        <div class="detail-value"><?php echo date('F j, Y', strtotime($item[$date_field])); ?></div>
                    </div>

                    <?php if (!empty($item['location'])): ?>
                        <div class="detail-row">
                            <div class="detail-label">Location</div>
                            <div class="detail-value"><?php echo htmlspecialchars($item['location']); ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($item['description'])): ?>
                        <div class="detail-row">
                            <div class="detail-label">Description</div>
                            <div class="detail-value"><?php echo nl2br(htmlspecialchars($item['description'])); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="detail-row">
                        <div class="detail-label">Posted by</div>
                        <div class="detail-value"><?php echo htmlspecialchars($item['username']); ?></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="actions-card">
                    <h5 class="mb-4">Actions</h5>
                    <?php if ($item['user_id'] !== $user_id): ?>
                        <a href="claim_item.php?type=<?php echo $item_type; ?>&id=<?php echo $item_id; ?>" class="btn btn-primary w-100 mb-3">
                            Claim This Item
                        </a>
                        <a href="messages.php?item_id=<?php echo $item_id; ?>&item_type=<?php echo $item_type; ?>" class="btn btn-outline-primary w-100">
                            Contact Owner
                        </a>
                    <?php else: ?>
                        <p class="text-muted mb-3">You are the owner of this item</p>
                        <a href="messages.php" class="btn btn-outline-primary w-100">
                            View Messages
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <?php if ($item['user_id'] === $user_id): ?>
        <div class="modal fade" id="updateStatusModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Update Item Status</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="" method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="new_status" class="form-label">New Status</label>
                                <select name="new_status" id="new_status" class="form-select" required>
                                    <option value="">Select Status</option>
                                    <option value="pending" <?php echo $item['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="claimed" <?php echo $item['status'] === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
                                    <option value="resolved" <?php echo $item['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="closed" <?php echo $item['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php include 'includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        window.setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(alert) {
                new bootstrap.Alert(alert).close();
            });
        }, 5000);
    </script>
</body>
</html> 