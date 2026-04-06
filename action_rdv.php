<?php
require_once 'includes/config.php';

if(isset($_GET['id']) && isset($_GET['action'])) {
    $id = $_GET['id'];
    $action = $_GET['action']; // 'confirme' ou 'refuse'

    // Mise à jour du statut
    $stmt = $pdo->prepare("UPDATE prise_rendez_vous SET statut = ? WHERE id = ?");
    $stmt->execute([$action, $id]);

    // Récupérer l'ID du patient pour la notification
    $stmt = $pdo->prepare("SELECT patient_id, date_rdv FROM prise_rendez_vous WHERE id = ?");
    $stmt->execute([$id]);
    $rdv = $stmt->fetch();

    // Créer la notification pour le patient
    $msg = "Votre rendez-vous du " . $rdv['date_rdv'] . " a été " . $action;
    $pdo->prepare("INSERT INTO notifications (user_id, message, type_notif) VALUES (?, ?, 'rdv')")
        ->execute([$rdv['patient_id'], $msg]);

    header('Location: planning.php?success=1');
}
