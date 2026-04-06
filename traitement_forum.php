<?php
session_start();
require_once 'includes/config.php';

// Sécurité : On vérifie que l'utilisateur est connecté et que le formulaire est envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    
    $user_id = $_SESSION['user_id'];
    $sujet   = trim($_POST['sujet']);
    $contenu = trim($_POST['contenu']);
    $fichier_nom = null;

    // Gestion de l'upload de fichier (si présent)
    if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === 0) {
        $upload_dir = 'uploads/forum/';
        
        // Créer le dossier s'il n'existe pas
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $extension = pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION);
        $fichier_nom = bin2hex(random_bytes(10)) . '.' . $extension; // Nom unique
        $destination = $upload_dir . $fichier_nom;

        move_uploaded_file($_FILES['fichier']['tmp_name'], $destination);
    }

    // Insertion dans la base de données
    try {
        $query = "INSERT INTO messages (expediteur_id, sujet, contenu, fichier, type_message, date_envoi) 
                  VALUES (?, ?, ?, ?, 'forum', NOW())";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$user_id, $sujet, $contenu, $fichier_nom]);

        // Redirection vers le forum avec succès
        header('Location: forum.php?success=1');
        exit();

    } catch (PDOException $e) {
        die("Erreur lors de la publication : " . $e->getMessage());
    }
} else {
    // Si accès direct au fichier sans POST
    header('Location: forum.php');
    exit();
}
