<?php
session_start();
require_once 'includes/config.php'; // Votre fichier de connexion PDO

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = htmlspecialchars($_POST['nom']);
    $prenom = htmlspecialchars($_POST['prenom']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = password_hash($_POST['mot_de_passe'], PASSWORD_BCRYPT);
    $role = $_POST['role'];
    $specialite = ($role === 'medecin') ? htmlspecialchars($_POST['specialite']) : null;
    
    // Gestion booléenne pour vos colonnes spécifiques
    $is_medecin = ($role === 'medecin') ? 1 : 0;
    $is_patient = ($role === 'patient') ? 1 : 0;

    // Gestion simplifiée de l'image
    $photo_name = "default.png";
    if (!empty($_FILES['photo']['name'])) {
        $photo_name = time() . '_'. $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/'. $photo_name);
    }

    try {
        $sql = "INSERT INTO users (nom, prenom, email, mot_de_passe, role, specialite, is_medecin, is_patient, photo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $password, $role, $specialite, $is_medecin, $is_patient, $photo_name]);

        echo "Inscription réussie ! <a href='login.php'>Connectez-vous ici</a>";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo "Erreur : Cet email est déjà utilisé.";
        } else {
            echo "Erreur lors de l'inscription : " . $e->getMessage();
        }
    }
}
?>
