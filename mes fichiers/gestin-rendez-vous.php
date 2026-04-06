<?php
session_start();
require_once 'includes/config.php';

// Vérification sécurité : uniquement médecin ou admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'medecin' && $_SESSION['role'] !== 'admin')) {
    header('Location: login.php?error=unauthorized');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$success_message = '';
$error_message = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Modifier le statut
    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $rdv_id = intval($_POST['rdv_id']);
        $new_status = $_POST['status'];
        $notes = trim($_POST['notes'] ?? '');
        
        $valid_status = ['en_attente', 'confirme', 'annule', 'refuse'];
        
        if (in_array($new_status, $valid_status)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE rendez_vous 
                    SET statut = ?, notes = ?, updated_at = NOW() 
                    WHERE id = ? AND id_medecin = ?
                ");
                $stmt->execute([$new_status, $notes, $rdv_id, $user_id]);
                
                // Envoyer notification au patient
                if ($stmt->rowCount() > 0) {
                    sendStatusNotification($pdo, $rdv_id, $new_status);
                    $success_message = "Statut mis à jour avec succès !";
                }
            } catch (Exception $e) {
                $error_message = "Erreur lors de la mise à jour.";
            }
        }
    }
    
    // Supprimer un RDV
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $rdv_id = intval($_POST['rdv_id']);
        
        try {
            // Récupérer infos avant suppression pour notification
            $stmt = $pdo->prepare("SELECT id_patient, date_rdv FROM rendez_vous WHERE id = ? AND id_medecin = ?");
            $stmt->execute([$rdv_id, $user_id]);
            $rdv = $stmt->fetch();
            
            if ($rdv) {
                $stmt = $pdo->prepare("DELETE FROM rendez_vous WHERE id = ? AND id_medecin = ?");
                $stmt->execute([$rdv_id, $user_id]);
                
                // Envoyer notification de suppression
                sendDeletionNotification($pdo, $rdv['id_patient'], $rdv['date_rdv']);
                $success_message = "Rendez-vous supprimé avec succès !";
            }
        } catch (Exception $e) {
            $error_message = "Erreur lors de la suppression.";
        }
    }
    
    // Envoyer dossier médical par email
    if (isset($_POST['action']) && $_POST['action'] === 'send_dossier') {
        $patient_id = intval($_POST['patient_id']);
        $rdv_id = intval($_POST['rdv_id']);
        
        try {
            // Récupérer les infos du patient et du RDV
            $stmt = $pdo->prepare("
                SELECT u.email, u.nom, u.prenom, r.date_rdv, r.motif, r.notes 
                FROM users u 
                JOIN rendez_vous r ON u.id = r.id_patient 
                WHERE u.id = ? AND r.id = ? AND r.id_medecin = ?
            ");
            $stmt->execute([$patient_id, $rdv_id, $user_id]);
            $data = $stmt->fetch();
            
            if ($data && sendMedicalDossier($data)) {
                $success_message = "Dossier médical envoyé à " . htmlspecialchars($data['email']) . " !";
            } else {
                $error_message = "Erreur lors de l'envoi de l'email.";
            }
        } catch (Exception $e) {
            $error_message = "Erreur: " . $e->getMessage();
        }
    }
}

// Récupération des rendez-vous du médecin avec filtres
$filter_status = $_GET['status'] ?? 'all';
$filter_date = $_GET['date'] ?? '';

try {
    $sql = "
        SELECT r.*, 
               p.nom as patient_nom, 
               p.prenom as patient_prenom, 
               p.email as patient_email,
               p.telephone as patient_telephone,
               p.photo as patient_photo,
               p.date_naissance,
               TIMESTAMPDIFF(YEAR, p.date_naissance, CURDATE()) as age
        FROM rendez_vous r
        JOIN users p ON r.id_patient = p.id
        WHERE r.id_medecin = ?
    ";
    
    $params = [$user_id];
    
    if ($filter_status !== 'all') {
        $sql .= " AND r.statut = ?";
        $params[] = $filter_status;
    }
    
    if (!empty($filter_date)) {
        $sql .= " AND DATE(r.date_rdv) = ?";
        $params[] = $filter_date;
    }
    
    $sql .= " ORDER BY r.date_rdv DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rdvs = $stmt->fetchAll();
    
} catch (Exception $e) {
    $rdvs = [];
    $error_message = "Erreur de chargement des rendez-vous.";
}

// Statistiques
$stats = [
    'total' => count($rdvs),
    'en_attente' => array_filter($rdvs, fn($r) => $r['statut'] === 'en_attente'),
    'confirme' => array_filter($rdvs, fn($r) => $r['statut'] === 'confirme'),
    'annule' => array_filter($rdvs, fn($r) => $r['statut'] === 'annule'),
    'refuse' => array_filter($rdvs, fn($r) => $r['statut'] === 'refuse'),
];

// Fonctions utilitaires
function sendStatusNotification($pdo, $rdv_id, $status) {
    // Créer une notification dans la base ou envoyer email
    $labels = [
        'en_attente' => 'En attente de confirmation',
        'confirme' => 'Confirmé',
        'annule' => 'Annulé',
        'refuse' => 'Refusé'
    ];
    // Implémenter l'envoi d'email ici si nécessaire
    return true;
}

function sendDeletionNotification($pdo, $patient_id, $date_rdv) {
    // Notification de suppression
    return true;
}

function sendMedicalDossier($data) {
    $to = $data['email'];
    $subject = "Votre dossier médical - Consultation du " . date('d/m/Y', strtotime($data['date_rdv']));
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: #2563eb; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .info-box { background: #f3f4f6; padding: 15px; border-radius: 8px; margin: 10px 0; }
            .footer { text-align: center; padding: 20px; color: #6b7280; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Dossier Médical</h1>
            <p>Dr. " . htmlspecialchars($_SESSION['nom'] ?? '') . "</p>
        </div>
        <div class='content'>
            <p>Bonjour " . htmlspecialchars($data['prenom'] . ' ' . $data['nom']) . ",</p>
            <p>Voici le compte-rendu de votre consultation du <strong>" . date('d/m/Y à H:i', strtotime($data['date_rdv'])) . "</strong> :</p>
            
            <div class='info-box'>
                <h3>Motif de la visite</h3>
                <p>" . nl2br(htmlspecialchars($data['motif'])) . "</p>
            </div>
            
            <div class='info-box'>
                <h3>Notes du médecin</h3>
                <p>" . nl2br(htmlspecialchars($data['notes'] ?? 'Aucune note')) . "</p>
            </div>
            
            <p>Pour toute question, n'hésitez pas à nous contacter via la messagerie.</p>
        </div>
        <div class='footer'>
            <p>Cet email a été envoyé automatiquement. Merci de ne pas y répondre directement.</p>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: Cabinet Medical <noreply@santeconnect.fr>' . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Rendez-vous | Médecin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        
        .glass-header { 
            background: rgba(255, 255, 255, 0.9); 
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        }
        
        .rdv-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        .rdv-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.1);
        }

        .status-badge {
            @apply px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider;
        }
        
        .modal {
            animation: modalFadeIn 0.3s ease-out;
        }
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .slide-over {
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); }
            to { transform: translateX(0); }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 flex flex-col lg:ml-72 h-screen overflow-hidden">
        
        <!-- Header -->
        <header class="glass-header h-16 flex items-center justify-between px-8 z-20">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Gestion des Rendez-vous</h1>
                <p class="text-xs text-slate-500">Espace Médecin</p>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-sm text-slate-600">
                    Dr. <?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?>
                </span>
                <div class="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center text-white">
                    <i class="fas fa-user-md"></i>
                </div>
            </div>
        </header>

        <!-- Notifications -->
        <?php if ($success_message): ?>
            <div class="mx-8 mt-4 p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-3 text-emerald-700 animate-pulse">
                <i class="fas fa-check-circle"></i>
                <span class="font-medium"><?= htmlspecialchars($success_message) ?></span>
                <button onclick="this.parentElement.remove()" class="ml-auto text-emerald-500 hover:text-emerald-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="mx-8 mt-4 p-4 bg-red-50 border border-red-200 rounded-xl flex items-center gap-3 text-red-700">
                <i class="fas fa-exclamation-circle"></i>
                <span class="font-medium"><?= htmlspecialchars($error_message) ?></span>
                <button onclick="this.parentElement.remove()" class="ml-auto text-red-500 hover:text-red-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-5 gap-4 p-6">
            <?php 
            $stat_configs = [
                'total' => ['icon' => 'fa-calendar', 'color' => 'blue', 'label' => 'Total'],
                'en_attente' => ['icon' => 'fa-clock', 'color' => 'amber', 'label' => 'En attente'],
                'confirme' => ['icon' => 'fa-check', 'color' => 'emerald', 'label' => 'Confirmés'],
                'annule' => ['icon' => 'fa-times', 'color' => 'red', 'label' => 'Annulés'],
                'refuse' => ['icon' => 'fa-ban', 'color' => 'slate', 'label' => 'Refusés'],
            ];
            foreach ($stat_configs as $key => $config): 
                $count = count($stats[$key]);
                $isActive = $filter_status === $key;
                $bgClass = $isActive ? "bg-{$config['color']}-600 text-white" : "bg-white text-slate-700 hover:bg-{$config['color']}-50";
            ?>
                <a href="?status=<?= $key === 'total' ? 'all' : $key ?>" 
                   class="<?= $bgClass ?> p-4 rounded-2xl border border-slate-200 transition-all shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <i class="fas <?= $config['icon'] ?> text-lg <?= $isActive ? 'text-white' : "text-{$config['color']}-500" ?>"></i>
                        <span class="text-2xl font-bold"><?= $count ?></span>
                    </div>
                    <p class="text-xs font-medium <?= $isActive ? 'text-white/80' : 'text-slate-500' ?>"><?= $config['label'] ?></p>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Filtres -->
        <div class="px-6 pb-4 flex gap-4 items-center">
            <div class="flex-1 relative">
                <i class="fas fa-search absolute left-3 top-3 text-slate-400"></i>
                <input type="text" id="searchPatient" placeholder="Rechercher un patient..." 
                       class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <input type="date" id="filterDate" value="<?= $filter_date ?>" 
                   onchange="window.location.href='?date='+this.value<?= $filter_status !== 'all' ? "+'&status=$filter_status'" : '' ?>"
                   class="px-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-blue-500">
            <?php if ($filter_date || $filter_status !== 'all'): ?>
                <a href="?" class="px-4 py-2 bg-slate-100 text-slate-600 rounded-xl text-sm hover:bg-slate-200 transition">
                    <i class="fas fa-times mr-1"></i> Réinitialiser
                </a>
            <?php endif; ?>
        </div>

        <!-- Liste des RDV -->
        <div class="flex-1 overflow-y-auto px-6 pb-6">
            <?php if (empty($rdvs)): ?>
                <div class="flex flex-col items-center justify-center h-full text-slate-400">
                    <div class="w-24 h-24 bg-slate-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-calendar-alt text-4xl text-slate-300"></i>
                    </div>
                    <p class="text-lg font-medium">Aucun rendez-vous trouvé</p>
                    <p class="text-sm">Les rendez-vous apparaîtront ici</p>
                </div>
            <?php else: ?>
                <div class="grid gap-4">
                    <?php foreach ($rdvs as $rdv): 
                        $status_config = [
                            'en_attente' => ['bg' => 'bg-amber-100', 'text' => 'text-amber-700', 'border' => 'border-amber-200', 'icon' => 'fa-clock'],
                            'confirme' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200', 'icon' => 'fa-check'],
                            'annule' => ['bg' => 'bg-red-100', 'text' => 'text-red-700', 'border' => 'border-red-200', 'icon' => 'fa-times'],
                            'refuse' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'icon' => 'fa-ban'],
                        ];
                        $cfg = $status_config[$rdv['statut']];
                        $date_rdv = new DateTime($rdv['date_rdv']);
                        $now = new DateTime();
                        $is_past = $date_rdv < $now;
                    ?>
                        <div class="rdv-card bg-white rounded-2xl p-6 <?= $is_past ? 'opacity-75' : '' ?>" data-patient="<?= strtolower(htmlspecialchars($rdv['patient_nom'] . ' ' . $rdv['patient_prenom'])) ?>">
                            <div class="flex items-start justify-between">
                                <div class="flex gap-4">
                                    <img src="uploads/profiles/<?= htmlspecialchars($rdv['patient_photo'] ?? 'default_profile.png') ?>" 
                                         alt="" class="w-16 h-16 rounded-2xl object-cover border-2 border-slate-100">
                                    <div>
                                        <h3 class="font-bold text-slate-800 text-lg">
                                            <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
                                        </h3>
                                        <div class="flex items-center gap-2 text-sm text-slate-500 mt-1">
                                            <span><i class="fas fa-birthday-cake text-xs mr-1"></i><?= $rdv['age'] ?> ans</span>
                                            <span>•</span>
                                            <span><i class="fas fa-phone text-xs mr-1"></i><?= htmlspecialchars($rdv['patient_telephone'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="flex items-center gap-3 mt-2">
                                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider <?= $cfg['bg'] ?> <?= $cfg['text'] ?> border <?= $cfg['border'] ?>">
                                                <i class="fas <?= $cfg['icon'] ?> mr-1"></i>
                                                <?= str_replace('_', ' ', $rdv['statut']) ?>
                                            </span>
                                            <?php if ($is_past): ?>
                                                <span class="text-xs text-slate-400 italic">Passé</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-right">
                                    <div class="text-2xl font-bold text-slate-800">
                                        <?= $date_rdv->format('H:i') ?>
                                    </div>
                                    <div class="text-sm text-slate-500">
                                        <?= $date_rdv->format('d M Y') ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Motif -->
                            <div class="mt-4 p-4 bg-slate-50 rounded-xl border border-slate-100">
                                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Motif</p>
                                <p class="text-slate-700 text-sm"><?= nl2br(htmlspecialchars($rdv['motif'])) ?></p>
                            </div>

                            <!-- Notes médicales -->
                            <?php if (!empty($rdv['notes'])): ?>
                                <div class="mt-3 p-4 bg-blue-50 rounded-xl border border-blue-100">
                                    <p class="text-xs font-bold text-blue-400 uppercase tracking-wider mb-1">Notes médicales</p>
                                    <p class="text-slate-700 text-sm"><?= nl2br(htmlspecialchars($rdv['notes'])) ?></p>
                                </div>
                            <?php endif; ?>

                            <!-- Actions -->
                            <div class="mt-4 flex gap-3 pt-4 border-t border-slate-100">
                                <button onclick="openStatusModal(<?= $rdv['id'] ?>, '<?= $rdv['statut'] ?>', '<?= htmlspecialchars(addslashes($rdv['notes'] ?? '')) ?>')" 
                                        class="flex-1 py-2.5 bg-blue-50 text-blue-600 rounded-xl text-sm font-bold hover:bg-blue-100 transition">
                                    <i class="fas fa-edit mr-2"></i>Modifier statut
                                </button>
                                
                                <a href="messagerie.php?contact_id=<?= $rdv['id_patient'] ?>" 
                                   class="flex-1 py-2.5 bg-slate-100 text-slate-700 rounded-xl text-sm font-bold hover:bg-slate-200 transition text-center">
                                    <i class="fas fa-comment-medical mr-2"></i>Message
                                </a>
                                
                                <button onclick="sendDossier(<?= $rdv['id_patient'] ?>, <?= $rdv['id'] ?>)" 
                                        class="flex-1 py-2.5 bg-emerald-50 text-emerald-600 rounded-xl text-sm font-bold hover:bg-emerald-100 transition">
                                    <i class="fas fa-file-medical mr-2"></i>Envoyer dossier
                                </button>
                                
                                <button onclick="confirmDelete(<?= $rdv['id'] ?>)" 
                                        class="px-4 py-2.5 bg-red-50 text-red-600 rounded-xl text-sm font-bold hover:bg-red-100 transition" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Modifier Statut -->
    <div id="statusModal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-8 w-full max-w-md modal shadow-2xl">
            <h3 class="text-xl font-bold text-slate-800 mb-6">Modifier le statut</h3>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="rdv_id" id="modal_rdv_id">
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Nouveau statut</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="en_attente" class="peer sr-only">
                            <div class="p-3 rounded-xl border-2 border-slate-200 text-center peer-checked:border-amber-500 peer-checked:bg-amber-50 transition">
                                <i class="fas fa-clock text-amber-500 mb-1"></i>
                                <p class="text-xs font-bold">En attente</p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="confirme" class="peer sr-only">
                            <div class="p-3 rounded-xl border-2 border-slate-200 text-center peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition">
                                <i class="fas fa-check text-emerald-500 mb-1"></i>
                                <p class="text-xs font-bold">Confirmé</p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="annule" class="peer sr-only">
                            <div class="p-3 rounded-xl border-2 border-slate-200 text-center peer-checked:border-red-500 peer-checked:bg-red-50 transition">
                                <i class="fas fa-times text-red-500 mb-1"></i>
                                <p class="text-xs font-bold">Annulé</p>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="refuse" class="peer sr-only">
                            <div class="p-3 rounded-xl border-2 border-slate-200 text-center peer-checked:border-slate-500 peer-checked:bg-slate-50 transition">
                                <i class="fas fa-ban text-slate-500 mb-1"></i>
                                <p class="text-xs font-bold">Refusé</p>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Notes médicales</label>
                    <textarea name="notes" id="modal_notes" rows="3" 
                              class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"
                              placeholder="Ajouter des notes..."></textarea>
                </div>
                
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeStatusModal()" 
                            class="flex-1 py-3 bg-slate-100 text-slate-700 rounded-xl font-bold hover:bg-slate-200 transition">
                        Annuler
                    </button>
                    <button type="submit" 
                            class="flex-1 py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition shadow-lg shadow-blue-200">
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Formulaire caché pour suppression -->
    <form id="deleteForm" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="rdv_id" id="delete_rdv_id">
    </form>

    <!-- Formulaire caché pour envoi dossier -->
    <form id="dossierForm" method="POST" class="hidden">
        <input type="hidden" name="action" value="send_dossier">
        <input type="hidden" name="patient_id" id="dossier_patient_id">
        <input type="hidden" name="rdv_id" id="dossier_rdv_id">
    </form>

    <script>
        // Recherche patient
        document.getElementById('searchPatient')?.addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('.rdv-card').forEach(card => {
                const patient = card.dataset.patient;
                card.style.display = patient.includes(term) ? 'block' : 'none';
            });
        });

        // Modal statut
        function openStatusModal(rdvId, currentStatus, notes) {
            document.getElementById('modal_rdv_id').value = rdvId;
            document.getElementById('modal_notes').value = notes;
            
            // Sélectionner le statut actuel
            const radio = document.querySelector(`input[name="status"][value="${currentStatus}"]`);
            if (radio) radio.checked = true;
            
            document.getElementById('statusModal').classList.remove('hidden');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }

        // Fermer modal en cliquant à l'extérieur
        document.getElementById('statusModal').addEventListener('click', function(e) {
            if (e.target === this) closeStatusModal();
        });

        // Confirmation suppression
        function confirmDelete(rdvId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce rendez-vous ?\nCette action est irréversible.')) {
                document.getElementById('delete_rdv_id').value = rdvId;
                document.getElementById('deleteForm').submit();
            }
        }

        // Envoi dossier médical
        function sendDossier(patientId, rdvId) {
            if (confirm('Envoyer le dossier médical par email au patient ?')) {
                document.getElementById('dossier_patient_id').value = patientId;
                document.getElementById('dossier_rdv_id').value = rdvId;
                document.getElementById('dossierForm').submit();
            }
        }
    </script>
</body>
</html>