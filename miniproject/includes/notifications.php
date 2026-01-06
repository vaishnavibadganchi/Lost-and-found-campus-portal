<?php
function createNotification($conn, $user_id, $item_id, $item_type, $action_type, $message) {
    try {
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, item_id, item_type, action_type, message) 
                               VALUES (:user_id, :item_id, :item_type, :action_type, :message)");
        
        return $stmt->execute([
            ':user_id' => $user_id,
            ':item_id' => $item_id,
            ':item_type' => $item_type,
            ':action_type' => $action_type,
            ':message' => $message
        ]);
    } catch (PDOException $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}

function getUnreadNotifications($conn, $user_id) {
    try {
        $stmt = $conn->prepare("SELECT * FROM notifications 
                               WHERE user_id = :user_id 
                               AND read_at IS NULL 
                               ORDER BY created_at DESC");
        $stmt->execute([':user_id' => $user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting notifications: " . $e->getMessage());
        return [];
    }
}

function getUnreadNotificationsCount($conn, $user_id) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count 
                               FROM notifications 
                               WHERE user_id = :user_id 
                               AND read_at IS NULL");
        $stmt->execute([':user_id' => $user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['count'];
    } catch (PDOException $e) {
        error_log("Error getting unread notifications count: " . $e->getMessage());
        return 0;
    }
}

function getUserNotifications($conn, $user_id, $limit = 10) {
    try {
        $stmt = $conn->prepare("
            SELECT n.*, 
                CASE 
                    WHEN n.item_type = 'lost' THEN l.name
                    WHEN n.item_type = 'found' THEN f.name
                END as item_name
            FROM notifications n
            LEFT JOIN lost l ON n.item_type = 'lost' AND n.item_id = l.id
            LEFT JOIN found f ON n.item_type = 'found' AND n.item_id = f.id
            WHERE n.user_id = :user_id
            ORDER BY n.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting user notifications: " . $e->getMessage());
        return [];
    }
}

function markNotificationAsRead($conn, $notification_id) {
    try {
        $stmt = $conn->prepare("UPDATE notifications 
                               SET read_at = CURRENT_TIMESTAMP 
                               WHERE id = :id");
        return $stmt->execute([':id' => $notification_id]);
    } catch (PDOException $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

function markAllNotificationsAsRead($conn, $user_id) {
    try {
        $stmt = $conn->prepare("UPDATE notifications 
                               SET read_at = CURRENT_TIMESTAMP 
                               WHERE user_id = :user_id 
                               AND read_at IS NULL");
        return $stmt->execute([':user_id' => $user_id]);
    } catch (PDOException $e) {
        error_log("Error marking all notifications as read: " . $e->getMessage());
        return false;
    }
}

// Function to get notification text based on action type
function getNotificationText($action_type, $item_type, $item_name) {
    switch ($action_type) {
        case 'claim':
            return "Someone has claimed your $item_type item: $item_name";
        case 'message':
            return "You have a new message about your $item_type item: $item_name";
        case 'status_update':
            return "The status of your $item_type item has been updated: $item_name";
        default:
            return "You have a new notification about your $item_type item: $item_name";
    }
}
?> 