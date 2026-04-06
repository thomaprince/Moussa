<?php
session_start();
require_once 'includes/config.php';

// 1. CONFIGURATION DE LA PAGINATION
$messages_par_page = 50;
$page_actuelle = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page_actuelle - 1) * $messages_par_page;

// 2. COMPTAGE DU NOMBRE TOTAL DE SUJETS (pour la pagination)
$count_stmt = $pdo->query("SELECT COUNT(*) FROM messages WHERE (parent_id IS NULL OR parent_id = 0) AND type_message = 'forum'");
$total_messages = $count_stmt->fetchColumn();
$total_pages = ceil($total_messages / $messages_par_page);

// 3. RÉCUPÉRATION DES SUJETS PRINCIPAUX (Pagination appliquée ici)
$query_sujets = $pdo->prepare("
    SELECT m.*, u.nom, u.prenom, u.role, u.photo,
    (SELECT COUNT(*) FROM messages r WHERE r.parent_id = m.id) as nb_reponses
    FROM messages m
    JOIN users u ON m.expediteur_id = u.id 
    WHERE (m.parent_id IS NULL OR m.parent_id = 0) 
    AND m.type_message = 'forum'
    ORDER BY m.date_envoi DESC
    LIMIT :limit OFFSET :offset
");
$query_sujets->bindValue(':limit', $messages_par_page, PDO::PARAM_INT);
$query_sujets->bindValue(':offset', $offset, PDO::PARAM_INT);
$query_sujets->execute();
$sujets = $query_sujets->fetchAll(PDO::FETCH_ASSOC);

// 4. TRAITEMENT DES RÉPONSES (Si un sujet est sélectionné via ?id=)
$id_sujet_actif = isset($_GET['id']) ? intval($_GET['id']) : 0;
$commentaires = [];
if ($id_sujet_actif > 0) {
    $query_comm = $pdo->prepare("
        SELECT m.*, u.nom, u.prenom, u.role, u.photo 
        FROM messages m
        JOIN users u ON m.expediteur_id = u.id 
        WHERE m.parent_id = ?
        ORDER BY m.date_envoi ASC
    ");
    $query_comm->execute([$id_sujet_actif]);
    $commentaires = $query_comm->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Forum SantéConnect | Communauté</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
        .role-admin { border-left: 4px solid #ef4444; }
        .role-medecin { border-left: 4px solid #3b82f6; }
        .role-membre { border-left: 4px solid #94a3b8; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen">

    <div class="max-w-6xl mx-auto px-4 py-12">
        <header class="flex justify-between items-end mb-12">
            <div>
                <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">Espace Discussion</h1>
                <p class="text-slate-500 mt-2 font-medium">Affichage des messages 1 à <?= min($total_messages, $offset + $messages_par_page) ?> sur <?= $total_messages ?></p>
            </div>
            <a href="nouveau_sujet.php" class="bg-blue-600 text-white px-6 py-3 rounded-2xl font-bold shadow-lg hover:bg-blue-700 transition-all">
                <i class="fas fa-plus mr-2"></i> Nouveau sujet
            </a>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2 space-y-4">
                <?php foreach($sujets as $msg): ?>
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-200 transition-all hover:shadow-md role-<?= $msg['role'] ?>">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <img src="uploads/<?= $msg['photo'] ?: 'default_profile.png' ?>" class="w-10 h-10 rounded-xl object-cover">
                            <div>
                                <h4 class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($msg['prenom'].' '.$msg['nom']) ?></h4>
                                <span class="text-[10px] font-black uppercase tracking-widest text-slate-400"><?= $msg['role'] ?></span>
                            </div>
                        </div>
                        <time class="text-[10px] font-bold text-slate-300"><?= date('d/m/Y', strtotime($msg['date_envoi'])) ?></time>
                    </div>

                    <a href="forum.php?id=<?= $msg['id'] ?>&page=<?= $page_actuelle ?>" class="block">
                        <h3 class="text-xl font-extrabold text-slate-800 mb-2 hover:text-blue-600 transition-colors"><?= htmlspecialchars($msg['sujet']) ?></h3>
                        <p class="text-slate-600 text-sm line-clamp-2 italic">"<?= htmlspecialchars($msg['contenu']) ?>"</p>
                    </a>

                    <div class="mt-4 pt-4 border-t border-slate-50 flex items-center gap-4 text-slate-400 text-xs font-bold">
                        <span><i class="far fa-comment-dots mr-1"></i> <?= $msg['nb_reponses'] ?> réponses</span>
                        <?php if($id_sujet_actif == $msg['id']): ?>
                            <span class="text-blue-600 animate-pulse"><i class="fas fa-eye mr-1"></i> Lecture en cours</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if($total_pages > 1): ?>
                <div class="flex justify-center gap-2 mt-8">
                    <?php for($i=1; $i<=$total_pages; $i++): ?>
                        <a href="forum.php?page=<?= $i ?>" 
                           class="w-10 h-10 flex items-center justify-center rounded-xl font-bold transition-all <?= $i == $page_actuelle ? 'bg-slate-900 text-white shadow-lg' : 'bg-white text-slate-400 hover:bg-blue-50' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="lg:col-span-1">
                <div class="sticky top-8">
                    <?php if($id_sujet_actif > 0): ?>
                        <h2 class="text-lg font-black text-slate-900 mb-6 uppercase tracking-tighter italic">Réponses des intervenants</h2>
                        <div class="space-y-4">
                            <?php if(empty($commentaires)): ?>
                                <div class="bg-white p-8 rounded-[2rem] text-center border-2 border-dashed border-slate-200">
                                    <p class="text-slate-400 text-sm font-medium">Soyez le premier à répondre !</p>
                                </div>
                            <?php else: ?>
                                <?php foreach($commentaires as $com): ?>
                                <div class="bg-white p-5 rounded-3xl shadow-sm border border-slate-100 relative">
                                    <?php if($com['role'] == 'medecin'): ?>
                                        <div class="absolute -top-2 -right-2 bg-blue-500 text-white text-[8px] px-2 py-1 rounded-full font-bold shadow-lg">EXPERT</div>
                                    <?php endif; ?>
                                    <div class="flex items-center gap-2 mb-3">
                                        <img src="uploads/<?= $com['photo'] ?: 'default_profile.png' ?>" class="w-6 h-6 rounded-lg object-cover">
                                        <span class="text-xs font-bold text-slate-700"><?= htmlspecialchars($com['prenom']) ?></span>
                                        <span class="text-[9px] text-slate-300 ml-auto"><?= date('H:i', strtotime($com['date_envoi'])) ?></span>
                                    </div>
                                    <p class="text-slate-600 text-xs leading-relaxed"><?= nl2br(htmlspecialchars($com['contenu'])) ?></p>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <form action="forum.php?id=<?= $id_sujet_actif ?>" method="POST" class="mt-6">
                                <input type="hidden" name="parent_id" value="<?= $id_sujet_actif ?>">
                                <textarea name="contenu" placeholder="Votre réponse..." required class="w-full p-4 bg-white rounded-2xl border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none"></textarea>
                                <button type="submit" name="submit_reponse" class="w-full mt-2 bg-slate-900 text-white py-3 rounded-xl font-bold text-xs uppercase hover:bg-blue-600 transition-all">Envoyer la réponse</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="bg-blue-50 p-8 rounded-[2rem] border border-blue-100 text-center">
                            <i class="fas fa-mouse-pointer text-blue-300 text-3xl mb-4"></i>
                            <p class="text-blue-900 font-bold text-sm">Sélectionnez une discussion à gauche pour voir les commentaires.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

</body>
</html>