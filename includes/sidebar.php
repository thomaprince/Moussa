<?php
// Récupérer le nombre de messages non lus pour le badge
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND lu = 'non'");
    $stmt->execute([$_SESSION['user_id']]);
    $unread_count = $stmt->fetchColumn();
}
?>
<aside class="w-72 bg-slate-900 text-white flex flex-col h-screen fixed left-0 top-0 z-20 hidden lg:flex">
    <!-- Logo -->
    <div class="h-16 flex items-center px-6 border-b border-slate-800">
        <i class="fas fa-heartbeat text-blue-400 text-2xl mr-3"></i>
        <span class="text-xl font-bold">MediConnect</span>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 py-6 px-3 space-y-1 overflow-y-auto">
        <a href="dashboard.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
            <i class="fas fa-home w-6"></i>
            <span>Tableau de bord</span>
        </a>
        
        <a href="messagerie.php" class="flex items-center px-4 py-3 bg-blue-600 text-white rounded-lg transition relative">
            <i class="fas fa-comments w-6"></i>
            <span>Messagerie</span>
            <?php if ($unread_count > 0): ?>
                <span class="absolute right-3 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full msg-badge">
                    <?= $unread_count ?>
                </span>
            <?php endif; ?>
        </a>
        
        <a href="repertoire.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
            <i class="fas fa-user-md w-6"></i>
            <span>Répertoire</span>
        </a>
        
        <a href="forum.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
            <i class="fas fa-users w-6"></i>
            <span>Forum</span>
        </a>
        
        <a href="profil.php" class="flex items-center px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-lg transition">
            <i class="fas fa-user w-6"></i>
            <span>Mon profil</span>
        </a>
    </nav>

    <!-- Profil utilisateur -->
    <div class="p-4 border-t border-slate-800">
        <div class="flex items-center gap-3">
            <img src="uploads/profiles/<?= htmlspecialchars($_SESSION['user_photo'] ?? 'default_profile.png') ?>" 
                 class="w-10 h-10 rounded-full object-cover border-2 border-slate-600">
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium truncate"><?= htmlspecialchars($_SESSION['user_nom'] ?? 'Utilisateur') ?></p>
                <p class="text-xs text-slate-400">En ligne</p>
            </div>
            <a href="logout.php" class="text-slate-400 hover:text-white transition">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</aside>

<!-- Bouton menu mobile -->
<button onclick="document.querySelector('aside').classList.toggle('hidden'); document.querySelector('aside').classList.toggle('fixed');" 
        class="lg:hidden fixed top-4 left-4 z-30 bg-slate-900 text-white p-3 rounded-lg shadow-lg">
    <i class="fas fa-bars"></i>
</button>