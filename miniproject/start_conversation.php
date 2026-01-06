<?php
session_start();
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Validate required parameters
$sender_id = $_SESSION['user_id'];
$receiver_id = $_GET['owner_id'] ?? null;
$item_id = $_GET['item_id'] ?? null;
$item_type = $_GET['type'] ?? null; // Changed from item_type to type to match the URL parameter

// Validate all required parameters are present
if (!$receiver_id || !$item_id || !$item_type) {
    $_SESSION['error'] = "Missing required parameters to start conversation";
    header("Location: browse_items.php");
    exit();
}

// Validate item type
if (!in_array($item_type, ['lost', 'found'])) {
    $_SESSION['error'] = "Invalid item type specified";
    header("Location: browse_items.php");
    exit();
}

try {
    // Check if item exists
    $table = $item_type === 'lost' ? 'lost' : 'found';
    $stmt = $conn->prepare("SELECT id FROM $table WHERE id = ?");
    $stmt->execute([$item_id]);
    if (!$stmt->fetch()) {
        throw new Exception("Item not found");
    }

    // Check for existing conversation
    $stmt = $conn->prepare("SELECT id FROM conversations WHERE item_id = ? AND item_type = ? AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))");
    $stmt->execute([$item_id, $item_type, $sender_id, $receiver_id, $receiver_id, $sender_id]);
    $conv = $stmt->fetch();

    if (!$conv) {
        // Create new conversation
        $stmt = $conn->prepare("INSERT INTO conversations (item_id, item_type, sender_id, receiver_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$item_id, $item_type, $sender_id, $receiver_id]);
        $conversation_id = $conn->lastInsertId();
    } else {
        $conversation_id = $conv['id'];
    }

    header("Location: messages.php?conversation_id=" . $conversation_id);
    exit();

} catch (Exception $e) {
    error_log("Error in start_conversation.php: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while starting the conversation. Please try again.";
    header("Location: browse_items.php");
    exit();
}
?>