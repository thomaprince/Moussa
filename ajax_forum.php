<?php
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $sujet = htmlspecialchars($_POST['sujet']);
    $contenu = htmlspecialchars($_POST['contenu']);
    $user_id = $_SESSION['user_id'];

    $sql = "INSERT INTO messages (type_message, sujet, contenu, expediteur_id) VALUES ('forum', ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    if($stmt->execute([$sujet, $contenu, $user_id])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}
