<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/config.php';

// Redirection si non connecté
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

// ========== MARQUER COMME LU ==========
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $msg_id = intval($_GET['mark_read']);
    $stmt = $pdo->prepare("UPDATE messages SET lu = 'oui' WHERE id = ? AND destinataire_id = ?");
    $stmt->execute([$msg_id, $current_user_id]);
    
    // Marquer aussi la notification comme lue
    $pdo->prepare("UPDATE notifications SET lu = 'oui' WHERE message_id = ? AND user_id = ?")
        ->execute([$msg_id, $current_user_id]);
    
    header('Location: messagerie.php?view=received');
    exit();
}

// ========== ENVOI NOUVEAU MESSAGE PRIVÉ ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'envoyer') {
    $destinataire_id = intval($_POST['destinataire_id'] ?? 0);
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    
    if ($destinataire_id > 0 && !empty($titre) && !empty($contenu)) {
        try {
            // Vérifier que le destinataire existe
            $check = $pdo->prepare("SELECT id FROM users WHERE id = ?");
            $check->execute([$destinataire_id]);
            
            if ($check->fetch()) {
                $stmt = $pdo->prepare("
                    INSERT INTO messages (type_message, titre, contenu, expediteur_id, destinataire_id, date_envoi, lu) 
                    VALUES ('prive', ?, ?, ?, ?, NOW(), 'non')
                ");
                $stmt->execute([$titre, $contenu, $current_user_id, $destinataire_id]);
                
                $message_id = $pdo->lastInsertId();
                
                // Créer notification pour le destinataire
                $notif = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, message_id, date_creation, lu) 
                    VALUES (?, 'message_prive', ?, NOW(), 'non')
                ");
                $notif->execute([$destinataire_id, $message_id]);
                
                $success_message = "Message envoyé avec succès !";
                header('Location: messagerie.php?view=sent&success=1');
                exit();
            } else {
                $error_message = "Destinataire introuvable.";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'envoi : " . $e->getMessage();
        }
    } else {
        $error_message = "Veuillez remplir tous les champs.";
    }
}

// ========== RÉPONDRE À UN MESSAGE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'repondre') {
    $message_parent_id = intval($_POST['message_parent_id'] ?? 0);
    $contenu = trim($_POST['contenu'] ?? '');
    
    if ($message_parent_id > 0 && !empty($contenu)) {
        try {
            // Récupérer l'expéditeur original pour lui répondre
            $stmt = $pdo->prepare("SELECT expediteur_id, titre FROM messages WHERE id = ? AND type_message = 'prive'");
            $stmt->execute([$message_parent_id]);
            $parent = $stmt->fetch();
            
            if ($parent) {
                // Le destinataire de la réponse est l'expéditeur du message original
                $nouveau_destinataire = ($parent['expediteur_id'] == $current_user_id) 
                    ? $pdo->query("SELECT destinataire_id FROM messages WHERE id = $message_parent_id")->fetchColumn()
                    : $parent['expediteur_id'];
                
                $titre_reponse = "Re: " . preg_replace('/^Re: /', '', $parent['titre']);
                
                $stmt = $pdo->prepare("
                    INSERT INTO messages (type_message, titre, contenu, expediteur_id, destinataire_id, date_envoi, lu) 
                    VALUES ('prive', ?, ?, ?, ?, NOW(), 'non')
                ");
                $stmt->execute([$titre_reponse, $contenu, $current_user_id, $nouveau_destinataire]);
                
                $message_id = $pdo->lastInsertId();
                
                // Notification
                $notif = $pdo->prepare("
                    INSERT INTO notifications (user_id, type, message_id, date_creation, lu) 
                    VALUES (?, 'message_prive', ?, NOW(), 'non')
                ");
                $notif->execute([$nouveau_destinataire, $message_id]);
                
                $success_message = "Réponse envoyée avec succès !";
                header('Location: messagerie.php?view=received&success=1');
                exit();
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la réponse : " . $e->getMessage();
        }
    }
}

// ========== SUPPRESSION MESSAGE ==========
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $msg_id = intval($_GET['delete']);
    // Vérifier que l'utilisateur est bien expéditeur ou destinataire
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND (expediteur_id = ? OR destinataire_id = ?)");
    $stmt->execute([$msg_id, $current_user_id, $current_user_id]);
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit();
}

// ========== RÉCUPÉRATION LISTE UTILISATEURS (pour nouveau message) ==========
$users = $pdo->query("
    SELECT id, nom, prenom, role, is_medecin, specialite 
    FROM users 
    WHERE id != $current_user_id 
    ORDER BY role, nom
")->fetchAll(PDO::FETCH_ASSOC);

// ========== RÉCUPÉRATION MESSAGES REÇUS ==========
$messages_recus = [];
$stmt = $pdo->prepare("
    SELECT m.*, u.nom, u.prenom, u.photo, u.role, u.is_medecin
    FROM messages m
    JOIN users u ON m.expediteur_id = u.id
    WHERE m.type_message = 'prive' 
    AND m.destinataire_id = ?
    ORDER BY m.date_envoi DESC
");
$stmt->execute([$current_user_id]);
$messages_recus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ========== RÉCUPÉRATION MESSAGES ENVOYÉS ==========
$messages_envoyes = [];
$stmt = $pdo->prepare("
    SELECT m.*, u.nom, u.prenom, u.photo, u.role, u.is_medecin
    FROM messages m
    JOIN users u ON m.destinataire_id = u.id
    WHERE m.type_message = 'prive' 
    AND m.expediteur_id = ?
    ORDER BY m.date_envoi DESC
");
$stmt->execute([$current_user_id]);
$messages_envoyes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ========== COMPTER NON LUS ==========
$nb_non_lus = $pdo->prepare("
    SELECT COUNT(*) FROM messages 
    WHERE type_message = 'prive' 
    AND destinataire_id = ? 
    AND lu = 'non'
");
$nb_non_lus->execute([$current_user_id]);
$count_non_lus = $nb_non_lus->fetchColumn();

// ========== COMPTER NOTIFICATIONS ==========
$nb_notifications = 0;
try {
    $notif_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 'non'");
    $notif_count->execute([$current_user_id]);
    $nb_notifications = $notif_count->fetchColumn();
} catch (PDOException $e) {
    // Table peut ne pas exister
}

// Vue active
$view = $_GET['view'] ?? 'received';
$message_id_actif = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer message actif si demandé
$message_actif = null;
if ($message_id_actif > 0) {
    $stmt = $pdo->prepare("
        SELECT m.*, 
               ue.nom as exp_nom, ue.prenom as exp_prenom, ue.photo as exp_photo, ue.role as exp_role, ue.is_medecin as exp_is_medecin,
               ud.nom as dest_nom, ud.prenom as dest_prenom, ud.photo as dest_photo, ud.role as dest_role
        FROM messages m
        JOIN users ue ON m.expediteur_id = ue.id
        JOIN users ud ON m.destinataire_id = ud.id
        WHERE m.id = ? 
        AND m.type_message = 'prive'
        AND (m.expediteur_id = ? OR m.destinataire_id = ?)
    ");
    $stmt->execute([$message_id_actif, $current_user_id, $current_user_id]);
    $message_actif = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Marquer comme lu si je suis le destinataire
    if ($message_actif && $message_actif['destinataire_id'] == $current_user_id && $message_actif['lu'] == 'non') {
        $pdo->prepare("UPDATE messages SET lu = 'oui' WHERE id = ?")->execute([$message_id_actif]);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👥 Messagerie | Forum Médical</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f8fafc;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
        }
        
        .message-card {
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
        }
        
        .message-card:hover {
            background: #f1f5f9;
            border-left-color: #3b82f6;
        }
        
        .message-card.unread {
            background: #eff6ff;
            border-left-color: #3b82f6;
        }
        
        .message-card.active {
            background: #dbeafe;
            border-left-color: #2563eb;
        }
        
        .avatar {
            object-fit: cover;
            border-radius: 12px;
        }
        
        .badge {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 20px;
        }
        
        .chat-bubble {
            border-radius: 20px;
            padding: 16px 20px;
            max-width: 80%;
        }
        
        .chat-bubble.sent {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .chat-bubble.received {
            background: white;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 4px;
        }
        
        .notification-dot {
            position: absolute;
            top: -2px;
            right: -2px;
            width: 18px;
            height: 18px;
            background: #ef4444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 10px;
            font-weight: 800;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
    </style>
</head>
<body class="h-screen overflow-hidden flex">

    <!-- Sidebar -->
    <aside class="sidebar w-64 flex-shrink-0 text-white flex flex-col">
        <div class="p-6 border-b border-slate-700">
            <h1 class="text-xl font-black flex items-center gap-2">
                <i class="fas fa-shield-heart text-blue-400"></i>
                EspaceMessagerie
            </h1>
        </div>
        
        <nav class="flex-1 p-4 space-y-2">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-home w-5"></i>
                <span>Accueil</span>
            </a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-comments w-5"></i>
                <span>Forum Public</span>
            </a>
            <a href="messagerie.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-600 text-white relative">
                <i class="fas fa-envelope w-5"></i>
                <span>Messagerie</span>
                <?php if($count_non_lus > 0): ?>
                    <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $count_non_lus ?></span>
                <?php endif; ?>
            </a>
            <a href="profil.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-user w-5"></i>
                <span>Mon Profil</span>
            </a>
        </nav>
        
        <div class="p-4 border-t border-slate-700">
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-red-600/20 text-red-400 hover:text-red-300 transition-all">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex overflow-hidden">
        
        <!-- Liste des messages -->
        <div class="w-96 bg-white border-r border-slate-200 flex flex-col">
            <!-- Header -->
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="font-bold text-lg text-slate-800">Messages</h2>
                <button onclick="openNewMessageModal()" class="w-10 h-10 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-all flex items-center justify-center">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            
            <!-- Tabs -->
            <div class="flex border-b border-slate-200">
                <a href="?view=received" class="flex-1 py-3 text-center text-sm font-semibold <?= $view == 'received' ? 'text-blue-600 border-b-2 border-blue-600 bg-blue-50' : 'text-slate-500 hover:text-slate-700' ?>">
                    Reçus <?= $count_non_lus > 0 ? "($count_non_lus)" : '' ?>
                </a>
                <a href="?view=sent" class="flex-1 py-3 text-center text-sm font-semibold <?= $view == 'sent' ? 'text-blue-600 border-b-2 border-blue-600 bg-blue-50' : 'text-slate-500 hover:text-slate-700' ?>">
                    Envoyés
                </a>
            </div>
            
            <!-- Liste -->
            <div class="flex-1 overflow-y-auto">
                <?php 
                $messages_liste = ($view == 'received') ? $messages_recus : $messages_envoyes;
                
                if(empty($messages_liste)): 
                ?>
                    <div class="p-8 text-center text-slate-400">
                        <i class="fas fa-inbox text-4xl mb-3"></i>
                        <p class="text-sm">Aucun message <?= $view == 'received' ? 'reçu' : 'envoyé' ?></p>
                    </div>
                <?php 
                else:
                    foreach($messages_liste as $msg): 
                        $is_unread = ($view == 'received' && $msg['lu'] == 'non');
                        $is_active = ($message_id_actif == $msg['id']);
                        $other_user = ($view == 'received') 
                            ? ['nom' => $msg['nom'], 'prenom' => $msg['prenom'], 'photo' => $msg['photo'], 'role' => $msg['role'], 'is_medecin' => $msg['is_medecin']]
                            : ['nom' => $msg['nom'], 'prenom' => $msg['prenom'], 'photo' => $msg['photo'], 'role' => $msg['role'], 'is_medecin' => $msg['is_medecin']];
                ?>
                    <a href="?view=<?= $view ?>&id=<?= $msg['id'] ?>" 
                       class="message-card block p-4 border-b border-slate-100 <?= $is_unread ? 'unread' : '' ?> <?= $is_active ? 'active' : '' ?>">
                        <div class="flex items-start gap-3">
                            <img src="uploads/profiles/<?= htmlspecialchars($other_user['photo'] ?? 'default_profile.png') ?>" 
                                 class="w-10 h-10 avatar flex-shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <h4 class="font-bold text-sm text-slate-900 truncate">
                                        <?= $other_user['is_medecin'] ? 'Dr. ' : '' ?>
                                        <?= htmlspecialchars($other_user['prenom'] . ' ' . $other_user['nom']) ?>
                                    </h4>
                                    <span class="text-[10px] text-slate-400"><?= date('H:i', strtotime($msg['date_envoi'])) ?></span>
                                </div>
                                <p class="text-xs text-slate-500 mb-1 truncate font-semibold">
                                    <?= htmlspecialchars($msg['titre']) ?>
                                </p>
                                <p class="text-xs text-slate-400 truncate">
                                    <?= htmlspecialchars(substr($msg['contenu'], 0, 50)) ?>...
                                </p>
                                <?php if($is_unread): ?>
                                    <span class="inline-block mt-2 w-2 h-2 bg-blue-600 rounded-full"></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php 
                    endforeach;
                endif; 
                ?>
            </div>
        </div>

        <!-- Zone de lecture/réponse -->
        <div class="flex-1 flex flex-col bg-slate-50">
            <?php if($message_actif): ?>
                <!-- Header conversation -->
                <div class="bg-white border-b border-slate-200 p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <?php 
                        $is_sender = ($message_actif['expediteur_id'] == $current_user_id);
                        $other = $is_sender 
                            ? ['nom' => $message_actif['dest_nom'], 'prenom' => $message_actif['dest_prenom'], 'photo' => $message_actif['dest_photo'], 'role' => $message_actif['dest_role']]
                            : ['nom' => $message_actif['exp_nom'], 'prenom' => $message_actif['exp_prenom'], 'photo' => $message_actif['exp_photo'], 'role' => $message_actif['exp_role'], 'is_medecin' => $message_actif['exp_is_medecin']];
                        ?>
                        <img src="uploads/profiles/<?= htmlspecialchars($other['photo'] ?? 'default_profile.png') ?>" 
                             class="w-10 h-10 avatar">
                        <div>
                            <h3 class="font-bold text-slate-900">
                                <?= ($other['is_medecin'] ?? false) ? 'Dr. ' : '' ?>
                                <?= htmlspecialchars($other['prenom'] . ' ' . $other['nom']) ?>
                            </h3>
                            <span class="text-xs text-slate-500"><?= htmlspecialchars($other['role']) ?></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-400">
                            <?= date('d M Y à H:i', strtotime($message_actif['date_envoi'])) ?>
                        </span>
                        <a href="?delete=<?= $message_actif['id'] ?>" onclick="return confirm('Supprimer ce message ?')" 
                           class="p-2 text-slate-400 hover:text-red-500 transition-colors">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>

                <!-- Contenu du message -->
                <div class="flex-1 overflow-y-auto p-6">
                    <div class="max-w-3xl mx-auto">
                        <!-- Message original -->
                        <div class="mb-6">
                            <div class="flex items-start gap-4 <?= $is_sender ? 'flex-row-reverse' : '' ?>">
                                <img src="uploads/profiles/<?= htmlspecialchars($is_sender ? ($_SESSION['photo'] ?? 'default_profile.png') : ($other['photo'] ?? 'default_profile.png')) ?>" 
                                     class="w-10 h-10 avatar flex-shrink-0">
                                <div class="chat-bubble <?= $is_sender ? 'sent' : 'received' ?>">
                                    <h4 class="font-bold text-sm mb-2 opacity-90"><?= htmlspecialchars($message_actif['titre']) ?></h4>
                                    <p class="text-sm leading-relaxed"><?= nl2br(htmlspecialchars($message_actif['contenu'])) ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Confirmation de lecture si envoyé -->
                        <?php if($is_sender && $message_actif['lu'] == 'oui'): ?>
                            <div class="text-center text-xs text-slate-400 mb-4">
                                <i class="fas fa-check-double text-blue-500 mr-1"></i>
                                Lu le <?= date('d M Y à H:i', strtotime($message_actif['date_envoi'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Formulaire de réponse -->
                <div class="bg-white border-t border-slate-200 p-4">
                    <form method="POST" class="max-w-3xl mx-auto flex gap-3">
                        <input type="hidden" name="action" value="repondre">
                        <input type="hidden" name="message_parent_id" value="<?= $message_actif['id'] ?>">
                        
                        <input type="text" name="contenu" placeholder="Écrivez votre réponse..." required
                               class="flex-1 bg-slate-100 border-0 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-xl font-bold hover:bg-blue-700 transition-all flex items-center gap-2">
                            <span>Envoyer</span>
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>

            <?php else: ?>
                <!-- État vide -->
                <div class="flex-1 flex items-center justify-center text-slate-400">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-slate-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-envelope-open-text text-3xl text-slate-400"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-600 mb-2">Sélectionnez un message</h3>
                        <p class="text-sm">Cliquez sur un message dans la liste pour le lire et y répondre</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Nouveau Message -->
    <div id="new-message-modal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-xl font-bold text-slate-900">Nouveau message</h3>
                <button onclick="closeNewMessageModal()" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="envoyer">
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Destinataire</label>
                    <select name="destinataire_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        <option value="">Choisir un destinataire...</option>
                        <?php foreach($users as $user): ?>
                            <option value="<?= $user['id'] ?>">
                                <?= $user['is_medecin'] ? 'Dr. ' : '' ?>
                                <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> 
                                (<?= htmlspecialchars($user['role']) ?>)
                                <?= $user['specialite'] ? '- ' . htmlspecialchars($user['specialite']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Objet</label>
                    <input type="text" name="titre" required placeholder="Sujet du message..."
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Message</label>
                    <textarea name="contenu" required rows="5" placeholder="Votre message..."
                              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none resize-none"></textarea>
                </div>
                
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeNewMessageModal()" class="px-6 py-3 rounded-xl font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                        Annuler
                    </button>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-xl font-bold hover:bg-blue-700 transition-all flex items-center gap-2">
                        <i class="fas fa-paper-plane"></i>
                        Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openNewMessageModal() {
            document.getElementById('new-message-modal').classList.remove('hidden');
        }
        
        function closeNewMessageModal() {
            document.getElementById('new-message-modal').classList.add('hidden');
        }
        
        // Fermer modal en cliquant à l'extérieur
        document.getElementById('new-message-modal').addEventListener('click', function(e) {
            if (e.target === this) closeNewMessageModal();
        });

    </script>
</body>
</html>