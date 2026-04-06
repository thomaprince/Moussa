<?php
require_once 'includes/config.php';
session_start();

if (!isset($_SESSION['user_id'])) exit;

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. Sauvegarder un message
if ($action == 'send' && !empty($_POST['message'])) {
    $stmt = $pdo->prepare("INSERT INTO messages (user_id, message, date_envoi) VALUES (?, ?, NOW())");
    $stmt->execute([$_SESSION['user_id'], $_POST['message']]);
}

if ($action == 'fetch') {
    // On récupère le prénom ET le rôle pour la distinction visuelle
    $stmt = $pdo->query("SELECT m.*, u.prenom, u.role 
                         FROM messages m 
                         JOIN users u ON m.user_id = u.id 
                         ORDER BY date_envoi ASC LIMIT 50");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}
