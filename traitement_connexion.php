<?php
session_start();
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email_saisi = trim($_POST['email']);
    $mdp_saisi = $_POST['mot_de_passe'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email_saisi]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp_saisi, $user['mot_de_passe'])) {
            // ✅ Connexion réussie : On stocke les infos
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            // Redirection vers le dashboard
            header('Location: dashboard.php');
            exit();
        } else {
            // ❌ Échec : Redirection avec message d'erreur
            header('Location: login.php?error=1');
            exit();
        }
    } catch (PDOException $e) {
        die("Erreur système : " . $e->getMessage());
    }
}