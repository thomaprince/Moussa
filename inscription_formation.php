<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header('Location: login.php');
    exit();
}

$formation_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$success = false;
$message = "";

// 1. Récupérer les infos de la formation pour l'affichage
$stmt = $pdo->prepare("SELECT titre, date_evenement, lieu FROM formations WHERE id = ?");
$stmt->execute([$formation_id]);
$formation = $stmt->fetch();

if ($formation) {
    // 2. Vérifier si l'utilisateur est déjà inscrit
    $check = $pdo->prepare("SELECT id FROM inscriptions_formation WHERE formation_id = ? AND user_id = ?");
    $check->execute([$formation_id, $user_id]);
    
    if ($check->fetch()) {
        $message = "Vous êtes déjà inscrit à cette formation.";
        $success = true; // On affiche quand même le succès car l'intention est remplie
    } else {
        // 3. Insertion de l'inscription
        $sql = "INSERT INTO inscriptions_formation (formation_id, user_id, statut_inscription) VALUES (?, ?, 'en_attente')";
        if ($pdo->prepare($sql)->execute([$formation_id, $user_id])) {
            $success = true;
            $message = "Votre demande d'inscription a été envoyée avec succès !";
            
            // Notification pour l'Admin (On suppose l'ID 1 est l'admin)
            $notif_msg = $_SESSION['prenom'] . " s'est inscrit à : " . $formation['titre'];
            $pdo->prepare("INSERT INTO notifications (user_id, message, type_notif) VALUES (1, ?, 'formation')")
                ->execute([$notif_msg]);
        }
    }
} else {
    $message = "Formation introuvable.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation Inscription | SantéConnect</title>
    <script src="https://tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com"/>
    <style>
    @import url('https://googleapis.com');

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: radial-gradient(circle at top right, #e2e8f0, #f8fafc);
    }

    /* Animation du cercle de succès */
    .success-checkmark {
        width: 80px;
        height: 80px;
        margin: 0 auto;
    }
    .check-icon {
        width: 80px;
        height: 80px;
        position: relative;
        border-radius: 50%;
        box-sizing: content-box;
        border: 4px solid #22c55e;
    }
    .check-icon::before {
        top: 3px; left: -2px; width: 30px; transform-origin: 100% 50%; border-radius: 100px 0 0 100px;
    }
    .check-icon::after {
        top: 0; left: 30px; width: 60px; transform-origin: 0 50%; border-radius: 0 100px 100px 0; animation: rotate-circle 4.25s ease-in;
    }

    /* Effet de ticket détachable */
    .ticket-container {
        filter: drop-shadow(0 20px 30px rgba(0, 0, 0, 0.1));
    }
    .ticket-cut-line {
        background-image: radial-gradient(circle at 0 50%, transparent 12px, #f1f5f9 13px), 
                          radial-gradient(circle at 100% 50%, transparent 12px, #f1f5f9 13px);
        height: 24px;
        width: 100%;
        background-color: white;
    }

    @keyframes rotate-circle {
        0% { transform: rotate(-45deg); }
        5% { transform: rotate(-45deg); }
        12% { transform: rotate(-45deg); }
        100% { transform: rotate(-45deg); }
    }

    /* Style d'impression */
    @media print {
        body { background: white; }
        .no-print { display: none; }
        .ticket-container { filter: none; transform: scale(0.9); }
    }
</style>

</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">

    <div class="max-w-md w-full animate__animated animate__fadeInUp">
        
        <!-- Carte de Confirmation Style "Ticket" -->
        <div class="max-w-md w-full ticket-container animate__animated animate__fadeInUp">
    
    <!-- PARTIE HAUTE : Statut -->
    <div class="bg-white rounded-t-[2.5rem] p-10 text-center">
        <?php if($success): ?>
            <div class="success-checkmark mb-6">
                <div class="check-icon flex items-center justify-center">
                    <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Inscription Reçue</h1>
            <p class="text-slate-500 text-sm mt-2 font-medium"><?= $message ?></p>
        <?php else: ?>
            <div class="w-20 h-20 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Oups !</h1>
            <p class="text-slate-500 text-sm mt-2"><?= $message ?></p>
        <?php endif; ?>
    </div>

    <!-- LIGNE DE DÉCOUPE SÉPARATRICE -->
    <div class="ticket-cut-line flex items-center px-6">
        <div class="w-full border-t-2 border-dashed border-slate-100"></div>
    </div>

    <!-- PARTIE BASSE : Détails -->
    <div class="bg-white rounded-b-[2.5rem] p-10 relative">
        <div class="space-y-5">
            <div class="flex justify-between items-start gap-4">
                <span class="text-[10px] uppercase font-black text-slate-400 tracking-[0.2em]">Formation</span>
                <span class="text-sm font-bold text-slate-800 text-right italic leading-tight">"<?= htmlspecialchars($formation['titre']) ?>"</span>
            </div>
            <div class="flex justify-between items-center border-t border-slate-50 pt-4">
                <span class="text-[10px] uppercase font-black text-slate-400 tracking-[0.2em]">Date & Heure</span>
                <span class="text-sm font-bold text-blue-600"><?= date('d M Y • H:i', strtotime($formation['date_evenement'])) ?></span>
            </div>
            <div class="flex justify-between items-center border-t border-slate-50 pt-4">
                <span class="text-[10px] uppercase font-black text-slate-400 tracking-[0.2em]">Lieu</span>
                <span class="text-sm font-bold text-slate-700"><?= htmlspecialchars($formation['lieu']) ?></span>
            </div>
            <div class="flex justify-center pt-6">
                <span class="bg-blue-50 text-blue-600 px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest border border-blue-100 animate-pulse">
                    En attente de validation
                </span>
            </div>
        </div>

        <!-- Boutons d'Action -->
        <div class="mt-12 space-y-3 no-print">
            <a href="formations.php" class="block w-full bg-blue-600 text-white text-center py-4 rounded-2xl font-bold hover:bg-blue-700 transition-all shadow-xl shadow-blue-100 active:scale-95">
                Mes formations
            </a>
            <button onclick="window.print()" class="block w-full border-2 border-slate-100 text-slate-500 py-4 rounded-2xl font-bold hover:bg-slate-50 transition-all flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Imprimer le reçu
            </button>
        </div>
    </div>

    <p class="text-center mt-10 text-[11px] text-slate-400 font-medium no-print">
        ID Inscription : #<?= $user_id ?><?= $formation_id ?> • SantéConnect Security Verified
    </p>
</div>

    </div>

    <script src="https://jsdelivr.net"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const isSuccess = <?= $success ? 'true' : 'false' ?>;
        
        if (isSuccess) {
            // Lancer les confettis
            confetti({
                particleCount: 100,
                spread: 70,
                origin: { y: 0.6 },
                colors: ['#2563eb', '#22c55e', '#ffffff']
            });
        }
    });
</script>

</body>
</html>
