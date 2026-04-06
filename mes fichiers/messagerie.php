<?php
session_start();
require_once 'includes/config.php';
if(!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }

$user_id = $_SESSION['user_id'];
$contact_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// 1. Mise à jour présence (Online)
$pdo->prepare("UPDATE users SET derniere_activite = NOW() WHERE id = ?")->execute([$user_id]);

// 2. Marquer comme lu si on ouvre une discussion
if($contact_id) {
    $pdo->prepare("UPDATE messages SET lu = 1 WHERE expediteur_id = ? AND destinataire_id = ?")->execute([$contact_id, $user_id]);
}

// 3. Liste des contacts avec aperçu du dernier message et compteur non-lus
$contacts_query = $pdo->prepare("
    SELECT u.id, u.nom, u.prenom, u.photo, u.role, u.derniere_activite,
    (SELECT contenu FROM messages WHERE (expediteur_id = u.id AND destinataire_id = ?) OR (expediteur_id = ? AND destinataire_id = u.id) ORDER BY date_envoi DESC LIMIT 1) as dernier_msg,
    (SELECT COUNT(*) FROM messages WHERE expediteur_id = u.id AND destinataire_id = ? AND lu = 0) as non_lus
    FROM users u WHERE u.id != ? ORDER BY derniere_activite DESC
");
$contacts_query->execute([$user_id, $user_id, $user_id, $user_id]);
$all_contacts = $contacts_query->fetchAll();

$current_c = null;
if($contact_id) {
    $st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([$contact_id]);
    $current_c = $st->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Messagerie Live | SantéConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>

        body{
            padding: 4px 4%;
        }
        .chat-area { 
            height: calc(100vh - 180px); 
        }
        .msg-bubble { 
            max-width: 75%; 
            position: relative; 
        }
        .msg-actions { 
            display: none; 
            position: absolute; 
            top: -20px; right: 0; 
            background: white; 
            border-radius: 8px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); padding: 2px 8px; 
            z-index: 10; 
        }
        .msg-bubble:hover .msg-actions { 
            display: flex; gap: 8px; 
        }
    </style>
</head>
<body class="flex bg-slate-50 h-screen overflow-hidden">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 flex flex-col md:ml-64 relative h-full">
        <div class="flex flex-1 overflow-hidden">
            
            <aside class="w-80 bg-white border-r border-slate-100 flex flex-col shrink-0">
                <div class="p-6 border-b border-slate-50">
                    <h2 class="text-xl font-bold">Messages</h2>
                </div>
                <div class="flex-1 overflow-y-auto p-2 space-y-1">
                    <?php foreach($all_contacts as $c): 
                        $is_online = (strtotime($c['derniere_activite']) > strtotime("-5 minutes"));
                    ?>
                    <a href="messagerie.php?id=<?= $c['id'] ?>" class="flex items-center gap-3 p-3 rounded-2xl transition-all <?= $contact_id == $c['id'] ? 'bg-blue-50 border-blue-100' : 'hover:bg-slate-50' ?>">
                        <div class="relative">
                            <img src="uploads/<?= $c['photo'] ?: 'default.png' ?>" class="w-12 h-12 rounded-xl object-cover">
                            <?php if($is_online): ?>
                                <span class="absolute -bottom-1 -right-1 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-center">
                                <h4 class="font-bold text-sm truncate"><?= $c['prenom'] ?></h4>
                                <?php if($c['non_lus'] > 0): ?>
                                    <span class="bg-blue-600 text-white text-[10px] px-1.5 rounded-full font-bold animate-bounce"><?= $c['non_lus'] ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="text-[10px] text-slate-400 truncate"><?= $c['dernier_msg'] ?: 'Aucun message' ?></p>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </aside>

            <section class="flex-1 flex flex-col bg-white">
                <?php if($current_c): ?>
                    <div class="p-4 border-b flex justify-between items-center px-8 bg-white/80 backdrop-blur-md">
                        <div class="flex items-center gap-3">
                            <img src="uploads/<?= $current_c['photo'] ?: 'default.png' ?>" class="w-10 h-10 rounded-full object-cover">
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm"><?= $current_c['prenom'] ?> <?= $current_c['nom'] ?></h3>
                                <span class="text-[10px] text-emerald-500 font-bold uppercase tracking-widest">
                                    <?= (strtotime($current_c['derniere_activite']) > strtotime("-5 minutes")) ? '● En ligne' : 'Hors ligne' ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div id="chat-box" class="flex-1 overflow-y-auto p-6 space-y-4 bg-slate-50/50 chat-area">
                        </div>

                    <div class="p-4 border-t bg-white">
                        <form id="chat-form" class="flex items-center gap-2 max-w-4xl mx-auto">
                            <input type="hidden" name="destinataire_id" value="<?= $contact_id ?>">
                            <input type="text" name="contenu" id="msg-input" placeholder="Votre message..." required 
                                   class="flex-1 bg-slate-100 border-none rounded-2xl py-3 px-6 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            <button type="submit" class="bg-blue-600 text-white p-3 rounded-xl hover:scale-105 transition-all">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>

                <?php else: ?>
                    <div class="flex-1 flex flex-col items-center justify-center">
                        <img src="https://cdn-icons-png.flaticon.com/512/3062/3062634.png" class="w-32 opacity-20 mb-4">
                        <p class="text-slate-400 font-medium">Sélectionnez une conversation</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <script>
        const chatBox = document.getElementById('chat-box');
        const contactId = <?= json_encode($contact_id) ?>;

        function loadMessages() {
            if(!contactId) return;
            fetch(`fetch_messages.php?id=${contactId}`)
                .then(res => res.text())
                .then(html => {
                    const isAtBottom = chatBox.scrollHeight - chatBox.scrollTop <= chatBox.clientHeight + 100;
                    chatBox.innerHTML = html;
                    if(isAtBottom) chatBox.scrollTop = chatBox.scrollHeight;
                });
        }

        // Envoyer un message
        document.getElementById('chat-form')?.addEventListener('submit', function(e) {
            e.preventDefault();
            fetch('envoyer_prive.php', { method: 'POST', body: new FormData(this) })
            .then(() => { this.reset(); loadMessages(); });
        });

        // Supprimer un message
        function deleteMsg(id) {
            if(confirm('Supprimer ce message ?')) {
                fetch(`actions_message.php?action=delete&id=${id}`).then(() => loadMessages());
            }
        }

        // Modifier un message (Prompt simplifié)
        function editMsg(id, oldContent) {
            const newContent = prompt("Modifier le message :", oldContent);
            if(newContent && newContent !== oldContent) {
                const formData = new FormData();
                formData.append('id', id);
                formData.append('contenu', newContent);
                fetch(`actions_message.php?action=edit`, { method: 'POST', body: formData }).then(() => loadMessages());
            }
        }

        if(contactId) {
            setInterval(loadMessages, 3000);
            loadMessages();
        }
    </script>
</body>
</html>