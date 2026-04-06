<?php
//session_start();
//require_once'includes/config.php';
// --- LOGIQUE PHP ---
$host = 'localhost'; $db = 'forum_medical'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) { die('Erreur : ' . $e->getMessage()); }

$parent_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Traitement de la réponse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    $contenu = trim($_POST['contenu']);
    if (!empty($contenu)) {
        $stmt = $pdo->prepare("INSERT INTO messages (type_message, contenu, expediteur_id, parent_id, date_envoi) 
                               VALUES ('forum', ?, 1, ?, NOW())"); // 1 est l'ID test
        $stmt->execute([$contenu, $parent_id]);
        header("Location: discuter.php?id=$parent_id");
        exit();
    }
}

// Récupération des données
$sujet = $pdo->prepare("SELECT m.*, u.nom FROM messages m LEFT JOIN users u ON m.expediteur_id = u.id WHERE m.id = ?");
$sujet->execute([$parent_id]);
$data = $sujet->fetch();

$reponses = $pdo->prepare("SELECT m.*, u.nom FROM messages m LEFT JOIN users u ON m.expediteur_id = u.id WHERE m.parent_id = ? ORDER BY m.date_envoi ASC");
$reponses->execute([$parent_id]);
$list = $reponses->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum - <?= htmlspecialchars($data['sujet'] ?? 'Discussion') ?></title>
    
    <!-- CSS : Tailwind & Google Fonts -->
    <script src="https://tailwindcss.com"></script>
    <link href="https://googleapis.com" rel="stylesheet">
    
    <!-- JS : Alpine.js (Interactivité) & Lucide (Icons) -->
    <script defer src="https://unpkg.com"></script>
    <script src="https://unpkg.com"></script>

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .glass-effect { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); }
        .message-line { border-left: 2px solid #e2e8f0; margin-left: 1.5rem; padding-left: 1.5rem; }
    </style>
</head>
<body class="text-slate-800 antialiased" x-data="{ sending: false }">

    <div class="max-w-4xl mx-auto px-4 py-12">
        
        <!-- BOUTON RETOUR -->
        <button onclick="window.history.back()" 
                class="group mb-8 flex items-center gap-2 text-slate-500 hover:text-indigo-600 transition-colors font-medium">
            <i data-lucide="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition-transform"></i>
            Retour aux sujets
        </button>

        <!-- SUJET PRINCIPAL -->
        <?php if($data): ?>
        <article class="bg-white rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden mb-10 transition-all hover:shadow-2xl hover:shadow-indigo-100/30">
            <div class="p-8">
                <div class="flex items-center gap-4 mb-6">
                    <div class="h-12 w-12 rounded-2xl bg-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-lg shadow-indigo-200">
                        <?= strtoupper(substr($data['nom'], 0, 1)) ?>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900 leading-tight"><?= htmlspecialchars($data['sujet']) ?></h1>
                        <p class="text-sm text-slate-500">
                            Publié par <span class="font-semibold text-indigo-600"><?= htmlspecialchars($data['nom']) ?></span> 
                            • <time><?= date('d M Y à H:i', strtotime($data['date_envoi'])) ?></time>
                        </p>
                    </div>
                </div>
                <div class="text-slate-600 text-lg leading-relaxed bg-slate-50/50 p-6 rounded-2xl border border-slate-50 italic">
                    "<?= nl2br(htmlspecialchars($data['contenu'])) ?>"
                </div>
            </div>
            <div class="px-8 py-4 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
                <span class="text-xs font-bold uppercase tracking-widest text-slate-400">Discussion #<?= $data['id'] ?></span>
                <div class="flex gap-2">
                    <span class="px-3 py-1 bg-white text-indigo-600 text-xs font-bold rounded-full border border-indigo-100 shadow-sm capitalize">
                        <?= $data['type_message'] ?>
                    </span>
                </div>
            </div>
        </article>
        <?php endif; ?>

        <!-- FIL DES RÉPONSES -->
        <section class="space-y-6 mb-12">
            <h3 class="text-sm font-bold text-slate-400 uppercase tracking-widest flex items-center gap-3">
                <i data-lucide="message-square" class="w-4 h-4"></i>
                <?= count($list) ?> Réponses de la communauté
            </h3>

            <?php foreach($list as $rep): ?>
            <div class="message-line">
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm relative group hover:border-indigo-200 transition-colors">
                    <div class="flex justify-between items-center mb-3">
                        <span class="text-sm font-bold text-slate-900"><?= htmlspecialchars($rep['nom']) ?></span>
                        <span class="text-[10px] font-medium text-slate-400 uppercase"><?= date('H:i', strtotime($rep['date_envoi'])) ?></span>
                    </div>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        <?= nl2br(htmlspecialchars($rep['contenu'])) ?>
                    </p>
                </div>
            </div>
            <?php endforeach; ?>
        </section>

        <!-- FORMULAIRE DE RÉPONSE -->
        <section class="sticky bottom-8">
            <form method="POST" @submit="sending = true" 
                  class="bg-white/90 glass-effect p-2 rounded-3xl shadow-2xl border border-white flex flex-col gap-2">
                <textarea name="contenu" required rows="3"
                    class="w-full bg-transparent border-0 focus:ring-0 p-4 text-slate-700 placeholder-slate-400 text-sm resize-none"
                    placeholder="Écrivez votre réponse ici..."></textarea>
                
                <div class="flex justify-between items-center p-2">
                    <div class="flex gap-2 ml-2">
                         <button type="button" class="p-2 text-slate-400 hover:text-indigo-600 transition"><i data-lucide="paperclip" class="w-4 h-4"></i></button>
                         <button type="button" class="p-2 text-slate-400 hover:text-indigo-600 transition"><i data-lucide="smile" class="w-4 h-4"></i></button>
                    </div>
                    <button type="submit" name="reply" 
                        class="bg-indigo-600 text-white px-6 py-3 rounded-2xl font-bold text-sm hover:bg-indigo-700 transition flex items-center gap-2 shadow-lg shadow-indigo-200 active:scale-95"
                        :class="sending ? 'opacity-50 cursor-not-allowed' : ''">
                        <span x-show="!sending">Envoyer au forum</span>
                        <span x-show="sending">Envoi...</span>
                        <i data-lucide="send" class="w-4 h-4"></i>
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- INITIALISATION JAVASCRIPT -->
    <script>
        // Active les icônes Lucide
        lucide.createIcons();

        // Animation d'entrée pour les messages
        document.querySelectorAll('.message-line').forEach((el, index) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(10px)';
            el.style.transition = `all 0.4s ease ${index * 0.1}s`;
            setTimeout(() => {
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>
