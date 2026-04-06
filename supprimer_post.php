<?php
session_start();
require_once 'includes/config.php';

if(isset($_GET['id']) && isset($_SESSION['user_id'])) {
    $id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // Sécurité : On ne supprime que si le message appartient bien à l'utilisateur connecté
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND expediteur_id = ?");
    $stmt->execute([$id, $user_id]);
}

header('Location: dashboard.php?deleted=1');
exit();
