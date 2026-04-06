<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/config.php';

// Redirection si non connecté
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Connexion BDD si $pdo non défini
if (!isset($pdo)) {
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=votre_base;charset=utf8mb4', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("Erreur connexion : " . $e->getMessage());
    }
}

/**
 * Récupération des posts avec jointure et compte des réponses
 * Sujets = messages avec titre non NULL (pas de destinataire)
 * Réponses = messages où destinataire_id = id du sujet
 */
$query = "SELECT m.*, u.nom, u.prenom, u.photo, u.role, 
          COUNT(r.id) as nb_reponses
          FROM messages m
          JOIN users u ON m.expediteur_id = u.id
          LEFT JOIN messages r ON r.destinataire_id = m.id AND r.type_message = 'forum'
          WHERE m.type_message = 'forum' 
          AND m.titre IS NOT NULL
          AND (m.destinataire_id IS NULL OR m.destinataire_id = 0)
          GROUP BY m.id
          ORDER BY m.date_envoi DESC";

$posts = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Médical | SantéConnect</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

    <style>
        :root { --primary: #3b82f6; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #fcfdfe; }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.6);
        }

        .content-collapsed {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .post-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .post-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.04);
        }

        .reply-box {
            display: none;
            animation: fadeInDown 0.3s ease;
        }
        
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 p-4 lg:p-10 md:ml-64">
        <div class="max-w-4xl mx-auto">
            
            <header class="mb-10 flex justify-between items-end">
                <div>
                    <span class="text-blue-600 font-bold text-sm tracking-widest uppercase">Communauté</span>
                    <h1 class="text-4xl font-black text-slate-900 tracking-tight">Forum Médical</h1>
                </div>
                <button onclick="document.getElementById('publish-form').scrollIntoView({behavior: 'smooth'})" 
                        class="bg-slate-900 text-white px-5 py-3 rounded-2xl font-bold text-sm hover:bg-blue-600 transition-all">
                    Poser une question
                </button>
            </header>

            <div id="publish-form" class="glass-panel p-8 rounded-[2.5rem] shadow-sm mb-12 animate__animated animate__fadeIn">
                <form action="traitement_post.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="text" name="sujet" placeholder="Titre de votre discussion..." required 
                           class="w-full p-4 bg-slate-50 rounded-2xl outline-none focus:ring-2 focus:ring-blue-500 font-bold text-slate-800 transition-all border-none">
                    
                    <textarea name="contenu" rows="3" placeholder="Partagez vos interrogations ou conseils..." required 
                              class="w-full p-4 bg-slate-50 rounded-2xl outline-none focus:ring-2 focus:ring-blue-500 transition-all border-none resize-none"></textarea>
                    
                    <div class="flex flex-col sm:flex-row justify-between items-center gap-4 pt-2">
                        <label class="flex items-center gap-2 text-slate-500 hover:text-blue-600 cursor-pointer font-semibold text-sm transition-colors">
                            <input type="file" name="fichier" class="hidden" id="file-input" onchange="updateFileName()">
                            <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            </div>
                            <span id="file-label">Ajouter un document</span>
                        </label>
                        
                        <button type="submit" class="w-full sm:w-auto bg-blue-600 text-white px-10 py-4 rounded-2xl font-black shadow-lg shadow-blue-100 hover:bg-blue-700 transition-all active:scale-95">
                            Lancer la discussion
                        </button>
                    </div>
                </form>
            </div>

            <div class="space-y-8">
                <?php if(empty($posts)): ?>
                    <p class="text-center text-slate-400 py-10">Aucune discussion pour le moment.</p>
                <?php endif; ?>

                <?php foreach($posts as $post): ?>
                <div class="post-card bg-white p-8 rounded-[2.5rem] border border-slate-100 shadow-sm animate__animated animate__fadeInUp">
                    
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-4">
                            <img src="uploads/profiles/<?= !empty($post['photo']) ? htmlspecialchars($post['photo']) : 'default_profile.png' ?>" 
                                 class="w-12 h-12 rounded-2xl object-cover ring-2 ring-slate-50" 
                                 alt="Avatar">
                            <div>
                                <h4 class="font-bold text-slate-900"><?= htmlspecialchars($post['prenom'].' '.$post['nom']) ?></h4>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-widest <?= $post['role'] == 'medecin' ? 'bg-blue-100 text-blue-600' : 'bg-emerald-100 text-emerald-600' ?>">
                                        <?= htmlspecialchars($post['role']) ?>
                                    </span>
                                    <span class="text-[11px] text-slate-300 font-bold uppercase">• <?= date('d M Y', strtotime($post['date_envoi'])) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <h3 class="text-2xl font-black text-slate-900 leading-tight"><?= htmlspecialchars($post['titre']) ?></h3>
                        <div class="content-wrapper">
                            <p id="content-<?= $post['id'] ?>" class="text-slate-600 leading-relaxed <?= strlen($post['contenu']) > 200 ? 'content-collapsed' : '' ?>">
                                <?= nl2br(htmlspecialchars($post['contenu'])) ?>
                            </p>
                            <?php if(strlen($post['contenu']) > 200): ?>
                            <button onclick="toggleContent(<?= $post['id'] ?>)" id="btn-<?= $post['id'] ?>" class="mt-2 text-blue-600 font-extrabold text-sm hover:underline">
                                En savoir plus...
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-8 pt-6 border-t border-slate-50 flex items-center justify-between">
                        <div class="flex gap-6">
                            <button onclick="toggleReplyBox(<?= $post['id'] ?>)" class="flex items-center gap-2 text-slate-400 hover:text-blue-600 font-bold text-sm transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                <span><?= $post['nb_reponses'] ?> Réponses</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-3">
                            <a href="discuter.php?id=<?= $post['id'] ?>" class="text-xs font-bold text-slate-400 hover:text-blue-600 uppercase tracking-wider transition-colors">Détails</a>
                            <?php if($post['expediteur_id'] == $_SESSION['user_id']): ?>
                            <button onclick="confirmDelete(<?= $post['id'] ?>)" class="text-rose-300 hover:text-rose-500 transition-colors" title="Supprimer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="reply-box-<?= $post['id'] ?>" class="reply-box mt-6 pt-6 border-t border-slate-50">
                        <form action="traitement_reponse.php" method="POST" class="flex gap-3">
                            <!-- Remplacé parent_id par thread_id pour correspondre à la logique destinataire_id -->
                            <input type="hidden" name="thread_id" value="<?= $post['id'] ?>">
                            <img src="uploads/profiles/<?= $_SESSION['photo'] ?? 'default_profile.png' ?>" class="w-10 h-10 rounded-xl object-cover" alt="Moi">
                            <div class="flex-1 space-y-3">
                                <textarea name="contenu" placeholder="Votre réponse..." required 
                                          class="w-full p-4 bg-slate-50 rounded-2xl outline-none focus:ring-2 focus:ring-blue-500 border-none resize-none text-sm"></textarea>
                                <div class="flex justify-end">
                                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-xl font-bold text-xs shadow-md hover:bg-blue-700 transition-all">Envoyer</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
        function toggleContent(id) {
            const content = document.getElementById(`content-${id}`);
            const btn = document.getElementById(`btn-${id}`);
            
            if (content.classList.contains('content-collapsed')) {
                content.classList.remove('content-collapsed');
                btn.innerText = "Réduire";
            } else {
                content.classList.add('content-collapsed');
                btn.innerText = "En savoir plus...";
            }
        }

        function toggleReplyBox(id) {
            const box = document.getElementById(`reply-box-${id}`);
            const isVisible = window.getComputedStyle(box).display === 'block';
            box.style.display = isVisible ? 'none' : 'block';
        }

        function confirmDelete(id) {
            if(confirm("Êtes-vous sûr de vouloir supprimer définitivement ce sujet et toutes ses réponses ?")) {
                window.location.href = `supprimer_post.php?id=${id}`;
            }
        }

        function updateFileName() {
            const input = document.getElementById('file-input');
            const label = document.getElementById('file-label');
            if(input.files.length > 0) {
                label.innerText = input.files[0].name;
                label.classList.add('text-blue-600');
            }
        }
    </script>
</body>
</html>