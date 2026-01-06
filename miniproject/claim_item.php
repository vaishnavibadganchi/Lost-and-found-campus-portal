<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$item_id = $_GET['id'] ?? null;
$item_type = $_GET['type'] ?? null;

if (!$item_id || !$item_type) {
    die("Invalid request");
}

// Fetch item details
$table = ($item_type === 'lost') ? 'lost' : 'found';
$stmt = $conn->prepare("SELECT i.*, u.username as owner_name 
                       FROM $table i 
                       JOIN registration u ON i.user_id = u.id 
                       WHERE i.id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    die("Item not found");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $contact = $_POST['contact'];
    $reason = $_POST['reason'];
    $claimer_id = $_SESSION['user_id'];
    
    // Update item status
    $stmt = $conn->prepare("UPDATE $table SET status = 'claimed', claimed_by = ? WHERE id = ?");
    if ($stmt->execute([$claimer_id, $item_id])) {
        // Create notification for item owner
        $message = "Someone has claimed your " . $item_type . " item '" . $item['name'] . "'. Check your messages for details.";
        createNotification($conn, $item['user_id'], $item_id, $item_type, 'claim', $message);
        
        // Start a conversation
        $stmt = $conn->prepare("INSERT INTO conversations (item_id, item_type, sender_id, receiver_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$item_id, $item_type, $claimer_id, $item['user_id']]);
        $conversation_id = $conn->lastInsertId();
        
        // Send first message
        $initial_message = "Hi, I've claimed your " . $item_type . " item. Here's why I believe it's mine:\n\n" . $reason;
        $stmt = $conn->prepare("INSERT INTO messages (conversation_id, sender_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$conversation_id, $claimer_id, $initial_message]);
        
        header("Location: messages.php?conversation_id=" . $conversation_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include("includes/header.php"); ?>

<main class="container">
    <h2>Claim This Item</h2>
    
    <div class="item-details">
        <h3><?php echo htmlspecialchars($item['name']); ?></h3>
        <?php if ($item['image']): ?>
            <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="Item Image" style="max-width: 300px;">
        <?php endif; ?>
        <p><strong>Posted by:</strong> <?php echo htmlspecialchars($item['owner_name']); ?></p>
        <p><strong>Category:</strong> <?php echo htmlspecialchars($item['category']); ?></p>
        <p><strong>Description:</strong> <?php echo htmlspecialchars($item['description']); ?></p>
    </div>

    <form action="" method="POST" class="claim-form">
        <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
        <input type="hidden" name="item_type" value="<?php echo $item_type; ?>">
        
        <div class="form-group">
            <label for="name">Your Name:</label>
            <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" required readonly />
        </div>

        <div class="form-group">
            <label for="contact">Your Contact Info:</label>
            <input type="text" name="contact" id="contact" placeholder="Email or phone number" required />
        </div>

        <div class="form-group">
            <label for="reason">Why do you believe this item is yours?</label>
            <textarea name="reason" id="reason" placeholder="Please provide detailed information to help verify your claim" required></textarea>
        </div>

        <div class="form-group">
            <button type="submit" class="btn primary">Submit Claim</button>
        </div>
    </form>
</main>

<?php include("includes/footer.php"); ?>
</html>
