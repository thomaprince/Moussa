<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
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

$current_user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// ========== TRAITEMENT PRISE DE RENDEZ-VOUS ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'prendre_rdv') {
    $medecin_id = intval($_POST['medecin_id'] ?? 0);
    $date_rdv = $_POST['date_rdv'] ?? '';
    $motif = trim($_POST['motif'] ?? '');
    
    if ($medecin_id > 0 && !empty($date_rdv)) {
        try {
            // Vérifier que c'est bien un médecin
            $check = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'medecin'");
            $check->execute([$medecin_id]);
            
            if ($check->fetch()) {
                $stmt = $pdo->prepare("
                    INSERT INTO rendez_vous (id_patient, id_medecin, date_rdv, motif, statut, created_at) 
                    VALUES (?, ?, ?, ?, 'en_attente', NOW())
                ");
                $stmt->execute([$current_user_id, $medecin_id, $date_rdv, $motif]);
                
                // Notifier le médecin
                $notif = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, reference_id, message, date_creation, lu) 
                    VALUES (?, 'nouveau_rdv', ?, ?, NOW(), 'non')
                ");
                $notif->execute([$medecin_id, $pdo->lastInsertId(), "Nouvelle demande de rendez-vous"]);
                
                $success_message = "Demande de rendez-vous envoyée ! En attente de confirmation.";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur : " . $e->getMessage();
        }
    }
}

// ========== TRAITEMENT ENVOI MESSAGE PRIVÉ ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'envoyer_message') {
    $medecin_id = intval($_POST['medecin_id'] ?? 0);
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    
    if ($medecin_id > 0 && !empty($titre) && !empty($contenu)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO messages (type_message, titre, contenu, expediteur_id, destinataire_id, date_envoi, lu) 
                VALUES ('prive', ?, ?, ?, ?, NOW(), 'non')
            ");
            $stmt->execute([$titre, $contenu, $current_user_id, $medecin_id]);
            
            // Notifier le médecin
            $notif = $pdo->prepare("
                INSERT INTO notifications (user_id, type, message_id, date_creation, lu) 
                VALUES (?, 'message_prive', ?, NOW(), 'non')
            ");
            $notif->execute([$medecin_id, $pdo->lastInsertId()]);
            
            $success_message = "Message envoyé avec succès !";
        } catch (PDOException $e) {
            $error_message = "Erreur d'envoi : " . $e->getMessage();
        }
    }
}

// ========== RECHERCHE ET FILTRES ==========
$search = $_GET['search'] ?? '';
$specialite = $_GET['specialite'] ?? '';

$sql = "
    SELECT id, nom, prenom, email, telephone, adresse, specialite, photo, biographie
    FROM users 
    WHERE role = 'medecin' 
    AND is_medecin = 1
";

$params = [];

if (!empty($search)) {
    $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR specialite LIKE ?)";
    $search_term = "%$search%";
    $params = [$search_term, $search_term, $search_term];
}

if (!empty($specialite)) {
    $sql .= " AND specialite = ?";
    $params[] = $specialite;
}

$sql .= " ORDER BY nom, prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$medecins = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les spécialités uniques pour le filtre
$specialites = $pdo->query("
    SELECT DISTINCT specialite FROM users 
    WHERE role = 'medecin' AND specialite IS NOT NULL 
    ORDER BY specialite
")->fetchAll(PDO::FETCH_COLUMN);

// ========== MES RENDEZ-VOUS ==========
$mes_rdv = [];
$stmt = $pdo->prepare("
    SELECT r.*, u.nom, u.prenom, u.specialite
    FROM rendez_vous r
    JOIN users u ON r.id_medecin = u.id
    WHERE r.id_patient = ?
    ORDER BY r.date_rdv DESC
");
$stmt->execute([$current_user_id]);
$mes_rdv = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Annuaire Médical | SantéConnect</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        
        .medecin-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid #e2e8f0;
        }
        
        .medecin-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            border-color: #3b82f6;
        }
        
        .avatar-medecin {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .specialite-badge {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e40af;
            font-size: 12px;
            font-weight: 700;
            padding: 6px 16px;
            border-radius: 20px;
            display: inline-block;
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-rdv {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .btn-rdv:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
        }
        
        .btn-message {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
        }
        
        .btn-message:hover {
            transform: scale(1.05);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
        }
        
        .search-bar {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px 24px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .search-bar:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
            outline: none;
        }
        
        .statut-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
        }
        
        .statut-en_attente { background: #fef3c7; color: #92400e; }
        .statut-confirme { background: #d1fae5; color: #065f46; }
        .statut-annule { background: #fee2e2; color: #991b1b; }
        
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
            z-index: 100;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .modal.active { display: flex; }
        
        .modal-content {
            background: white;
            border-radius: 24px;
            width: 100%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlide 0.3s ease;
        }
        
        @keyframes modalSlide {
            from { opacity: 0; transform: translateY(-30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
    </style>
</head>
<body class="min-h-screen">

    <?php include 'sidebar.php'; ?>

    <main class="md:ml-64 p-6 lg:p-10">
        <div class="max-w-7xl mx-auto">
            
            <!-- Header -->
            <div class="mb-10">
                <h1 class="text-4xl font-black text-slate-900 mb-2">Annuaire Médical</h1>
                <p class="text-slate-500">Trouvez un spécialiste et prenez rendez-vous en ligne</p>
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

            <!-- Barre de recherche -->
            <div class="glass-panel rounded-3xl p-6 mb-8 shadow-lg">
                <form method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <i class="fas fa-search absolute left-5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Rechercher par nom ou spécialité..." 
                               class="search-bar w-full pl-14">
                    </div>
                    
                    <select name="specialite" class="search-bar md:w-64">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach($specialites as $spec): ?>
                            <option value="<?= htmlspecialchars($spec) ?>" <?= $specialite == $spec ? 'selected' : '' ?>>
                                <?= htmlspecialchars($spec) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <button type="submit" class="bg-slate-900 text-white px-8 py-4 rounded-2xl font-bold hover:bg-slate-800 transition-all">
                        Rechercher
                    </button>
                    
                    <?php if($search || $specialite): ?>
                        <a href="annuaire.php" class="bg-slate-200 text-slate-600 px-6 py-4 rounded-2xl font-bold hover:bg-slate-300 transition-all flex items-center justify-center">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Mes Rendez-vous (résumé) -->
            <?php if(!empty($mes_rdv)): ?>
            <div class="mb-8">
                <h2 class="text-xl font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-calendar-check text-blue-600"></i>
                    Mes rendez-vous
                </h2>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach(array_slice($mes_rdv, 0, 3) as $rdv): ?>
                    <div class="bg-white rounded-2xl p-4 border border-slate-200 flex items-center gap-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <div class="flex-1">
                            <p class="font-bold text-slate-900">Dr. <?= htmlspecialchars($rdv['nom'] . ' ' . $rdv['prenom']) ?></p>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($rdv['specialite']) ?></p>
                            <p class="text-sm font-medium text-slate-700 mt-1">
                                <?= date('d/m/Y H:i', strtotime($rdv['date_rdv'])) ?>
                            </p>
                        </div>
                        <span class="statut-badge statut-<?= $rdv['statut'] ?>">
                            <?= $rdv['statut'] == 'en_attente' ? 'En attente' : ($rdv['statut'] == 'confirme' ? 'Confirmé' : 'Annulé') ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if(count($mes_rdv) > 3): ?>
                    <a href="mes-rendez-vous.php" class="bg-slate-100 rounded-2xl p-4 flex items-center justify-center text-slate-600 font-bold hover:bg-slate-200 transition-all">
                        Voir tout (<?= count($mes_rdv) ?>)
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Résultats -->
            <div class="mb-4 flex items-center justify-between">
                <p class="text-slate-600">
                    <span class="font-bold text-slate-900"><?= count($medecins) ?></span> médecin<?= count($medecins) > 1 ? 's' : '' ?> trouvé<?= count($medecins) > 1 ? 's' : '' ?>
                </p>
            </div>

            <!-- Grille des médecins -->
            <?php if(empty($medecins)): ?>
                <div class="text-center py-16 glass-panel rounded-3xl">
                    <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user-md text-3xl text-slate-400"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-700 mb-2">Aucun médecin trouvé</h3>
                    <p class="text-slate-500">Essayez une autre recherche</p>
                </div>
            <?php else: ?>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach($medecins as $med): ?>
                    <div class="medecin-card bg-white rounded-3xl overflow-hidden">
                        <!-- En-tête avec photo -->
                        <div class="bg-gradient-to-br from-blue-500 to-cyan-400 p-6 text-center">
                            <img src="uploads/profiles/<?= htmlspecialchars($med['photo'] ?? 'default_profile.png') ?>" 
                                 class="avatar-medecin mx-auto mb-4" alt="Dr. <?= htmlspecialchars($med['nom']) ?>">
                            <h3 class="text-white font-bold text-lg">
                                Dr. <?= htmlspecialchars($med['prenom'] . ' ' . $med['nom']) ?>
                            </h3>
                            <span class="specialite-badge mt-2">
                                <?= htmlspecialchars($med['specialite'] ?? 'Médecin') ?>
                            </span>
                        </div>
                        
                        <!-- Infos contact -->
                        <div class="p-6 space-y-3">
                            <?php if($med['telephone']): ?>
                            <div class="flex items-center gap-3 text-slate-600">
                                <i class="fas fa-phone text-blue-500 w-5"></i>
                                <span class="text-sm"><?= htmlspecialchars($med['telephone']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($med['email']): ?>
                            <div class="flex items-center gap-3 text-slate-600">
                                <i class="fas fa-envelope text-blue-500 w-5"></i>
                                <span class="text-sm truncate"><?= htmlspecialchars($med['email']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($med['adresse']): ?>
                            <div class="flex items-center gap-3 text-slate-600">
                                <i class="fas fa-map-marker-alt text-blue-500 w-5"></i>
                                <span class="text-sm"><?= htmlspecialchars($med['adresse']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if($med['biographie']): ?>
                            <p class="text-xs text-slate-500 mt-3 line-clamp-2">
                                <?= htmlspecialchars(substr($med['biographie'], 0, 100)) ?>...
                            </p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Actions -->
                        <div class="p-6 pt-0 flex gap-3">
                            <button onclick="openRdvModal(<?= $med['id'] ?>, '<?= htmlspecialchars($med['prenom'] . ' ' . $med['nom']) ?>', '<?= htmlspecialchars($med['specialite']) ?>')" 
                                    class="btn-action btn-rdv flex-1 justify-center">
                                <i class="fas fa-calendar-plus"></i>
                                RDV
                            </button>
                            <button onclick="openMessageModal(<?= $med['id'] ?>, '<?= htmlspecialchars($med['prenom'] . ' ' . $med['nom']) ?>')" 
                                    class="btn-action btn-message flex-1 justify-center">
                                <i class="fas fa-envelope"></i>
                                Message
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Prise de RDV -->
    <div id="rdv-modal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-emerald-500 to-teal-500 text-white rounded-t-3xl">
                <div>
                    <h3 class="text-xl font-bold">Prendre rendez-vous</h3>
                    <p id="rdv-medecin-nom" class="text-emerald-100 text-sm"></p>
                </div>
                <button onclick="closeModal('rdv-modal')" class="w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center transition-all">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="prendre_rdv">
                <input type="hidden" name="medecin_id" id="rdv-medecin-id">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Date et heure souhaitées *</label>
                    <input type="datetime-local" name="date_rdv" required
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Motif de la consultation</label>
                    <textarea name="motif" rows="3" placeholder="Décrivez brièvement le motif de votre visite..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none resize-none"></textarea>
                </div>
                
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 flex items-start gap-3">
                    <i class="fas fa-info-circle text-amber-500 mt-0.5"></i>
                    <p class="text-sm text-amber-700">
                        Le médecin devra confirmer votre demande. Vous recevrez une notification dès que votre rendez-vous sera validé.
                    </p>
                </div>
                
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeModal('rdv-modal')" class="flex-1 py-3 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 bg-emerald-500 text-white py-3 rounded-xl font-bold hover:bg-emerald-600 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-paper-plane"></i>
                        Envoyer la demande
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Envoi Message -->
    <div id="message-modal" class="modal">
        <div class="modal-content">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-gradient-to-r from-blue-500 to-cyan-500 text-white rounded-t-3xl">
                <div>
                    <h3 class="text-xl font-bold">Envoyer un message</h3>
                    <p id="msg-medecin-nom" class="text-blue-100 text-sm"></p>
                </div>
                <button onclick="closeModal('message-modal')" class="w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center transition-all">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="envoyer_message">
                <input type="hidden" name="medecin_id" id="msg-medecin-id">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Objet *</label>
                    <input type="text" name="titre" required placeholder="Sujet de votre message..."
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Message *</label>
                    <textarea name="contenu" required rows="5" placeholder="Votre message au médecin..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none resize-none"></textarea>
                </div>
                
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeModal('message-modal')" class="flex-1 py-3 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 bg-blue-500 text-white py-3 rounded-xl font-bold hover:bg-blue-600 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-paper-plane"></i>
                        Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRdvModal(medecinId, nom, specialite) {
            document.getElementById('rdv-medecin-id').value = medecinId;
            document.getElementById('rdv-medecin-nom').textContent = 'Dr. ' + nom + ' • ' + specialite;
            document.getElementById('rdv-modal').classList.add('active');
        }
        
        function openMessageModal(medecinId, nom) {
            document.getElementById('msg-medecin-id').value = medecinId;
            document.getElementById('msg-medecin-nom').textContent = 'Dr. ' + nom;
            document.getElementById('message-modal').classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        // Fermer en cliquant à l'extérieur
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) closeModal(this.id);
            });
        });
    </script>
</body>
</html>