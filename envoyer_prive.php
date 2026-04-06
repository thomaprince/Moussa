<?php
// 1. Initialisation de la session et de la configuration
session_start();
require_once 'includes/config.php';

// 2. Vérification de la méthode de soumission et de la connexion utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    
    // 3. Récupération et nettoyage des données reçues
    $expediteur_id   = $_SESSION['user_id'];
    $destinataire_id = isset($_POST['destinataire_id']) ? (int)$_POST['destinataire_id'] : 0;
    $contenu         = isset($_POST['contenu']) ? trim((string)$_POST['contenu']) : '';

    // 4. Validation minimale (ne pas envoyer de message vide ou à soi-même)
    if ($destinataire_id > 0 && !empty($contenu) && $destinataire_id !== $expediteur_id) {
        
        try {
            // 5. Insertion du message dans la base de données
            $query = "INSERT INTO messages (expediteur_id, destinataire_id, contenu, type_message, date_envoi, lu) 
                      VALUES (?, ?, ?, 'prive', NOW(), 0)";
            
            $stmt = $pdo->prepare($query);
            $success = $stmt->execute([$expediteur_id, $destinataire_id, $contenu]);

            // 6. Gestion de la réponse selon le mode d'envoi
            // Si la requête est en AJAX (JavaScript)
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                echo "success";
                exit();
            } 
            
            // Si c'est un envoi de formulaire classique (Redirection)
            header("Location: messagerie.php?id=" . $destinataire_id . "&sent=1");
            exit();

        } catch (PDOException $e) {
            // En cas d'erreur SQL
            error_log("Erreur d'envoi de message : " . $e->getMessage());
            echo "error_db";
            exit();
        }
    } else {
        // Données invalides
        echo "invalid_data";
        if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header("Location: messagerie.php?error=invalid");
        }
        exit();
    }
} else {
    // Accès interdit ou direct au fichier
    header('Location: login.php');
    exit();
}
