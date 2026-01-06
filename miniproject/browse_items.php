<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';

// Remove session requirement since viewing is public
$status = $_POST['status'] ?? 'all';
$has_items = false;

// Show error/success messages if they exist
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Items - Lost and Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="css/browseitemstyle.css">
  
</head>

<body>
    <?php include("includes/header.php"); ?>

    <main class="container">
        <h1 class="page-title">Browse Lost & Found Items</h1>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="filters">
            <div class="row align-items-end">
                <div class="col-md-6">
                    <label for="filter-type" class="form-label">Filter by Type</label>
                    <select id="filter-type" name="status" class="form-select">
                        <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Items</option>
                        <option value="lost" <?php echo $status === 'lost' ? 'selected' : ''; ?>>Lost Items</option>
                        <option value="found" <?php echo $status === 'found' ? 'selected' : ''; ?>>Found Items</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary w-100">Apply Filter</button>
                </div>
            </div>
        </form>

        <div class="row">
            <?php
            try {
                // Display lost items
                if ($status === 'lost' || $status === 'all') {
                    $stmt = $conn->prepare("SELECT l.*, u.username as owner_name 
                                          FROM lost l 
                                          JOIN registration u ON l.user_id = u.id 
                                          WHERE l.status = 'pending' 
                                          ORDER BY l.date DESC, l.time DESC");
                    if ($stmt->execute()) {
                        $lost_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($lost_items as $item) {
                            $has_items = true;
                            ?>
                            <div class="col-md-4 mb-4">
                                <div class="item-card">
                                    <img src="<?php echo htmlspecialchars($item['image'] ?: 'nopreview.jpg'); ?>" 
                                         class="item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <div class="item-content">
                                        <h3 class="item-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                                        <span class="badge badge-status badge-lost">Lost</span>
                                        <p class="item-info">
                                            <strong>Category:</strong> <?php echo htmlspecialchars($item['category']); ?>
                                        </p>
                                        <p class="item-info">
                                            <strong>Last Seen:</strong> <?php echo htmlspecialchars($item['lastseen']); ?>
                                        </p>
                                        <p class="item-info">
                                            <strong>Posted by:</strong> <?php echo htmlspecialchars($item['owner_name']); ?>
                                        </p>
                                        <?php if (isset($_SESSION['user_id'])): ?>
                                            <form action="contact_form.php" method="GET" class="contact-form">
                                                <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($item['id']); ?>">
                                                <input type="hidden" name="type" value="lost">
                                                <input type="hidden" name="owner_id" value="<?php echo htmlspecialchars($item['user_id']); ?>">
                                                <input type="hidden" name="action" value="contact">
                                                <button type="submit" class="btn btn-contact w-100">
                                                    <i class="fas fa-comments me-2"></i>Contact Owner
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-contact w-100" onclick="showLoginAlert()">
                                                <i class="fas fa-comments me-2"></i>Contact Owner
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php
                        }
                    }
                }

                // Display found items
                if ($status === 'found' || $status === 'all') {
                    $stmt = $conn->prepare("SELECT f.*, u.username as owner_name 
                                          FROM found f 
                                          JOIN registration u ON f.user_id = u.id 
                                          WHERE f.status = 'pending' 
                                          ORDER BY f.date DESC, f.time DESC");
                    if ($stmt->execute()) {
                        $found_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($found_items as $item) {
                            $has_items = true;
                            ?>

                            <div class="col-md-4 mb-4">
                                <div class="item-card">
                                    <img src="<?php echo htmlspecialchars($item['image'] ?: 'nopreview.jpg'); ?>" 
                                         class="item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    <div class="item-content">
                                        <h3 class="item-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                                        <span class="badge badge-status badge-found">Found</span>
                                        <p class="item-info">
                                            <strong>Category:</strong> <?php echo htmlspecialchars($item['category']); ?>
                                        </p>
                                        <p class="item-info">
                                            <strong>Location:</strong> <?php echo htmlspecialchars($item['location']); ?>
                                        </p>
                                        <p class="item-info">
                                            <strong>Found by:</strong> <?php echo htmlspecialchars($item['owner_name']); ?>
                                        </p>
                                        <?php if (isset($_SESSION['user_id'])): ?>
                                            <form action="contact_form.php" method="GET" class="mb-2">
                                                <input type="hidden" name="item_id" value="<?php echo htmlspecialchars($item['id']); ?>">
                                                <input type="hidden" name="type" value="found">
                                                <input type="hidden" name="owner_id" value="<?php echo htmlspecialchars($item['user_id']); ?>">
                                                <input type="hidden" name="action" value="contact">
                                                <button type="submit" class="btn btn-contact w-100">
                                                    <i class="fas fa-comments me-2"></i>Contact Finder
                                                </button>
                                            </form>
                                             
                                            
                                        <?php else: ?>
                                            <button type="button" class="btn btn-contact w-100 mb-2" onclick="showLoginAlert()">
                                                <i class="fas fa-comments me-2"></i>Contact Finder
                                            </button>
                                           
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php
                        }
                    }
                }

                if (!$has_items) {
                    echo '<div class="col-12"><div class="no-items">';
                    echo '<i class="fas fa-search fa-3x mb-3" style="color: var(--secondary-color);"></i>';
                    echo '<h3>No Items Found</h3>';
                    echo '<p class="text-muted">There are currently no pending items to display.</p>';
                    echo '</div></div>';
                }
            } catch (PDOException $e) {
                echo '<div class="alert alert-danger" role="alert">';
                echo 'An error occurred while fetching the items. Please try again later.';
                echo '</div>';
                error_log("Database Error: " . $e->getMessage());
            }
            ?>
        </div>
    </main>

    <!-- Login Alert Modal -->
    <div class="overlay" id="overlay"></div>
    <div class="login-alert" id="loginAlert">
        <h4>Login Required</h4>
        <p>Please log in to contact the owner or claim this item.</p>
        <a href="login.php" class="btn btn-primary">Login Now</a>
        <button onclick="closeLoginAlert()" class="btn btn-secondary mt-2">Close</button>
    </div>

    <?php include("includes/footer.php"); ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showLoginAlert() {
            document.getElementById('overlay').classList.add('show');
            document.getElementById('loginAlert').classList.add('show');
        }

        function closeLoginAlert() {
            document.getElementById('overlay').classList.remove('show');
            document.getElementById('loginAlert').classList.remove('show');
        }
    </script>
</body>
</html>
