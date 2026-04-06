<?php
session_start();
require_once 'config.php';

// 1. Sécurité : Vérifier si l'utilisateur est un médecin connecté
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'medecin') {
    die("Accès refusé. Vous n'avez pas les autorisations nécessaires.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Récupération et assainissement des données
    $rdv_id = intval($_POST['rdv_id']);
    $note   = htmlspecialchars($_POST['note']);
    $medecin_id = $_SESSION['user_id'];

    // 2. Configuration de l'upload
    $uploadDir = 'uploads/diagnostics/';
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (isset($_FILES['diag_file']) && $_FILES['diag_file']['error'] === UPLOAD_ERR_OK) {
        
        $fileTmpPath = $_FILES['diag_file']['tmp_name'];
        $fileName    = $_FILES['diag_file']['name'];
        $fileSize    = $_FILES['diag_file']['size'];
        $fileType    = $_FILES['diag_file']['type'];
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        // 3. Restrictions de sécurité
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        $maxFileSize = 5 * 1024 * 1024; // 5 Mo

        if (in_array($fileExtension, $allowedExtensions)) {
            if ($fileSize <= $maxFileSize) {
                
                // Générer un nom de fichier unique et sécurisé
                $newFileName = "DIAG_" . bin2hex(random_bytes(8)) . "_" . time() . "." . $fileExtension;
                $dest_path = $uploadDir . $newFileName;

                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    
                    try {
                        // 4. Mise à jour de la base de données
                        // On vérifie aussi que le RDV appartient bien au médecin connecté (sécurité accrue)
                        $sql = "UPDATE prise_rendez_vous 
                                SET note_medical = ?, fichier_diagnostic = ?, statut = 'confirme' 
                                WHERE id = ? AND medecin_id = ?";
                        
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute([$note, $newFileName, $rdv_id, $medecin_id]);

                        // 5. Créer une notification pour le patient
                        $stmtPat = $pdo->prepare("SELECT patient_id FROM prise_rendez_vous WHERE id = ?");
                        $stmtPat->execute([$rdv_id]);
                        $patient = $stmtPat->fetch();

                        if ($patient) {
                            $msg_notif = "Votre médecin a ajouté un nouveau document de diagnostic à votre dossier.";
                            $pdo->prepare("INSERT INTO notifications (user_id, message, type_notif) VALUES (?, ?, 'medecine')")
                                ->execute([$patient['patient_id'], $msg_notif]);
                        }

                        // Redirection avec succès
                        header('Location: diagnostic.php?status=success');
                        exit();

                    } catch (PDOException $e) {
                        die("Erreur base de données : " . $e->getMessage());
                    }

                } else {
                    header('Location: diagnostic.php?status=error_upload');
                }
            } else {
                header('Location: diagnostic.php?status=error_size');
            }
        } else {
            header('Location: diagnostic.php?status=error_extension');
        }
    } else {
        header('Location: diagnostic.php?status=error_file');
    }
} else {
    header('Location: diagnostic.php');
}
?>
