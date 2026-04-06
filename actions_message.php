<?php
session_start();
require_once 'includes/config.php';

if(isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = intval($_GET['id']);
    $del = $pdo->prepare("DELETE FROM messages WHERE id = ? AND expediteur_id = ?");
    $del->execute([$id, $_SESSION['user_id']]);
    echo "deleted";
}
