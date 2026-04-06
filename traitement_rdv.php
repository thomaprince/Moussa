<?php
require_once 'includes/config.php';

// 1. Logique de traitement
$success = false;
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $patient_id = $_SESSION['user_id'];
    $medecin_id = $_POST['medecin_id'];
    $date_rdv   = $_POST['date_rdv'];
    $heure_rdv  = $_POST['heure_rdv'];
    $motif      = htmlspecialchars($_POST['motif']);

    try {
        $sql = "INSERT INTO prise_rendez_vous (patient_id, medecin_id, date_rdv, heure_rdv, motif, statut) 
                VALUES (?, ?, ?, ?, ?, 'en_attente')";
        $stmt = $pdo->prepare($sql);
        
        if($stmt->execute([$patient_id, $medecin_id, $date_rdv, $heure_rdv, $motif])) {
            $success = true;
            
            // Notification automatique pour le médecin (Optionnel mais Pro)
            $msg_notif = "Nouveau rendez-vous demandé pour le " . date('d/m/Y', strtotime($date_rdv));
            $pdo->prepare("INSERT INTO notifications (user_id, message, type_notif) VALUES (?, ?, 'rdv')")
                ->execute([$medecin_id, $msg_notif]);
        }
    } catch (Exception $e) {
        $error_message = "Une erreur technique est survenue. Veuillez réessayer.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statut du Rendez-vous | SantéConnect</title>
    <script src="https://tailwindcss.com"></script>
    <!-- Animation Library -->
    <link rel="stylesheet" href="https://cloudflare.com"/>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">

    <div class="max-w-md w-full bg-white rounded-[2.5rem] shadow-2xl p-10 text-center animate__animated animate__zoomIn">
        
        <?php if($success): ?>
            <!-- Icone Succès Animée -->
            <div class="w-24 h-24 bg-green-100 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg xmlns="http://w3.org" class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Demande envoyée !</h1>
            <p class="text-gray-500 mb-8">Votre demande de rendez-vous a bien été transmise au médecin. Vous recevrez une notification dès sa validation.</p>
            
            <div class="bg-slate-50 rounded-2xl p-4 mb-8 text-left border border-dashed border-gray-200">
                <p class="text-xs text-gray-400 uppercase font-bold tracking-wider mb-1">Récapitulatif</p>
                <p class="text-gray-700 font-medium">📅 <?= date('d F Y', strtotime($date_rdv)) ?></p>
                <p class="text-gray-700 font-medium">⏰ <?= $heure_rdv ?></p>
            </div>

            <a href="dashboard.php" class="inline-block w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-2xl shadow-lg shadow-blue-200 transition-all transform hover:scale-105">
                Retour au Tableau de bord
            </a>

        <?php else: ?>
            <!-- Icone Erreur -->
            <div class="w-24 h-24 bg-red-100 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg xmlns="http://w3.org" class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Oups...</h1>
            <p class="text-gray-500 mb-8"><?= $error_message ?: "Accès non autorisé." ?></p>
            
            <a href="annuaire.php" class="inline-block w-full bg-gray-800 hover:bg-gray-900 text-white font-bold py-4 rounded-2xl transition-all">
                Réessayer
            </a>
        <?php endif; ?>

    </div>

    <!-- Script pour redirection automatique après 5 secondes si succès -->
    <?php if($success): ?>
    <script>
        setTimeout(() => {
            window.location.href = 'dashboard.php';
        }, 5000);
    </script>
    <?php endif; ?>

</body>
</html>
