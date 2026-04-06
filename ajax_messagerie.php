<?php
session_start();
require_once 'includes/config.php';

// 1. Vérification connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$my_id = $_SESSION['user_id'];

// 2. Récupérer l'ID du contact depuis l'URL
$contact_id = isset($_GET['contact_id']) ? intval($_GET['contact_id']) : 0;

// 3. Charger la liste des contacts (Tous les utilisateurs sauf moi)
$query_contacts = $pdo->prepare("SELECT id, nom, prenom, role, photo FROM users WHERE id != ? ORDER BY prenom ASC");
$query_contacts->execute([$my_id]);
$liste_contacts = $query_contacts->fetchAll(PDO::FETCH_ASSOC);

// 4. Charger les infos du contact sélectionné
$active_contact = null;
if ($contact_id > 0) {
    $query_active = $pdo->prepare("SELECT id, nom, prenom, role, photo FROM users WHERE id = ?");
    $query_active->execute([$contact_id]);
    $active_contact = $query_active->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Messagerie Privée | SantéConnect</title>
    <script src="https://tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com">
    <style>
        @import url('https://googleapis.com');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        .scroll-hide::-webkit-scrollbar { width: 4px; }
        .scroll-hide::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="flex h-screen overflow-hidden">

    <!-- Sidebar principale de votre site -->
    <?php if(file_exists('sidebar.php')) include 'sidebar.php'; ?>

    <!-- CONTENEUR MESSAGERIE -->
    <main class="flex-1 flex lg:ml-72 h-full">
        
        <!-- COLONNE GAUCHE : LISTE DES UTILISATEURS -->
        <div class="w-full lg:w-80 border-r bg-white flex flex-col shadow-sm">
            <div class="p-6 border-b bg-white/50 backdrop-blur-md sticky top-0 z-10">
                <h2 class="text-xl font-black text-slate-800 tracking-tight">Messages</h2>
                <p class="text-[10px] text-slate-400 font-bold uppercase mt-1">Vos contacts</p>
            </div>
            
            <div class="flex-1 overflow-y-auto scroll-hide p-2 space-y-1">
                <?php if (empty($liste_contacts)): ?>
                    <p class="text-center text-slate-400 text-xs mt-10">Aucun autre utilisateur trouvé.</p>
                <?php else: ?>
                    <?php foreach($liste_contacts as $c): ?>
                        <a href="?contact_id=<?= $c['id'] ?>" 
                           class="flex items-center gap-3 p-3 rounded-2xl transition-all <?= $contact_id == $c['id'] ? 'bg-blue-600 text-white shadow-lg shadow-blue-100' : 'hover:bg-slate-50 text-slate-700' ?>">
                            <div class="relative">
                                <img src="uploads/<?= $c['photo'] ?: 'default.png' ?>" class="w-11 h-11 rounded-xl object-cover border-2 <?= $contact_id == $c['id'] ? 'border-blue-400' : 'border-white' ?>">
                                <div class="absolute -bottom-1 -right-1 w-3 h-3 bg-green-500 border-2 border-white rounded-full"></div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-sm truncate"><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></h4>
                                <p class="text-[9px] font-medium opacity-70 uppercase tracking-wider"><?= $c['role'] ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- COLONNE DROITE : CHAT -->
        <div class="hidden lg:flex flex-1 flex-col bg-slate-50/50">
            <?php if ($active_contact): ?>
                <!-- Header Chat -->
                <header class="h-16 border-b bg-white flex items-center px-8 justify-between shadow-sm">
                    <div class="flex items-center gap-4">
                        <img src="uploads/<?= $active_contact['photo'] ?: 'default.png' ?>" class="w-9 h-9 rounded-full object-cover">
                        <div>
                            <h3 class="font-black text-slate-800 text-sm italic underline decoration-blue-500 underline-offset-4">
                                <?= htmlspecialchars($active_contact['prenom'] . ' ' . $active_contact['nom']) ?>
                            </h3>
                            <span class="text-[9px] text-green-500 font-bold uppercase tracking-widest">En ligne</span>
                        </div>
                    </div>
                </header>

                <!-- Zone de messages -->
                <div id="chat-box" class="flex-1 overflow-y-auto p-6 space-y-4 scroll-hide">
                    <!-- Chargé par AJAX -->
                </div>

                <!-- Input Message -->
                <div class="p-6 bg-white border-t">
                    <form id="msgForm" class="flex gap-2 bg-slate-100 p-2 rounded-2xl border border-slate-200">
                        <input type="hidden" name="contact_id" value="<?= $contact_id ?>">
                        <input type="text" name="contenu" id="msgInput" autocomplete="off" required
                               placeholder="Écrire un message à <?= htmlspecialchars($active_contact['prenom']) ?>..." 
                               class="flex-1 bg-transparent p-3 outline-none text-sm font-medium text-slate-600">
                        <button type="submit" class="bg-blue-600 text-white w-12 h-12 rounded-xl hover:bg-slate-900 transition-all flex items-center justify-center shadow-lg">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>

            <?php else: ?>
                <!-- Écran vide -->
                <div class="flex-1 flex flex-col items-center justify-center">
                    <div class="w-32 h-32 bg-white rounded-[2.5rem] shadow-xl shadow-slate-100 flex items-center justify-center mb-6 border border-slate-50">
                        <i class="fas fa-comments text-5xl text-blue-500/20"></i>
                    </div>
                    <h3 class="text-slate-800 font-black text-xl uppercase tracking-tighter italic">Votre Messagerie</h3>
                    <p class="text-slate-400 text-sm mt-2 font-medium">Sélectionnez un contact pour démarrer une discussion</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- SCRIPTS -->
    <script>
    let lastId = 0;
    const contactId = <?= $contact_id ?>;
    const chatBox = document.getElementById('chat-box');

    async function loadMessages() {
        if (contactId === 0 || !chatBox) return;
        try {
            const res = await fetch(`ajax_messagerie.php?action=fetch&contact_id=${contactId}&last_id=${lastId}`);
            const messages = await res.json();

            messages.forEach(msg => {
                const isMe = msg.expediteur_id == <?= $my_id ?>;
                const html = `
                    <div id="msg-${msg.id}" class="flex ${isMe ? 'justify-end' : 'justify-start'}">
                        <div class="max-w-[70%] group">
                            <div class="p-4 rounded-[2rem] shadow-sm text-sm ${isMe ? 'bg-blue-600 text-white rounded-tr-none' : 'bg-white text-slate-700 border border-slate-100 rounded-tl-none'}">
                                ${msg.contenu}
                            </div>
                            <div class="flex items-center gap-3 mt-1 px-2 ${isMe ? 'flex-row-reverse' : ''}">
                                <span class="text-[8px] text-slate-400 font-bold uppercase tracking-tighter italic">Envoyé le ${msg.date_envoi}</span>
                                ${isMe ? `<button onclick="deleteMsg(${msg.id})" class="text-[8px] text-red-400 uppercase font-black hover:underline">Supprimer</button>` : ''}
                            </div>
                        </div>
                    </div>`;
                chatBox.insertAdjacentHTML('beforeend', html);
                lastId = msg.id;
                chatBox.scrollTop = chatBox.scrollHeight;
            });
        } catch(e) {}
    }

    document.getElementById('msgForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const input = document.getElementById('msgInput');
        if(!input.value.trim()) return;

        const formData = new FormData(e.target);
        await fetch('ajax_messagerie.php', { method: 'POST', body: formData });
        input.value = '';
        loadMessages();
    });

    async function deleteMsg(id) {
        if(confirm('Supprimer ce message ?')) {
            const params = new URLSearchParams();
            params.append('delete_id', id);
            await fetch('ajax_messagerie.php', { method: 'POST', body: params });
            document.getElementById(`msg-${id}`).remove();
        }
    }

    if(contactId > 0) {
        loadMessages();
        setInterval(loadMessages, 3000);
    }
    </script>
</body>
</html>
