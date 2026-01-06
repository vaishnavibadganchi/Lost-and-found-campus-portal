<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'includes/db.php';
require_once 'includes/notifications.php';

// Debug: Print all received data
echo "<!-- Debug Info:\n";
echo "SESSION: " . print_r($_SESSION, true) . "\n";
echo "GET: " . print_r($_GET, true) . "\n";
echo "-->";

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please log in to continue.";
    header("Location: login.php");
    exit();
}

// Get and validate parameters
$errors = [];

// Validate item_id
$item_id = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT);
if ($item_id === false || $item_id === null || $item_id === 0) {
    $errors[] = "Item ID is missing or invalid";
}

// Validate item type
$item_type = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_STRING);
if (!$item_type || !in_array($item_type, ['lost', 'found'])) {
    $errors[] = "Item type is missing or invalid";
}

// Validate owner_id
$owner_id = filter_input(INPUT_GET, 'owner_id', FILTER_VALIDATE_INT);
if ($owner_id === false || $owner_id === null || $owner_id === 0) {
    $errors[] = "Owner ID is missing or invalid";
}

// Validate action
$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_STRING);
if (!$action || !in_array($action, ['contact', 'claim'])) {
    $errors[] = "Action type is missing or invalid";
}

// If there are any errors, show them and stop
if (!empty($errors)) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - Invalid Parameters</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body>
        <div class="container mt-5">
            <div class="alert alert-danger">
                <h3>Error: Missing or Invalid Parameters</h3>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
                <hr>
                <h4>Debug Information:</h4>
                <p><strong>Raw Parameters:</strong></p>
                <ul>
                    <li>item_id: <?php echo htmlspecialchars($_GET['item_id'] ?? 'not set'); ?></li>
                    <li>type: <?php echo htmlspecialchars($_GET['type'] ?? 'not set'); ?></li>
                    <li>owner_id: <?php echo htmlspecialchars($_GET['owner_id'] ?? 'not set'); ?></li>
                    <li>action: <?php echo htmlspecialchars($action ?? 'not set'); ?></li>
                </ul>
                <p><strong>Processed Parameters:</strong></p>
                <ul>
                    <li>item_id (int): <?php echo var_export($item_id, true); ?></li>
                    <li>type (cleaned): <?php echo var_export($item_type, true); ?></li>
                    <li>owner_id (int): <?php echo var_export($owner_id, true); ?></li>
                    <li>action (cleaned): <?php echo var_export($action, true); ?></li>
                </ul>
                <div class="mt-3">
                    <a href="browse_items.php" class="btn btn-primary">Return to Browse Items</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    try {
        $message = $_POST['message'] ?? '';
        $description = $_POST['description'] ?? '';
        
        if (empty($message) || empty($description)) {
            throw new Exception("Please fill in all fields");
        }

        // Start transaction
        $conn->beginTransaction();
        
        // Debug: Log the conversation creation attempt
        error_log("Creating conversation for item_id: $item_id, sender: {$_SESSION['user_id']}, receiver: $owner_id");
        
        // Create conversation
        $stmt = $conn->prepare("INSERT INTO conversations (item_id, item_type, sender_id, receiver_id, status) 
                               VALUES (:item_id, :item_type, :sender_id, :receiver_id, 'active')");
        
        if (!$stmt->execute([
            ':item_id' => $item_id,
            ':item_type' => $item_type,
            ':sender_id' => $_SESSION['user_id'],
            ':receiver_id' => $owner_id
        ])) {
            throw new Exception("Failed to create conversation");
        }
        
        $conversation_id = $conn->lastInsertId();
        
        // Debug: Log the conversation creation
        error_log("Created conversation ID: $conversation_id");
        
        // Add message
        $full_message = "Item Description: " . $description . "\n\nMessage: " . $message;
        $stmt = $conn->prepare("INSERT INTO messages (conversation_id, sender_id, message) 
                               VALUES (:conversation_id, :sender_id, :message)");
        
        if (!$stmt->execute([
            ':conversation_id' => $conversation_id,
            ':sender_id' => $_SESSION['user_id'],
            ':message' => $full_message
        ])) {
            throw new Exception("Failed to create message");
        }
        
        // Create notification
        $notification_message = ($action === 'claim') 
            ? "Someone has claimed your " . $item_type . " item. Check your messages for details."
            : "Someone has contacted you about your " . $item_type . " item. Check your messages for details.";
        
        if (!createNotification($conn, $owner_id, $item_id, $item_type, $action, $notification_message)) {
            throw new Exception("Failed to create notification");
        }
        
        // If this is a claim action, update item status
        if ($action === 'claim') {
            $table = ($item_type === 'lost') ? 'lost' : 'found';
            $stmt = $conn->prepare("UPDATE $table SET status = 'claimed', claimed_by = :claimed_by WHERE id = :id");
            if (!$stmt->execute([':claimed_by' => $_SESSION['user_id'], ':id' => $item_id])) {
                throw new Exception("Failed to update item status");
            }
        }
        
        $conn->commit();
        
        // Set success message
        $success = "Your message has been sent successfully! The item owner will be notified.";
        
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log("Error in contact_form.php: " . $e->getMessage());
        $error = $e->getMessage();
    }
}

// Fetch item details
$table = ($item_type === 'lost') ? 'lost' : 'found';
try {
    $stmt = $conn->prepare("SELECT i.*, u.username as owner_name 
                           FROM $table i 
                           JOIN registration u ON i.user_id = u.id 
                           WHERE i.id = :id AND i.status = 'pending'");
    $stmt->execute([':id' => $item_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        throw new Exception("Item not found or no longer available");
    }

    if ($item['user_id'] != $owner_id) {
        throw new Exception("Invalid owner ID for this item");
    }

} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header("Location: browse_items.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $action === 'claim' ? 'Claim Item' : 'Contact Owner'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .item-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .item-image {
            max-width: 300px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .error-message {
            color: #dc3545;
            margin-bottom: 15px;
        }
        .success-message {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include("includes/header.php"); ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header">
                        <h2><?php echo $action === 'claim' ? 'Claim Item' : 'Contact Owner'; ?></h2>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <?php if (isset($success)): ?>
                            <div class="alert alert-success">
                                <h4 class="alert-heading">Success!</h4>
                                <p><?php echo htmlspecialchars($success); ?></p>
                                <hr>
                                <p class="mb-0">
                                    <a href="browse_items.php" class="btn btn-primary">Browse More Items</a>
                                    <a href="messages.php" class="btn btn-outline-primary">View Messages</a>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="item-details mb-4">
                                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                                <?php if ($item['image']): ?>
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="Item Image" class="img-fluid mb-3" style="max-width: 300px;">
                                <?php endif; ?>
                                <p><strong>Category:</strong> <?php echo htmlspecialchars($item['category']); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($item['description']); ?></p>
                                <p><strong>Posted by:</strong> <?php echo htmlspecialchars($item['owner_name']); ?></p>
                            </div>

                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Describe the Item</label>
                                    <textarea class="form-control" id="description" name="description" rows="4" required
                                              placeholder="Please provide details about the item to verify your <?php echo $action === 'claim' ? 'claim' : 'inquiry'; ?>"></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="message" class="form-label">Your Message</label>
                                    <textarea class="form-control" id="message" name="message" rows="4" required
                                              placeholder="Write your message here..."></textarea>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <?php echo $action === 'claim' ? 'Submit Claim' : 'Send Message'; ?>
                                    </button>
                                    <a href="browse_items.php" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include("includes/footer.php"); ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 