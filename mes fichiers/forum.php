<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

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

// ========== TRAITEMENT NOUVEAU POST ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'nouveau_post') {
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    
    if (!empty($titre) && !empty($contenu)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO messages (type_message, titre, contenu, expediteur_id, destinataire_id, date_envoi, lu) 
                VALUES ('public', ?, ?, ?, 0, NOW(), 'non')
            ");
            $stmt->execute([$titre, $contenu, $current_user_id]);
            header('Location: forum.php?success=1');
            exit();
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la publication : " . $e->getMessage();
        }
    }
}

// ========== TRAITEMENT COMMENTAIRE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'commenter') {
    $post_id = intval($_POST['post_id'] ?? 0);
    $contenu = trim($_POST['contenu'] ?? '');
    
    if ($post_id > 0 && !empty($contenu)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO messages (type_message, titre, contenu, expediteur_id, destinataire_id, date_envoi, lu) 
                VALUES ('public', NULL, ?, ?, ?, NOW(), 'non')
            ");
            $stmt->execute([$contenu, $current_user_id, $post_id]);
            header('Location: forum.php#post-' . $post_id);
            exit();
        } catch (PDOException $e) {
            $error_message = "Erreur lors du commentaire : " . $e->getMessage();
        }
    }
}

// ========== RÉCUPÉRATION DES POSTS ==========
$query = "SELECT m.*, u.nom, u.prenom, u.photo, u.role, u.is_medecin,
          (SELECT COUNT(*) FROM messages r 
           WHERE r.destinataire_id = m.id 
           AND r.type_message = 'public') as nb_commentaires
          FROM messages m
          JOIN users u ON m.expediteur_id = u.id
          WHERE m.type_message = 'public' 
          AND (m.destinataire_id = 0 OR m.destinataire_id IS NULL)
          AND m.titre IS NOT NULL
          ORDER BY m.date_envoi DESC";

$posts = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

// ========== RÉCUPÉRATION DES COMMENTAIRES ==========
$commentaires_par_post = [];
foreach ($posts as $post) {
    $stmt = $pdo->prepare("
        SELECT m.*, u.nom, u.prenom, u.photo, u.role, u.is_medecin
        FROM messages m
        JOIN users u ON m.expediteur_id = u.id
        WHERE m.destinataire_id = ? 
        AND m.type_message = 'public'
        ORDER BY m.date_envoi ASC
    ");
    $stmt->execute([$post['id']]);
    $commentaires_par_post[$post['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ========== NOTIFICATIONS ==========
$nb_notifications = 0;
try {
    $notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 'non'");
    $notif->execute([$current_user_id]);
    $nb_notifications = $notif->fetchColumn();
} catch (PDOException $e) {}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum | SantéConnect</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #0ea5e9;
            --primary-dark: #0284c7;
        }
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f1f5f9;
            padding: 8px 0%;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
        }
        
        .post-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }
        
        .post-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -12px rgba(0,0,0,0.12);
        }

        .avatar { 
            object-fit: cover; 
            border-radius: 12px;
        }
        
        .badge {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 20px;
        }
        
        .badge-medecin { background: #dbeafe; color: #1e40af; }
        .badge-admin { background: #fef3c7; color: #92400e; }
        .badge-membre { background: #d1fae5; color: #065f46; }

        /* Style "En savoir plus" */
        .content-collapsed {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.6;
        }
        
        .content-expanded {
            display: block;
            line-height: 1.6;
        }
        
        .btn-read-more {
            color: #0ea5e9;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            transition: all 0.2s;
        }
        
        .btn-read-more:hover {
            color: #0284c7;
            gap: 10px;
        }
        
        .btn-read-more i {
            transition: transform 0.3s;
        }
        
        .btn-read-more.expanded i {
            transform: rotate(180deg);
        }

        .comment-card {
            background: #f8fafc;
            border-radius: 16px;
            border-left: 3px solid #0ea5e9;
            transition: all 0.2s ease;
        }
        
        .comment-card:hover {
            background: #f1f5f9;
            transform: translateX(4px);
        }

        .btn-primary {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
            font-weight: 700;
            padding: 12px 24px;
            border-radius: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px rgba(14, 165, 233, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.4);
        }

        .input-field {
            background: #f8fafc;
            border: 2px solid transparent;
            border-radius: 16px;
            padding: 16px 20px;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        
        .input-field:focus {
            background: white;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
            outline: none;
        }

        .replies-section {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-out;
        }
        
        .replies-section.active {
            max-height: 3000px;
        }
        
        .notification-dot {
            position: absolute;
            top: -4px;
            right: -4px;
            width: 18px;
            height: 18px;
            background: #ef4444;
            color: white;
            font-size: 10px;
            font-weight: 800;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body class="h-screen overflow-hidden flex">

    <!-- Sidebar Interne -->
    <aside class="sidebar w-64 flex-shrink-0 text-white flex flex-col">
        <div class="p-6 border-b border-slate-700">
            <h1 class="text-xl font-black flex items-center gap-2">
                <i class="fas fa-shield-heart text-blue-400"></i>
                SantéConnect
            </h1>
        </div>
        
        <nav class="flex-1 p-4 space-y-2">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-home w-5"></i>
                <span>Accueil</span>
            </a>
            <a href="annuaire.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-user-md w-5"></i>
                <span>Annuaire</span>
            </a>
            <a href="forum.php" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-600 text-white">
                <i class="fas fa-comments w-5"></i>
                <span>Forum</span>
            </a>
            <a href="messagerie.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all relative">
                <i class="fas fa-envelope w-5"></i>
                <span>Messagerie</span>
                <?php if($nb_notifications > 0): ?>
                    <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full"><?= $nb_notifications ?></span>
                <?php endif; ?>
            </a>
            
            <?php if($_SESSION['role'] === 'medecin'): ?>
            <a href="planning.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-700 transition-all">
                <i class="fas fa-calendar-alt w-5"></i>
                <span>Mon Planning</span>
            </a>
            <?php endif; ?>
        </nav>
        
        <div class="p-4 border-t border-slate-700">
            <div class="flex items-center gap-3 mb-4">
                <img src="uploads/profiles/<?= htmlspecialchars($_SESSION['photo'] ?? 'default_profile.png') ?>" 
                     class="w-10 h-10 rounded-xl object-cover">
                <div>
                    <p class="font-bold text-sm">
                        <?= $_SESSION['is_medecin'] ? 'Dr. ' : '' ?><?= htmlspecialchars($_SESSION['nom']) ?>
                    </p>
                    <p class="text-xs text-slate-400"><?= htmlspecialchars($_SESSION['role']) ?></p>
                </div>
            </div>
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-red-600/20 text-red-400 hover:text-red-300 transition-all">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto bg-slate-50">
        <div class="p-6 lg:p-10 max-w-4xl mx-auto">
            
            <!-- Header -->
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h1 class="text-3xl font-black text-slate-900">Forum Communautaire</h1>
                    <p class="text-slate-500 mt-1">Échangez avec les professionnels de santé</p>
                </div>
            </div>

            <!-- Messages -->
            <?php if(isset($_GET['success'])): ?>
                <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-700">
                    <i class="fas fa-check-circle text-xl"></i>
                    <span class="font-semibold">Publication créée avec succès !</span>
                </div>
            <?php endif; ?>
            
            <?php if($error_message): ?>
                <div class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-center gap-3 text-rose-700">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                    <span class="font-semibold"><?= htmlspecialchars($error_message) ?></span>
                </div>
            <?php endif; ?>

            <!-- Section Création -->
            <div class="mb-8">
                <button onclick="toggleNewPost()" id="btn-new-post" class="btn-primary flex items-center gap-2 mb-4">
                    <i class="fas fa-plus"></i>
                    <span>Nouvelle publication</span>
                </button>
                
                <div id="new-post-form" class="hidden bg-white rounded-3xl p-6 shadow-lg">
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="nouveau_post">
                        <input type="text" name="titre" placeholder="Titre de votre publication..." required 
                               class="input-field w-full font-bold text-lg">
                        <textarea name="contenu" rows="4" placeholder="Partagez votre question, expérience ou conseil..." required 
                                  class="input-field w-full resize-none"></textarea>
                        <div class="flex justify-end gap-3 pt-2">
                            <button type="button" onclick="toggleNewPost()" 
                                    class="px-6 py-3 rounded-xl font-semibold text-slate-500 hover:text-slate-700 hover:bg-slate-100">
                                Annuler
                            </button>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-paper-plane mr-2"></i>Publier
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Liste des Posts -->
            <div class="space-y-6">
                <?php if(empty($posts)): ?>
                    <div class="text-center py-16 bg-white rounded-3xl">
                        <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-comments text-3xl text-slate-400"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-700 mb-2">Aucune publication</h3>
                        <p class="text-slate-500 mb-4">Soyez le premier à lancer une discussion !</p>
                        <button onclick="toggleNewPost()" class="btn-primary">
                            <i class="fas fa-plus mr-2"></i>Créer une publication
                        </button>
                    </div>
                <?php endif; ?>

                <?php foreach($posts as $post): 
                    $contenu_long = strlen($post['contenu']) > 300;
                ?>
                <article id="post-<?= $post['id'] ?>" class="post-card">
                    <div class="p-6 pb-4">
                        <!-- En-tête -->
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center gap-4">
                                <img src="uploads/profiles/<?= htmlspecialchars($post['photo'] ?? 'default_profile.png') ?>" 
                                     class="w-12 h-12 avatar">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="font-bold text-slate-900">
                                            <?= $post['is_medecin'] ? 'Dr. ' : '' ?>
                                            <?= htmlspecialchars($post['prenom'] . ' ' . $post['nom']) ?>
                                        </h3>
                                        <span class="badge <?= $post['role'] === 'medecin' ? 'badge-medecin' : ($post['role'] === 'admin' ? 'badge-admin' : 'badge-membre') ?>">
                                            <?= htmlspecialchars($post['role']) ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-400">
                                        <?= date('d M Y à H:i', strtotime($post['date_envoi'])) ?> 
                                        • <i class="fas fa-globe ml-1"></i> Public
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Titre -->
                        <h2 class="text-xl font-black text-slate-800 mb-3">
                            <?= htmlspecialchars($post['titre']) ?>
                        </h2>

                        <!-- Contenu avec "En savoir plus" -->
                        <div class="relative">
                            <div id="content-<?= $post['id'] ?>" 
                                 class="<?= $contenu_long ? 'content-collapsed' : 'content-expanded' ?>">
                                <?= nl2br(htmlspecialchars($post['contenu'])) ?>
                            </div>
                            
                            <?php if($contenu_long): ?>
                                <button onclick="toggleContent(<?= $post['id'] ?>)" 
                                        id="btn-read-more-<?= $post['id'] ?>"
                                        class="btn-read-more">
                                    <span>En savoir plus</span>
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="px-6 py-4 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between">
                        <button onclick="toggleComments(<?= $post['id'] ?>)" 
                                class="flex items-center gap-2 text-slate-500 hover:text-blue-600 font-semibold text-sm transition-all">
                            <i class="fas fa-comment-alt"></i>
                            <span><?= $post['nb_commentaires'] ?> commentaire<?= $post['nb_commentaires'] > 1 ? 's' : '' ?></span>
                        </button>
                        <button onclick="focusComment(<?= $post['id'] ?>)" 
                                class="text-sm font-semibold text-blue-600 hover:text-blue-700 flex items-center gap-2">
                            Répondre <i class="fas fa-reply"></i>
                        </button>
                    </div>

                    <!-- Section Commentaires -->
                    <div id="comments-<?= $post['id'] ?>" class="replies-section bg-slate-50 border-t border-slate-100">
                        <div class="p-6 space-y-4">
                            <?php 
                            $commentaires = $commentaires_par_post[$post['id']] ?? [];
                            if (!empty($commentaires)): 
                                foreach($commentaires as $com): 
                            ?>
                                <div class="comment-card p-4">
                                    <div class="flex items-start gap-3">
                                        <img src="uploads/profiles/<?= htmlspecialchars($com['photo'] ?? 'default_profile.png') ?>" 
                                             class="w-10 h-10 rounded-xl object-cover">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                                <span class="font-bold text-sm text-slate-900">
                                                    <?= $com['is_medecin'] ? 'Dr. ' : '' ?>
                                                    <?= htmlspecialchars($com['prenom'] . ' ' . $com['nom']) ?>
                                                </span>
                                                <span class="badge <?= $com['role'] === 'medecin' ? 'badge-medecin' : ($com['role'] === 'admin' ? 'badge-admin' : 'badge-membre') ?>">
                                                    <?= htmlspecialchars($com['role']) ?>
                                                </span>
                                                <?php if($com['expediteur_id'] == $post['expediteur_id']): ?>
                                                    <span class="text-[10px] bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full font-bold">
                                                        <i class="fas fa-pen-nib mr-1"></i>Auteur
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-slate-600 text-sm leading-relaxed">
                                                <?= nl2br(htmlspecialchars($com['contenu'])) ?>
                                            </p>
                                            <p class="text-[11px] text-slate-400 mt-2 font-medium">
                                                <?= date('d M Y à H:i', strtotime($com['date_envoi'])) ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; else: ?>
                                <p class="text-center text-slate-400 text-sm py-4">
                                    Aucun commentaire pour le moment.
                                </p>
                            <?php endif; ?>

                            <!-- Formulaire commentaire -->
                            <form method="POST" class="flex gap-3 pt-2">
                                <input type="hidden" name="action" value="commenter">
                                <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                
                                <img src="uploads/profiles/<?= htmlspecialchars($_SESSION['photo'] ?? 'default_profile.png') ?>" 
                                     class="w-10 h-10 rounded-xl object-cover flex-shrink-0">
                                
                                <div class="flex-1 flex gap-2">
                                    <input type="text" name="contenu" id="comment-input-<?= $post['id'] ?>"
                                           placeholder="Écrivez un commentaire..." required
                                           class="flex-1 bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all">
                                    <button type="submit" 
                                            class="bg-blue-600 text-white px-4 py-2.5 rounded-xl hover:bg-blue-700 transition-all flex-shrink-0">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </article>
                <?php endforeach; ?>
            </div>

            <!-- Footer espace -->
            <div class="h-10"></div>
        </div>
    </main>

    <script>
        // Toggle nouveau post
        function toggleNewPost() {
            const form = document.getElementById('new-post-form');
            const btn = document.getElementById('btn-new-post');
            
            if (form.classList.contains('hidden')) {
                form.classList.remove('hidden');
                form.classList.add('fade-in');
                form.querySelector('input[name="titre"]').focus();
                btn.innerHTML = '<i class="fas fa-times mr-2"></i><span>Annuler</span>';
                btn.classList.remove('btn-primary');
                btn.classList.add('bg-slate-500');
            } else {
                form.classList.add('hidden');
                btn.innerHTML = '<i class="fas fa-plus mr-2"></i><span>Nouvelle publication</span>';
                btn.classList.add('btn-primary');
                btn.classList.remove('bg-slate-500');
            }
        }

        // Toggle "En savoir plus"
        function toggleContent(postId) {
            const content = document.getElementById('content-' + postId);
            const btn = document.getElementById('btn-read-more-' + postId);
            const btnText = btn.querySelector('span');
            
            if (content.classList.contains('content-collapsed')) {
                // Expand
                content.classList.remove('content-collapsed');
                content.classList.add('content-expanded');
                btn.classList.add('expanded');
                btnText.textContent = 'Réduire';
            } else {
                // Collapse
                content.classList.remove('content-expanded');
                content.classList.add('content-collapsed');
                btn.classList.remove('expanded');
                btnText.textContent = 'En savoir plus';
                
                // Scroll vers le haut du post
                document.getElementById('post-' + postId).scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        // Toggle commentaires
        function toggleComments(postId) {
            const section = document.getElementById('comments-' + postId);
            section.classList.toggle('active');
            
            if (section.classList.contains('active')) {
                setTimeout(() => {
                    const input = document.getElementById('comment-input-' + postId);
                    if(input) input.focus();
                }, 300);
            }
        }

        // Focus commentaire
        function focusComment(postId) {
            const section = document.getElementById('comments-' + postId);
            section.classList.add('active');
            const input = document.getElementById('comment-input-' + postId);
            if(input) {
                input.focus();
                input.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        // Auto-open si ancre
        if (window.location.hash) {
            const postId = window.location.hash.replace('#post-', '');
            if (postId) {
                setTimeout(() => {
                    toggleComments(postId);
                    const post = document.getElementById('post-' + postId);
                    if(post) post.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 500);
            }
        }
    </script>
</body>
</html>