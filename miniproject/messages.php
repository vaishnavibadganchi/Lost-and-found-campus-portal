<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please log in to view messages.";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$conversation_id = filter_input(INPUT_GET, 'conversation_id', FILTER_VALIDATE_INT);

// Handle new message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'], $_POST['conversation_id'])) {
    try {
        $message = trim($_POST['message']);
        $conv_id = filter_input(INPUT_POST, 'conversation_id', FILTER_VALIDATE_INT);
        
        if (empty($message)) {
            throw new Exception("Message cannot be empty");
        }
        
        // Verify conversation exists and user is a participant
        $stmt = $conn->prepare("SELECT * FROM conversations WHERE id = :id AND (sender_id = :user_id OR receiver_id = :user_id)");
        $stmt->execute([':id' => $conv_id, ':user_id' => $user_id]);
        $conversation = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$conversation) {
            throw new Exception("Invalid conversation");
        }
        
        // Add the message
        $stmt = $conn->prepare("INSERT INTO messages (conversation_id, sender_id, message) VALUES (:conv_id, :sender_id, :message)");
        if (!$stmt->execute([':conv_id' => $conv_id, ':sender_id' => $user_id, ':message' => $message])) {
            throw new Exception("Failed to send message");
        }
        
        // Create notification for the other participant
        $recipient_id = ($conversation['sender_id'] == $user_id) ? $conversation['receiver_id'] : $conversation['sender_id'];
        createNotification(
            $conn,
            $recipient_id,
            $conversation['item_id'],
            $conversation['item_type'],
            'message',
            "You have a new message regarding your " . $conversation['item_type'] . " item."
        );
        
        // Redirect to avoid form resubmission
        header("Location: messages.php?conversation_id=" . $conv_id);
        exit();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get user's conversations
$stmt = $conn->prepare("
    SELECT 
        c.*,
        CASE 
            WHEN c.sender_id = :user_id THEN r.username
            ELSE s.username
        END as other_user,
        CASE 
            WHEN c.sender_id = :user_id THEN c.receiver_id
            ELSE c.sender_id
        END as other_user_id,
        i.name as item_name,
        i.image as item_image,
        (SELECT COUNT(*) FROM messages m 
         WHERE m.conversation_id = c.id 
         AND m.sender_id != :user_id 
         AND m.read_at IS NULL) as unread_count
    FROM conversations c
    JOIN registration s ON c.sender_id = s.id
    JOIN registration r ON c.receiver_id = r.id
    LEFT JOIN " . ($conversation_id ? "(SELECT * FROM lost UNION SELECT * FROM found) i" : "lost i") . "
    ON c.item_id = i.id AND c.item_type = 'lost'
    LEFT JOIN " . ($conversation_id ? "lost l" : "found f") . " ON c.item_id = " . ($conversation_id ? "l" : "f") . ".id AND c.item_type = 'found'
    WHERE c.sender_id = :user_id OR c.receiver_id = :user_id
    " . ($conversation_id ? "AND c.id = :conversation_id" : "") . "
    ORDER BY c.updated_at DESC
");

$params = [':user_id' => $user_id];
if ($conversation_id) {
    $params[':conversation_id'] = $conversation_id;
}

$stmt->execute($params);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If viewing a specific conversation, get its messages
$messages = [];
if ($conversation_id) {
    // Verify user is a participant
    $current_conversation = null;
    foreach ($conversations as $conv) {
        if ($conv['id'] == $conversation_id) {
            $current_conversation = $conv;
            break;
        }
    }
    
    if ($current_conversation) {
        // Mark messages as read
        $stmt = $conn->prepare("
            UPDATE messages 
            SET read_at = CURRENT_TIMESTAMP 
            WHERE conversation_id = :conv_id 
            AND sender_id != :user_id 
            AND read_at IS NULL
        ");
        $stmt->execute([':conv_id' => $conversation_id, ':user_id' => $user_id]);
        
        // Get messages
        $stmt = $conn->prepare("
            SELECT m.*, r.username as sender_name
            FROM messages m
            JOIN registration r ON m.sender_id = r.id
            WHERE m.conversation_id = :conv_id
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([':conv_id' => $conversation_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .conversation-list {
            max-height: 600px;
            overflow-y: auto;
        }
        .message-list {
            max-height: 400px;
            overflow-y: auto;
        }
        .message {
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 10px;
        }
        .message.sent {
            background-color: #007bff;
            color: white;
            margin-left: 20%;
        }
        .message.received {
            background-color: #f8f9fa;
            margin-right: 20%;
        }
        .message-time {
            font-size: 0.8em;
            color: #6c757d;
        }
        .unread-badge {
            background-color: #dc3545;
        }
    </style>
</head>
<body>
    <?php include("includes/header.php"); ?>

    <div class="container mt-4">
        <div class="row">
            <!-- Conversations List -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Conversations</h3>
                    </div>
                    <div class="card-body conversation-list p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($conversations as $conv): ?>
                                <a href="?conversation_id=<?php echo $conv['id']; ?>" 
                                   class="list-group-item list-group-item-action <?php echo $conv['id'] == $conversation_id ? 'active' : ''; ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($conv['other_user']); ?></h6>
                                            <small><?php echo htmlspecialchars($conv['item_name']); ?></small>
                                        </div>
                                        <?php if ($conv['unread_count'] > 0): ?>
                                            <span class="badge rounded-pill unread-badge">
                                                <?php echo $conv['unread_count']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div class="col-md-8">
                <?php if ($conversation_id && $current_conversation): ?>
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h3 class="card-title mb-0">
                                    Chat with <?php echo htmlspecialchars($current_conversation['other_user']); ?>
                                </h3>
                                <small>
                                    Re: <?php echo htmlspecialchars($current_conversation['item_name']); ?>
                                </small>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>

                            <div class="message-list mb-4">
                                <?php foreach ($messages as $msg): ?>
                                    <div class="message <?php echo $msg['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                                        <div class="message-content">
                                            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                        </div>
                                        <div class="message-time <?php echo $msg['sender_id'] == $user_id ? 'text-light' : ''; ?>">
                                            <?php echo htmlspecialchars($msg['sender_name']); ?> - 
                                            <?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <form method="POST" action="" class="mt-3">
                                <input type="hidden" name="conversation_id" value="<?php echo $conversation_id; ?>">
                                <div class="form-group">
                                    <textarea class="form-control mb-2" name="message" rows="3" required
                                              placeholder="Type your message here..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Send Message</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center">
                            <h3>Select a conversation</h3>
                            <p class="text-muted">Choose a conversation from the list to view messages</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-scroll to bottom of message list
        document.addEventListener('DOMContentLoaded', function() {
            const messageList = document.querySelector('.message-list');
            if (messageList) {
                messageList.scrollTop = messageList.scrollHeight;
            }
        });
    </script>
  
</body>
  
</html>
