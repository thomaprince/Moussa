<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Configuration BDD
define('DB_HOST', 'localhost');
define('DB_NAME', 'forum_medical'); 
define('DB_USER', 'root');
define('DB_PASS', ''); 

// Connexion BDD
try {
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données.");
}

// Vérification session
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fonction pour sécuriser l'affichage des avatars avec persistance
function getAvatar($photo, $userId = null, $nom = '') {
    // Chemin local
    $localPath = 'uploads/profiles/' . ($photo ?: 'default.png');
    
    // Si fichier local existe
    if (file_exists($localPath) && !empty($photo)) {
        return $localPath . '?v=' . md5($photo . $userId); // Cache busting
    }
    
    // Générer avatar avec initiales si pas de photo
    $initials = !empty($nom) ? substr(strtoupper($nom), 0, 2) : 'U';
    $bg = substr(md5($userId ?: $nom), 0, 6);
    
    return "https://ui-avatars.com/api/?name=" . urlencode($initials) . "&background=" . $bg . "&color=fff&size=128";
}

// Récupération infos utilisateur avec cache session amélioré
if (!isset($_SESSION['user_data']) || !isset($_SESSION['user_data']['photo'])) {
    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, photo, role, is_medecin, specialite FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $_SESSION['user_data'] = $stmt->fetch() ?: [];
}

$current_user = $_SESSION['user_data'];
$current_user_id = $current_user['id'] ?? $_SESSION['user_id'];
$current_user_photo = getAvatar($current_user['photo'] ?? '', $current_user_id, $current_user['nom'] ?? '');
$current_user_role = $current_user['role'] ?? 'membre';
$current_user_nom = ($current_user['prenom'] ?? 'Utilisateur') . ' ' . ($current_user['nom'] ?? '');
$current_user_is_medecin = $current_user['is_medecin'] ?? 0;

// ACTION : Nouveau post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'nouveau_post') {
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    if (!empty($titre) && !empty($contenu)) {
        $stmt = $pdo->prepare("INSERT INTO messages (type_message, titre, contenu, expediteur_id, date_envoi) VALUES ('public', ?, ?, ?, NOW())");
        $stmt->execute([$titre, $contenu, $current_user_id]);
        header('Location: forum.php');
        exit();
    }
}

// ACTION : Commenter
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'commenter') {
    $post_id = intval($_POST['post_id'] ?? 0);
    $contenu = trim($_POST['contenu'] ?? '');
    if ($post_id > 0 && !empty($contenu)) {
        $stmt = $pdo->prepare("INSERT INTO messages (type_message, contenu, expediteur_id, destinataire_id, date_envoi) VALUES ('public', ?, ?, ?, NOW())");
        $stmt->execute([$contenu, $current_user_id, $post_id]);
        header('Location: forum.php?post=' . $post_id);
        exit();
    }
}

// Récupération des posts avec leurs auteurs
$query = "SELECT m.*, u.nom, u.prenom, u.photo as user_photo, u.role, u.is_medecin,
          (SELECT COUNT(*) FROM messages r WHERE r.destinataire_id = m.id) as nb_commentaires,
          (SELECT MAX(date_envoi) FROM messages r WHERE r.destinataire_id = m.id) as last_activity
          FROM messages m
          JOIN users u ON m.expediteur_id = u.id
          WHERE m.type_message = 'public' AND (m.destinataire_id = 0 OR m.destinataire_id IS NULL)
          ORDER BY m.date_envoi DESC";
$posts = $pdo->query($query)->fetchAll();

// Post sélectionné
$selected_post_id = isset($_GET['post']) ? intval($_GET['post']) : ($posts[0]['id'] ?? null);
$selected_post = null;
$comments = [];

if ($selected_post_id) {
    // Récupérer le post sélectionné
    foreach ($posts as $post) {
        if ($post['id'] == $selected_post_id) {
            $selected_post = $post;
            break;
        }
    }
    
    // Récupérer les commentaires
    if ($selected_post) {
        $stmt = $pdo->prepare("SELECT m.*, u.nom, u.prenom, u.photo as user_photo, u.role, u.is_medecin 
                              FROM messages m 
                              JOIN users u ON m.expediteur_id = u.id 
                              WHERE m.destinataire_id = ? 
                              ORDER BY m.date_envoi ASC");
        $stmt->execute([$selected_post_id]);
        $comments = $stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum | SantéConnect</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        primary: { 50: '#eff6ff', 100: '#dbeafe', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8' },
                        slate: { 850: '#1e293b', 900: '#0f172a' }
                    }
                }
            }
        }
    </script>

    <style>
        /* Scrollbar personnalisée */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        /* Animations */
        .fade-in { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .slide-in { animation: slideIn 0.3s ease-out; }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        /* Effet glassmorphism */
        .glass {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        
        /* Troncation texte */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Hover effects */
        .post-item {
            transition: all 0.2s ease;
        }
        .post-item:hover {
            background: #f8fafc;
            transform: translateX(4px);
        }
        .post-item.active {
            background: #eff6ff;
            border-left-color: #2563eb;
        }
        
        /* Content expand */
        .content-preview {
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .content-full {
            display: block;
        }
        
        /* Avatar styles */
        .avatar {
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #e2e8f0;
        }
        .avatar-ring {
            box-shadow: 0 0 0 3px #fff, 0 0 0 5px #3b82f6;
        }
    </style>
</head>
<body class="bg-slate-50 h-screen overflow-hidden font-sans">

    <div class="flex h-full">
        
        <!-- Sidebar Navigation -->
        <aside class="w-20 lg:w-64 bg-slate-900 flex flex-col flex-shrink-0 transition-all">
            <!-- Logo -->
            <div class="h-16 flex items-center justify-center lg:justify-start lg:px-6 border-b border-slate-800">
                <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center">
                    <i class="fas fa-heartbeat text-white text-lg"></i>
                </div>
                <span class="hidden lg:block ml-3 text-white font-bold text-lg">SantéConnect</span>
            </div>
            
            <!-- Menu -->
            <nav class="flex-1 py-4 px-3 space-y-2">
                <a href="dashboard.php" class="flex items-center gap-3 px-3 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                    <i class="fas fa-home w-5 text-center group-hover:scale-110 transition-transform"></i>
                    <span class="hidden lg:block font-medium">Accueil</span>
                </a>
                <a href="forum.php" class="flex items-center gap-3 px-3 py-3 rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-500/30">
                    <i class="fas fa-comments w-5 text-center"></i>
                    <span class="hidden lg:block font-medium">Forum</span>
                </a>
                <a href="messagerie.php" class="flex items-center gap-3 px-3 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                    <i class="fas fa-envelope w-5 text-center group-hover:scale-110 transition-transform"></i>
                    <span class="hidden lg:block font-medium">Messages</span>
                </a>
                <a href="annuaire.php" class="flex items-center gap-3 px-3 py-3 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-all group">
                    <i class="fas fa-user-md w-5 text-center group-hover:scale-110 transition-transform"></i>
                    <span class="hidden lg:block font-medium">Annuaire</span>
                </a>
            </nav>
            
            <!-- Profil utilisateur -->
            <div class="p-3 border-t border-slate-800">
                <div class="flex items-center gap-3 p-2 rounded-xl hover:bg-slate-800 transition-all cursor-pointer">
                    <img src="<?= $current_user_photo ?>" class="w-10 h-10 rounded-full object-cover border-2 border-slate-600">
                    <div class="hidden lg:block flex-1 min-w-0">
                        <p class="text-white font-semibold text-sm truncate"><?= htmlspecialchars($current_user_nom) ?></p>
                        <p class="text-slate-400 text-xs capitalize"><?= $current_user_role ?></p>
                    </div>
                </div>
                <a href="logout.php" class="hidden lg:flex items-center gap-3 px-3 py-2 mt-2 text-red-400 hover:text-red-300 text-sm transition-all">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </aside>

        <!-- Liste des discussions (Gauche) -->
        <div class="w-full md:w-96 bg-white border-r border-slate-200 flex flex-col flex-shrink-0">
            <!-- Header -->
            <div class="h-16 px-6 border-b border-slate-100 flex items-center justify-between bg-white">
                <div>
                    <h2 class="font-bold text-slate-800">Discussions</h2>
                    <p class="text-xs text-slate-500"><?= count($posts) ?> sujets</p>
                </div>
                <button onclick="toggleModal()" class="w-10 h-10 bg-blue-600 hover:bg-blue-700 text-white rounded-full flex items-center justify-center transition-all hover:scale-105 shadow-lg shadow-blue-500/30">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            
            <!-- Filtres -->
            <div class="px-4 py-3 border-b border-slate-100 flex gap-2 overflow-x-auto">
                <button class="px-4 py-1.5 bg-slate-900 text-white text-sm rounded-full font-medium whitespace-nowrap">Tous</button>
                <button class="px-4 py-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 text-sm rounded-full font-medium whitespace-nowrap transition-all">Médecins</button>
                <button class="px-4 py-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 text-sm rounded-full font-medium whitespace-nowrap transition-all">Populaires</button>
            </div>
            
            <!-- Liste -->
            <div class="flex-1 overflow-y-auto">
                <?php foreach($posts as $post): 
                    $post_author_photo = getAvatar($post['user_photo'], $post['expediteur_id'], $post['nom']);
                    $is_active = ($selected_post_id == $post['id']);
                    $has_new = isset($post['last_activity']) && strtotime($post['last_activity']) > strtotime('-1 hour');
                ?>
                <a href="?post=<?= $post['id'] ?>" class="post-item block px-4 py-4 border-l-4 <?= $is_active ? 'active border-blue-600' : 'border-transparent hover:border-slate-300' ?> <?= $has_new ? 'bg-blue-50/50' : '' ?>">
                    <div class="flex gap-3">
                        <div class="relative flex-shrink-0">
                            <img src="<?= $post_author_photo ?>" class="w-12 h-12 rounded-full object-cover border-2 <?= $post['is_medecin'] ? 'border-blue-200' : 'border-slate-200' ?>">
                            <?php if($post['is_medecin']): ?>
                                <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-blue-500 rounded-full flex items-center justify-center border-2 border-white">
                                    <i class="fas fa-check text-white text-[8px]"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <h3 class="font-semibold text-slate-800 text-sm truncate flex-1"><?= htmlspecialchars($post['titre']) ?></h3>
                                <span class="text-xs text-slate-400 whitespace-nowrap"><?= date('H:i', strtotime($post['date_envoi'])) ?></span>
                            </div>
                            <p class="text-slate-500 text-xs line-clamp-2 mb-2"><?= htmlspecialchars(substr($post['contenu'], 0, 100)) ?>...</p>
                            <div class="flex items-center gap-3">
                                <span class="text-xs font-medium text-slate-600"><?= htmlspecialchars($post['prenom']) ?></span>
                                <?php if($post['is_medecin']): ?>
                                    <span class="px-2 py-0.5 bg-blue-100 text-blue-700 text-[10px] font-bold rounded-full">DR</span>
                                <?php endif; ?>
                                <?php if($post['nb_commentaires'] > 0): ?>
                                    <span class="flex items-center gap-1 text-xs text-slate-400 ml-auto">
                                        <i class="fas fa-comment-alt"></i> <?= $post['nb_commentaires'] ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Zone de lecture (Droite) -->
        <div class="flex-1 flex flex-col bg-slate-50/50 min-w-0">
            <?php if($selected_post): 
                $author_photo = getAvatar($selected_post['user_photo'], $selected_post['expediteur_id'], $selected_post['nom']);
            ?>
            
            <!-- Header du message -->
            <div class="h-16 px-6 bg-white border-b border-slate-200 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-3">
                    <button class="md:hidden p-2 text-slate-400 hover:text-slate-600">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div>
                        <h1 class="font-bold text-slate-800 truncate max-w-md"><?= htmlspecialchars($selected_post['titre']) ?></h1>
                        <p class="text-xs text-slate-500">Par <?= htmlspecialchars($selected_post['prenom'] . ' ' . $selected_post['nom']) ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">
                        <i class="fas fa-share-alt"></i>
                    </button>
                    <button class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">
                        <i class="fas fa-bookmark"></i>
                    </button>
                    <button class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                </div>
            </div>

            <!-- Contenu scrollable -->
            <div class="flex-1 overflow-y-auto p-6">
                <div class="max-w-3xl mx-auto space-y-6 fade-in">
                    
                    <!-- Message principal -->
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                        <div class="flex items-start gap-4 mb-4">
                            <img src="<?= $author_photo ?>" class="w-14 h-14 rounded-full object-cover border-2 <?= $selected_post['is_medecin'] ? 'border-blue-200 avatar-ring' : 'border-slate-200' ?>">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <h3 class="font-bold text-slate-800">
                                        <?= htmlspecialchars($selected_post['prenom'] . ' ' . $selected_post['nom']) ?>
                                    </h3>
                                    <?php if($selected_post['is_medecin']): ?>
                                        <span class="px-2 py-0.5 bg-blue-100 text-blue-700 text-xs font-bold rounded-full">MÉDECIN</span>
                                    <?php endif; ?>
                                    <span class="text-xs text-slate-400 ml-auto"><?= date('d M Y à H:i', strtotime($selected_post['date_envoi'])) ?></span>
                                </div>
                                <p class="text-xs text-slate-500 capitalize"><?= $selected_post['role'] ?></p>
                            </div>
                        </div>
                        
                        <h2 class="text-xl font-bold text-slate-800 mb-4"><?= htmlspecialchars($selected_post['titre']) ?></h2>
                        
                        <div id="post-content" class="content-preview text-slate-600 leading-relaxed text-sm">
                            <?= nl2br(htmlspecialchars($selected_post['contenu'])) ?>
                        </div>
                        
                        <?php if(strlen($selected_post['contenu']) > 300): ?>
                            <button onclick="toggleContent()" id="btn-read-more" class="mt-4 text-blue-600 font-semibold text-sm hover:text-blue-700 flex items-center gap-2 transition-all">
                                <span>En savoir plus</span>
                                <i class="fas fa-chevron-down transition-transform" id="icon-more"></i>
                            </button>
                        <?php endif; ?>
                        
                        <div class="mt-6 pt-4 border-t border-slate-100 flex items-center gap-6">
                            <button class="flex items-center gap-2 text-slate-500 hover:text-blue-600 transition-all text-sm font-medium">
                                <i class="far fa-thumbs-up"></i> J'aime
                            </button>
                            <button class="flex items-center gap-2 text-slate-500 hover:text-blue-600 transition-all text-sm font-medium">
                                <i class="far fa-comment-alt"></i> <?= count($comments) ?> réponses
                            </button>
                            <button class="flex items-center gap-2 text-slate-500 hover:text-blue-600 transition-all text-sm font-medium">
                                <i class="far fa-bookmark"></i> Sauvegarder
                            </button>
                        </div>
                    </div>

                    <!-- Réponses -->
                    <?php if(!empty($comments)): ?>
                    <div class="space-y-4">
                        <h3 class="font-bold text-slate-700 flex items-center gap-2">
                            <i class="fas fa-comments text-blue-500"></i>
                            Réponses (<?= count($comments) ?>)
                        </h3>
                        
                        <?php foreach($comments as $index => $com): 
                            $com_photo = getAvatar($com['user_photo'], $com['expediteur_id'], $com['nom']);
                        ?>
                        <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 slide-in" style="animation-delay: <?= $index * 0.1 ?>s">
                            <div class="flex items-start gap-3">
                                <img src="<?= $com_photo ?>" class="w-10 h-10 rounded-full object-cover border-2 <?= $com['is_medecin'] ? 'border-blue-200' : 'border-slate-200' ?>">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-semibold text-slate-800 text-sm">
                                            <?= htmlspecialchars($com['prenom'] . ' ' . $com['nom']) ?>
                                        </span>
                                        <?php if($com['is_medecin']): ?>
                                            <span class="px-1.5 py-0.5 bg-blue-100 text-blue-700 text-[10px] font-bold rounded">DR</span>
                                        <?php endif; ?>
                                        <span class="text-xs text-slate-400 ml-auto"><?= date('d M H:i', strtotime($com['date_envoi'])) ?></span>
                                    </div>
                                    <p class="text-slate-600 text-sm leading-relaxed"><?= nl2br(htmlspecialchars($com['contenu'])) ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Formulaire de réponse -->
                    <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 sticky bottom-4">
                        <form method="POST" class="flex gap-3">
                            <input type="hidden" name="action" value="commenter">
                            <input type="hidden" name="post_id" value="<?= $selected_post['id'] ?>">
                            <img src="<?= $current_user_photo ?>" class="w-10 h-10 rounded-full object-cover border-2 border-slate-200 flex-shrink-0">
                            <div class="flex-1 flex gap-2">
                                <input type="text" name="contenu" placeholder="Écrivez votre réponse..." 
                                       class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition-all"
                                       required>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-xl transition-all hover:scale-105">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <?php else: ?>
            <!-- État vide -->
            <div class="flex-1 flex items-center justify-center">
                <div class="text-center p-8">
                    <div class="w-24 h-24 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-comments text-4xl text-slate-300"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-700 mb-2">Aucune discussion sélectionnée</h3>
                    <p class="text-slate-500 mb-6">Sélectionnez une discussion dans la liste ou créez-en une nouvelle</p>
                    <button onclick="toggleModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-xl font-semibold transition-all hover:shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Nouvelle discussion
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Nouveau Post -->
    <div id="modal-post" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-2xl transform transition-all scale-100">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-xl text-slate-800">Nouvelle publication</h3>
                <button onclick="toggleModal()" class="w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-400 transition-all">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="nouveau_post">
                
                <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl">
                    <img src="<?= $current_user_photo ?>" class="w-10 h-10 rounded-full object-cover border-2 border-white shadow-sm">
                    <div>
                        <p class="font-semibold text-slate-800 text-sm"><?= htmlspecialchars($current_user_nom) ?></p>
                        <p class="text-xs text-slate-500 capitalize"><?= $current_user_role ?></p>
                    </div>
                </div>
                
                <input type="text" name="titre" placeholder="Titre de votre sujet..." 
                       class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 font-semibold transition-all"
                       required>
                
                <textarea name="contenu" rows="5" placeholder="Décrivez votre question ou sujet en détail..." 
                          class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 resize-none transition-all"
                          required></textarea>
                
                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="toggleModal()" class="flex-1 px-4 py-3 border border-slate-200 text-slate-600 rounded-xl font-semibold hover:bg-slate-50 transition-all">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 px-4 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 transition-all shadow-lg shadow-blue-500/30">
                        Publier
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleModal() {
            const modal = document.getElementById('modal-post');
            if (modal.classList.contains('hidden')) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            } else {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        }
        
        function toggleContent() {
            const content = document.getElementById('post-content');
            const btn = document.getElementById('btn-read-more');
            const icon = document.getElementById('icon-more');
            
            if (content.classList.contains('content-preview')) {
                content.classList.remove('content-preview');
                content.classList.add('content-full');
                btn.querySelector('span').textContent = 'Réduire';
                icon.style.transform = 'rotate(180deg)';
            } else {
                content.classList.remove('content-full');
                content.classList.add('content-preview');
                btn.querySelector('span').textContent = 'En savoir plus';
                icon.style.transform = 'rotate(0deg)';
            }
        }
        
        // Fermer modal avec Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.getElementById('modal-post').classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
        
        // Fermer modal en cliquant sur l'overlay
        document.getElementById('modal-post').addEventListener('click', (e) => {
            if (e.target === e.currentTarget) {
                toggleModal();
            }
        });
    </script>
</body>
</html>