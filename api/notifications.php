<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($action === 'check') {
    // Compter les messages non lus
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count,
               SUM(CASE WHEN n.created_at > DATE_SUB(NOW(), INTERVAL 5 SECOND) THEN 1 ELSE 0 END) as new
        FROM notifications n
        WHERE n.user_id = ? AND n.is_read = 0
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'unread_count' => $result['count'],
        'new_messages' => $result['new'] > 0
    ]);
} elseif ($action === 'get_all') {
    $stmt = $pdo->prepare("
        SELECT n.*, m.contenu, u.nom, u.prenom
        FROM notifications n
        JOIN messages m ON n.message_id = m.id
        JOIN users u ON m.expediteur_id = u.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'notifications' => $notifications]);
}