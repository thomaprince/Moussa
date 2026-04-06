<?php
// 1. Initialisation de la session si elle n'existe pas
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Paramètres de connexion (Vérifiez bien le nom de votre base !)
$host   = 'localhost';
$user   = 'root';
$dbname ='forum_medical';
$pass   = '';

try {
    // 3. Création de la connexion PDO
    // On définit $pdo ET $db pour être compatible avec tous vos scripts
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    
    // 4. Configuration des erreurs
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    $db = $pdo; // Alias pour éviter l'erreur "Undefined variable $db"

} catch (PDOException $e) {
    // En cas d'erreur, on affiche le message proprement
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
