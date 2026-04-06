<?php
session_start();
require_once 'includes/config.php';

echo "<h2>Debug Messages</h2>";

// Tous les messages privés
echo "<h3>Messages PRIVÉS (ne devraient PAS être dans le forum) :</h3>";
$stmt = $pdo->query("
    SELECT m.id, m.contenu, m.type_message, m.expediteur_id, m.destinataire_id,
           u1.nom as expediteur, u2.nom as destinataire
    FROM messages m
    JOIN users u1 ON m.expediteur_id = u1.id
    LEFT JOIN users u2 ON m.destinataire_id = u2.id
    WHERE m.type_message = 'prive'
    LIMIT 10
");
$prives = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($prives);
echo "</pre>";

// Messages qui apparaissent dans le forum (requête actuelle)
echo "<h3>Messages qui apparaissent actuellement dans le FORUM :</h3>";
$stmt = $pdo->query("
    SELECT m.id, m.contenu, m.type_message, m.expediteur_id, m.destinataire_id
    FROM messages m
    WHERE m.type_message = 'forum'
    LIMIT 10
");
$forums = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($forums);
echo "</pre>";

// Messages suspects (type forum mais avec destinataire)
echo "<h3>Messages suspects (type='forum' mais avec destinataire) :</h3>";
$stmt = $pdo->query("
    SELECT m.id, m.contenu, m.type_message, m.expediteur_id, m.destinataire_id
    FROM messages m
    WHERE m.type_message = 'forum'
    AND m.destinataire_id IS NOT NULL
    AND m.destinataire_id != 0
");
$suspects = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($suspects);
echo "</pre>";
?>