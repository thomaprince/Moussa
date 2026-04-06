<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/config.php';

// Vérification médecin uniquement
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'medecin') {
    header('Location: login.php');
    exit();
}

// Connexion BDD
if (!isset($pdo)) {
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=votre_base;charset=utf8mb4', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("Erreur connexion : " . $e->getMessage());
    }
}

$medecin_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// ========== CONFIRMER/ANNULER RENDEZ-VOUS ==========
if (isset($_GET['action']) && isset($_GET['rdv_id'])) {
    $rdv_id = intval($_GET['rdv_id']);
    $action = $_GET['action'];
    
    if (in_array($action, ['confirmer', 'annuler'])) {
        $nouveau_statut = ($action === 'confirmer') ? 'confirme' : 'annule';
        
        try {
            $check = $pdo->prepare("SELECT id_patient FROM rendez_vous WHERE id = ? AND id_medecin = ?");
            $check->execute([$rdv_id, $medecin_id]);
            $patient = $check->fetch();
            
            if ($patient) {
                $stmt = $pdo->prepare("UPDATE rendez_vous SET statut = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$nouveau_statut, $rdv_id]);
                
                $type_notif = ($action === 'confirmer') ? 'rdv_confirme' : 'rdv_annule';
                $msg_notif = ($action === 'confirmer') 
                    ? "Votre rendez-vous a été confirmé par le Dr. " . $_SESSION['nom']
                    : "Votre rendez-vous a été annulé par le Dr. " . $_SESSION['nom'];
                
                $notif = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, reference_id, message, date_creation, lu) 
                    VALUES (?, ?, ?, ?, NOW(), 'non')
                ");
                $notif->execute([$patient['id_patient'], $type_notif, $rdv_id, $msg_notif]);
                
                $success_message = ($action === 'confirmer') ? "Rendez-vous confirmé !" : "Rendez-vous annulé.";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur : " . $e->getMessage();
        }
    }
}

// ========== MODIFIER DATE RDV ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier_rdv') {
    $rdv_id = intval($_POST['rdv_id'] ?? 0);
    $nouvelle_date = $_POST['nouvelle_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    if ($rdv_id > 0 && !empty($nouvelle_date)) {
        try {
            $check = $pdo->prepare("SELECT id_patient FROM rendez_vous WHERE id = ? AND id_medecin = ?");
            $check->execute([$rdv_id, $medecin_id]);
            $patient = $check->fetch();
            
            if ($patient) {
                $stmt = $pdo->prepare("
                    UPDATE rendez_vous 
                    SET date_rdv = ?, notes = ?, statut = 'confirme', updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$nouvelle_date, $notes, $rdv_id]);
                
                $notif = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, reference_id, message, date_creation, lu) 
                    VALUES (?, 'rdv_modifie', ?, ?, NOW(), 'non')
                ");
                $notif->execute([$patient['id_patient'], $rdv_id, "Votre rendez-vous a été modifié"]);
                
                $success_message = "Rendez-vous mis à jour !";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur modification : " . $e->getMessage();
        }
    }
}

// ========== SUPPRIMER RDV ==========
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $rdv_id = intval($_GET['delete']);
    
    $stmt = $pdo->prepare("DELETE FROM rendez_vous WHERE id = ? AND id_medecin = ?");
    $stmt->execute([$rdv_id, $medecin_id]);
    
    $success_message = "Rendez-vous supprimé.";
    header('Location: planning.php');
    exit();
}

// ========== ENVOYER DOSSIER MÉDICAL ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'envoyer_dossier') {
    $patient_id = intval($_POST['patient_id'] ?? 0);
    $email_patient = $_POST['email_patient'] ?? '';
    $resultats = trim($_POST['resultats'] ?? '');
    $nom_patient = $_POST['nom_patient'] ?? '';
    
    if ($patient_id > 0 && !empty($email_patient) && !empty($resultats)) {
        // Sauvegarder dans messages
        $stmt = $pdo->prepare("
            INSERT INTO messages (type_message, titre, contenu, expediteur_id, destinataire_id, date_envoi, lu) 
            VALUES ('prive', ?, ?, ?, ?, NOW(), 'non')
        ");
        $stmt->execute([
            "Dossier médical - " . date('d/m/Y'), 
            "RÉSULTATS:\n" . $resultats . "\n\nEnvoyé par email à: " . $email_patient, 
            $medecin_id, 
            $patient_id
        ]);
        
        $success_message = "Dossier médical envoyé à " . htmlspecialchars($email_patient) . " !";
    }
}

// ========== RÉCUPÉRATION DES RDV ==========
$statut_filtre = $_GET['statut'] ?? 'tous';

$sql = "
    SELECT r.*, 
           u.nom, u.prenom, u.email, u.telephone, u.photo
    FROM rendez_vous r
    JOIN users u ON r.id_patient = u.id
    WHERE r.id_medecin = ?
";

if ($statut_filtre !== 'tous') {
    $sql .= " AND r.statut = ?";
}

$sql .= " ORDER BY r.date_rdv " . ($statut_filtre === 'confirme' ? 'ASC' : 'DESC');

$stmt = $pdo->prepare($sql);
$params = [$medecin_id];
if ($statut_filtre !== 'tous') {
    $params[] = $statut_filtre;
}
$stmt->execute($params);
$rendez_vous = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as attente,
        SUM(CASE WHEN statut = 'confirme' THEN 1 ELSE 0 END) as confirmes,
        SUM(CASE WHEN statut = 'annule' THEN 1 ELSE 0 END) as annules
    FROM rendez_vous 
    WHERE id_medecin = ?
");
$stats->execute([$medecin_id]);
$statistiques = $stats->fetch(PDO::FETCH_ASSOC);

// Notifications
$nb_notifications = 0;
try {
    $notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 'non'");
    $notif->execute([$medecin_id]);
    $nb_notifications = $notif->fetchColumn();
} catch (PDOException $e) {}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planning Médical | SantéConnect</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; }
        .sidebar { background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%); }
        .stat-card { background: white; border-radius: 20px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); transition: all 0.3s ease; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        .rdv-card { background: white; border-radius: 20px; border-left: 4px solid; transition: all 0.3s ease; }
        .rdv-card:hover { transform: translateX(4px); box-shadow: 0 10px 30px -10px rgba(0,0,0,0.1); }
        .rdv-en_attente { border-color: #f59e0b; }
        .rdv-confirme { border-color: #10b981; }
        .rdv-annule { border-color: #ef4444; }
        .btn-confirm { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; }
        .btn-cancel { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; }
        .btn-edit { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; }
        .btn-dossier { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); z-index: 100; align-items: center; justify-content: center; padding: 20px; }
        .modal.active { display: flex; }
        .modal-content { background: white; border-radius: 24px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; animation: modalSlide 0.3s ease; }
        @keyframes modalSlide { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="h-screen overflow-hidden flex">

    <!-- Sidebar -->
    <aside class="sidebar w-64 flex-shrink-0 text-white flex flex-col">
        <div class="p-6 border-b border-slate-700">
            <h1 class="text-xl font-black flex items-center gap-2">
                <i class="fas fa-user-md text-blue-400"></i>
                Espace Médecin
            </h1>
        </div>
        
        <nav class="flex-1 p-4 space-y-2">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-home w-5"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="planning.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-600 text-white">
                <i class="fas fa-calendar-alt w-5"></i>
                <span>Mon Planning</span>
                <?php if($statistiques['attente'] > 0): ?>
                    <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $statistiques['attente'] ?></span>
                <?php endif; ?>
            </a>
            <a href="messagerie.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-envelope w-5"></i>
                <span>Messagerie</span>
                <?php if($nb_notifications > 0): ?>
                    <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $nb_notifications ?></span>
                <?php endif; ?>
            </a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-comments w-5"></i>
                <span>Forum</span>
            </a>
        </nav>
        
        <div class="p-4 border-t border-slate-700">
            <div class="flex items-center gap-3 mb-4">
                <img src="uploads/profiles/<?= htmlspecialchars($_SESSION['photo'] ?? 'default_profile.png') ?>" 
                     class="w-10 h-10 rounded-xl object-cover">
                <div>
                    <p class="font-bold text-sm">Dr. <?= htmlspecialchars($_SESSION['nom']) ?></p>
                    <p class="text-xs text-slate-400"><?= htmlspecialchars($_SESSION['specialite'] ?? 'Médecin') ?></p>
                </div>
            </div>
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-red-600/20 text-red-400 hover:text-red-300 transition-all">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto p-6 lg:p-10">
        <div class="max-w-6xl mx-auto">
            
            <!-- Header -->
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-black text-slate-900">Mon Planning</h1>
                    <p class="text-slate-500 mt-1">Gérez vos rendez-vous et consultations</p>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-slate-500">
                        <i class="fas fa-clock mr-2"></i>
                        <?= date('d M Y') ?>
                    </span>
                </div>
            </div>

            <!-- Messages -->
            <?php if($success_message): ?>
                <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-700">
                    <i class="fas fa-check-circle text-xl"></i>
                    <span class="font-semibold"><?= htmlspecialchars($success_message) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if($error_message): ?>
                <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-center gap-3 text-rose-700">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                    <span class="font-semibold"><?= htmlspecialchars($error_message) ?></span>
                </div>
            <?php endif; ?>

            <!-- Statistiques -->
            <div class="grid md:grid-cols-4 gap-6 mb-8">
                <div class="stat-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-slate-500 text-sm font-medium">Total RDV</span>
                        <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center text-blue-600">
                            <i class="fas fa-calendar"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-black text-slate-900"><?= $statistiques['total'] ?></p>
                </div>
                
                <div class="stat-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-slate-500 text-sm font-medium">En attente</span>
                        <div class="w-10 h-10 bg-amber-100 rounded-xl flex items-center justify-center text-amber-600">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-black text-amber-600"><?= $statistiques['attente'] ?></p>
                </div>
                
                <div class="stat-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-slate-500 text-sm font-medium">Confirmés</span>
                        <div class="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center text-emerald-600">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-black text-emerald-600"><?= $statistiques['confirmes'] ?></p>
                </div>
                
                <div class="stat-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-slate-500 text-sm font-medium">Annulés</span>
                        <div class="w-10 h-10 bg-rose-100 rounded-xl flex items-center justify-center text-rose-600">
                            <i class="fas fa-times"></i>
                        </div>
                    </div>
                    <p class="text-3xl font-black text-rose-600"><?= $statistiques['annules'] ?></p>
                </div>
            </div>

            <!-- Filtres -->
            <div class="flex flex-wrap gap-3 mb-6">
                <a href="?statut=tous" class="px-6 py-3 rounded-xl font-semibold text-sm transition-all <?= $statut_filtre === 'tous' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
                    Tous les RDV
                </a>
                <a href="?statut=en_attente" class="px-6 py-3 rounded-xl font-semibold text-sm transition-all <?= $statut_filtre === 'en_attente' ? 'bg-amber-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
                    En attente <?= $statistiques['attente'] > 0 ? '('.$statistiques['attente'].')' : '' ?>
                </a>
                <a href="?statut=confirme" class="px-6 py-3 rounded-xl font-semibold text-sm transition-all <?= $statut_filtre === 'confirme' ? 'bg-emerald-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
                    Confirmés
                </a>
                <a href="?statut=annule" class="px-6 py-3 rounded-xl font-semibold text-sm transition-all <?= $statut_filtre === 'annule' ? 'bg-rose-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
                    Annulés
                </a>
            </div>

            <!-- Liste des RDV -->
            <div class="space-y-4">
                <?php if(empty($rendez_vous)): ?>
                    <div class="text-center py-16 bg-white rounded-3xl">
                        <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-calendar-check text-3xl text-slate-400"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-700 mb-2">Aucun rendez-vous</h3>
                        <p class="text-slate-500">Les patients pourront prendre rendez-vous via l'annuaire.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($rendez_vous as $rdv): ?>
                    <div class="rdv-card rdv-<?= $rdv['statut'] ?> p-6">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            
                            <!-- Info patient -->
                            <div class="flex items-center gap-4">
                                <img src="uploads/profiles/<?= htmlspecialchars($rdv['photo'] ?? 'default_profile.png') ?>" 
                                     class="w-14 h-14 rounded-2xl object-cover">
                                <div>
                                    <h3 class="font-bold text-lg text-slate-900">
                                        <?= htmlspecialchars($rdv['prenom'] . ' ' . $rdv['nom']) ?>
                                    </h3>
                                    <div class="flex items-center gap-3 text-sm text-slate-500 mt-1">
                                        <span><i class="fas fa-phone mr-1"></i><?= htmlspecialchars($rdv['telephone'] ?? 'N/A') ?></span>
                                        <span><i class="fas fa-envelope mr-1"></i><?= htmlspecialchars($rdv['email'] ?? 'N/A') ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Info RDV -->
                            <div class="lg:text-center">
                                <p class="text-2xl font-black text-slate-900">
                                    <?= date('H:i', strtotime($rdv['date_rdv'])) ?>
                                </p>
                                <p class="text-sm text-slate-500">
                                    <?= date('d M Y', strtotime($rdv['date_rdv'])) ?>
                                </p>
                                <span class="inline-block mt-2 px-3 py-1 rounded-full text-xs font-bold
                                    <?= $rdv['statut'] === 'en_attente' ? 'bg-amber-100 text-amber-700' : 
                                       ($rdv['statut'] === 'confirme' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700') ?>">
                                    <?= $rdv['statut'] === 'en_attente' ? 'En attente' : 
                                       ($rdv['statut'] === 'confirme' ? 'Confirmé' : 'Annulé') ?>
                                </span>
                            </div>
                            
                            <!-- Motif -->
                            <div class="lg:flex-1 lg:max-w-xs">
                                <p class="text-sm text-slate-600 line-clamp-2">
                                    <span class="font-semibold">Motif:</span> <?= htmlspecialchars($rdv['motif'] ?? 'Non spécifié') ?>
                                </p>
                                <?php if($rdv['notes']): ?>
                                    <p class="text-xs text-slate-400 mt-1">
                                        <span class="font-semibold">Notes:</span> <?= htmlspecialchars($rdv['notes']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Actions -->
                            <div class="flex flex-wrap gap-2">
                                <?php if($rdv['statut'] === 'en_attente'): ?>
                                    <a href="?action=confirmer&rdv_id=<?= $rdv['id'] ?>" 
                                       class="btn-confirm px-4 py-2 rounded-xl text-sm font-bold hover:opacity-90 transition-all flex items-center gap-2">
                                        <i class="fas fa-check"></i>Confirmer
                                    </a>
                                    <a href="?action=annuler&rdv_id=<?= $rdv['id'] ?>" 
                                       onclick="return confirm('Annuler ce rendez-vous ?')"
                                       class="btn-cancel px-4 py-2 rounded-xl text-sm font-bold hover:opacity-90 transition-all flex items-center gap-2">
                                        <i class="fas fa-times"></i>Refuser
                                    </a>
                                <?php endif; ?>
                                
                                <?php if($rdv['statut'] === 'confirme'): ?>
                                    <button onclick="openEditModal(<?= $rdv['id'] ?>, '<?= $rdv['date_rdv'] ?>', '<?= htmlspecialchars(addslashes($rdv['notes'] ?? '')) ?>')" 
                                            class="btn-edit px-4 py-2 rounded-xl text-sm font-bold hover:opacity-90 transition-all flex items-center gap-2">
                                        <i class="fas fa-edit"></i>Modifier
                                    </button>
                                    
                                    <button onclick="openDossierModal(<?= $rdv['id_patient'] ?>, '<?= htmlspecialchars($rdv['email']) ?>', '<?= htmlspecialchars($rdv['nom'] . ' ' . $rdv['prenom']) ?>')" 
                                            class="btn-dossier px-4 py-2 rounded-xl text-sm font-bold hover:opacity-90 transition-all flex items-center gap-2">
                                        <i class="fas fa-file-medical"></i>Dossier
                                    </button>
                                <?php endif; ?>
                                
                                <a href="?delete=<?= $rdv['id'] ?>" onclick="return confirm('Supprimer définitivement ?')" 
                                   class="bg-slate-200 text-slate-600 px-4 py-2 rounded-xl text-sm font-bold hover:bg-slate-300 transition-all">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Modifier RDV -->
    <div id="edit-modal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-100 bg-gradient-to-r from-blue-500 to-cyan-500 text-white rounded-t-3xl">
                <h3 class="text-xl font-bold">Modifier le rendez-vous</h3>
                <p class="text-blue-100 text-sm">Changer la date ou ajouter des notes</p>
            </div>
            
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="modifier_rdv">
                <input type="hidden" name="rdv_id" id="edit-rdv-id">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Nouvelle date et heure</label>
                    <input type="datetime-local" name="nouvelle_date" id="edit-date" required
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Notes médicales</label>
                    <textarea name="notes" id="edit-notes" rows="4" placeholder="Observations, traitement..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none resize-none"></textarea>
                </div>
                
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeModal('edit-modal')" class="flex-1 py-3 rounded-xl font-semibold text-slate-600 hover:bg-slate-100">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 bg-blue-500 text-white py-3 rounded-xl font-bold hover:bg-blue-600">
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Dossier Médical -->
    <div id="dossier-modal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-100 bg-gradient-to-r from-violet-500 to-purple-500 text-white rounded-t-3xl">
                <h3 class="text-xl font-bold">Envoyer le dossier médical</h3>
                <p class="text-violet-100 text-sm" id="dossier-patient-nom"></p>
            </div>
            
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="envoyer_dossier">
                <input type="hidden" name="patient_id" id="dossier-patient-id">
                <input type="hidden" name="email_patient" id="dossier-email">
                <input type="hidden" name="nom_patient" id="dossier-nom">
                
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 flex items-center gap-3">
                    <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                    <p class="text-sm text-blue-700">
                        Le dossier sera envoyé par email et sauvegardé dans la messagerie privée du patient.
                    </p>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Résultats et observations</label>
                    <textarea name="resultats" required rows="6" placeholder="Résultats d'analyses, diagnostic, traitement prescrit, recommandations..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-violet-500 outline-none resize-none"></textarea>
                </div>
                
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeModal('dossier-modal')" class="flex-1 py-3 rounded-xl font-semibold text-slate-600 hover:bg-slate-100">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 bg-violet-500 text-white py-3 rounded-xl font-bold hover:bg-violet-600 flex items-center justify-center gap-2">
                        <i class="fas fa-paper-plane"></i>
                        Envoyer par email
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(rdvId, date, notes) {
            document.getElementById('edit-rdv-id').value = rdvId;
            document.getElementById('edit-date').value = date.replace(' ', 'T');
            document.getElementById('edit-notes').value = notes;
            document.getElementById('edit-modal').classList.add('active');
        }
        
        function openDossierModal(patientId, email, nom) {
            document.getElementById('dossier-patient-id').value = patientId;
            document.getElementById('dossier-email').value = email;
            document.getElementById('dossier-nom').value = nom;
            document.getElementById('dossier-patient-nom').textContent = 'Patient: ' + nom + ' • ' + email;
            document.getElementById('dossier-modal').classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) closeModal(this.id);
            });
        });
    </script>
</body>
</html>