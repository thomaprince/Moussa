<?php
session_start();
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $nom = htmlspecialchars($_POST['nom']);
    $prenom = htmlspecialchars($_POST['prenom']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $telephone = htmlspecialchars($_POST['telephone']);
    $adresse = htmlspecialchars($_POST['adresse']);
    $specialite = isset($_POST['specialite']) ? htmlspecialchars($_POST['specialite']) : null;

    // Gestion de la nouvelle photo
    if (!empty($_FILES['photo']['name'])) {
        $photoName = time() . '_' . $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photoName);
        
        // Mise à jour SQL avec photo
        $sql = "UPDATE users SET nom=?, prenom=?, email=?, telephone=?, adresse=?, specialite=?, photo=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $specialite, $photoName, $user_id]);
        $_SESSION['photo'] = $photoName; // Mettre à jour la session pour la sidebar
    } else {
        // Mise à jour SQL sans changer la photo
        $sql = "UPDATE users SET nom=?, prenom=?, email=?, telephone=?, adresse=?, specialite=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $specialite, $user_id]);
    }

    // Mettre à jour les variables de session nom/prenom
    $_SESSION['nom'] = $nom;
    $_SESSION['prenom'] = $prenom;

    header('Location: profil.php?success=1');
}
