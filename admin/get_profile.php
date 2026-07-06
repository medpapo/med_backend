<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $adminId = isset($_GET['id']) ? intval($_GET['id']) : 1;

    try {
        // Get admin user data
        $userQuery = "SELECT id, full_name, email, phone, role, profile_photo_url, is_2fa_enabled, is_active 
                      FROM users 
                      WHERE id = ? AND role = 'Admin' LIMIT 1";
        
        $stmt = $pdo->prepare($userQuery);
        $stmt->execute([$adminId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(["status" => "error", "message" => "Admin operator record not found."]);
            exit();
        }

        // Fetch REAL notifications for this admin
        $notifQuery = "SELECT id, title, message, created_at, is_read 
                       FROM notifications 
                       WHERE user_id = ? 
                       ORDER BY created_at DESC 
                       LIMIT 20";
        $notifStmt = $pdo->prepare($notifQuery);
        $notifStmt->execute([$adminId]);
        $rawNotifications = $notifStmt->fetchAll(PDO::FETCH_ASSOC);

        $notifications = [];
        foreach ($rawNotifications as $notif) {
            $createdTime = strtotime($notif['created_at']);
            $timeDiff = time() - $createdTime;
            
            if ($timeDiff < 60) {
                $timeLabel = "Just Now";
            } elseif ($timeDiff < 3600) {
                $timeLabel = floor($timeDiff / 60) . " mins ago";
            } elseif ($timeDiff < 86400) {
                $timeLabel = floor($timeDiff / 3600) . " hours ago";
            } elseif ($timeDiff < 172800) {
                $timeLabel = "Yesterday";
            } else {
                $timeLabel = date("M d", $createdTime);
            }

            $type = 'info';
            $title = $notif['title'];
            if (stripos($title, 'Approved') !== false || stripos($title, 'Verified') !== false || stripos($title, 'success') !== false) {
                $type = 'approve';
            } elseif (stripos($title, 'Rejected') !== false || stripos($title, 'Not Approved') !== false || stripos($title, 'failed') !== false) {
                $type = 'reject';
            } elseif (stripos($title, 'Verification') !== false) {
                $type = 'approve';
            }

            $notifications[] = [
                "id" => (string)$notif['id'],
                "title" => $notif['title'],
                "message" => $notif['message'],
                "time" => $timeLabel,
                "type" => $type,
                "is_read" => (bool)$notif['is_read']
            ];
        }

        // Fetch verification logs from admin_logs
        $logQuery = "SELECT al.id, al.action_type, al.description, al.created_at, u.full_name as doctor_name
                     FROM admin_logs al
                     LEFT JOIN users u ON al.target_user_id = u.id
                     WHERE al.action_type = 'VERIFICATION_ACTION'
                     ORDER BY al.created_at DESC 
                     LIMIT 10";
        $logStmt = $pdo->query($logQuery);
        $verificationLogs = $logStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($verificationLogs as $log) {
            $createdTime = strtotime($log['created_at']);
            $timeDiff = time() - $createdTime;
            
            if ($timeDiff < 60) {
                $timeLabel = "Just Now";
            } elseif ($timeDiff < 3600) {
                $timeLabel = floor($timeDiff / 60) . " mins ago";
            } elseif ($timeDiff < 86400) {
                $timeLabel = floor($timeDiff / 3600) . " hours ago";
            } else {
                $timeLabel = date("M d", $createdTime);
            }

            $type = 'approve';
            if (stripos($log['description'], 'reject') !== false) {
                $type = 'reject';
            }

            $notifications[] = [
                "id" => "log_" . $log['id'],
                "title" => "Verification Action",
                "message" => $log['description'],
                "time" => $timeLabel,
                "type" => $type,
                "is_read" => true
            ];
        }

        usort($notifications, function($a, $b) {
            return strtotime($b['time'] ?? 'now') - strtotime($a['time'] ?? 'now');
        });

        // Fetch platform settings
        $settingsQuery = "SELECT setting_key, setting_value FROM platform_settings";
        $settingsStmt = $pdo->query($settingsQuery);
        $settings = $settingsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        echo json_encode([
            "status" => "success",
            "user" => [
                "id" => $user['id'],
                "full_name" => $user['full_name'],
                "email" => $user['email'],
                "phone" => !empty($user['phone']) ? $user['phone'] : "+255 700 000 000",
                "role" => !empty($user['role']) ? $user['role'] : "Admin",
                "node_id" => "AF-7834-X" . $user['id'],
                "profile_photo_url" => $user['profile_photo_url'],
                "is_2fa_enabled" => (bool)$user['is_2fa_enabled']
            ],
            "notifications" => $notifications,
            "settings" => $settings
        ]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
?>