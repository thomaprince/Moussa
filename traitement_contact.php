<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = htmlspecialchars($_POST['nom']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $sujet = htmlspecialchars($_POST['sujet']);
    $message = htmlspecialchars($_POST['message']);

    // Logique : On insère le message dans la table 'messages' en type 'prive' destiné à l'admin (ID 1)
    $sql = "INSERT INTO messages (type_message, sujet, contenu, expediteur_id, destinateur_id) 
            VALUES ('prive', ?, ?, 0, 1)"; // 0 peut représenter un visiteur non connecté
    
    $stmt = $pdo->prepare($sql);
    $full_content = "De: $nom ($email)\n\n" . $message;
    
    if($stmt->execute([$sujet, $full_content])) {
        // Notification pour l'admin
        $pdo->query("INSERT INTO notifications (user_id, message, type_notif) VALUES (1, 'Nouveau message de contact reçu', 'message')");
        header('Location: contact.php?sent=1');
    }
}
