<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Sécurisation des données
$prenom_display = $_SESSION['prenom'] ?? 'Utilisateur';
$role_display   = $_SESSION['role']   ?? 'Membre';
$photo_display  = $_SESSION['photo']  ?? 'default.png';
$role           = $_SESSION['role']   ?? 'patient';

// Détection de la page active pour le style
$current_page = basename($_SERVER['PHP_SELF']);
?>

<head>
    <link href="https://googleapis.com" rel="stylesheet">
    <script src="https://tailwindcss.com"></script>
    <style>
    /* Conteneur principal en Grille */
    .grid-container {
        display: grid;
        grid-template-columns: repeat(3, 1fr); /* FORCE 3 COLONNES */
        gap: 1.5rem; /* Espace entre les colonnes */
        padding: 1rem;
    }

    /* Carte Utilisateur Optimisée */
    .user-card {
        background: white;
        border-radius: 1.5rem;
        padding: 1.25rem;
        border: 1px solid #f1f5f9;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center; /* Centre le contenu */
        text-align: center;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }

    .user-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        border-color: #3b82f6;
    }

    /* Taille de l'image réduite et stylisée */
    .user-avatar {
        width: 80px;  /* Taille réduite */
        height: 80px; /* Taille réduite */
        border-radius: 1.25rem; /* Coins arrondis modernes */
        object-fit: cover;
        margin-bottom: 1rem;
        border: 3px solid #eff6ff;
    }

    /* Badge de rôle petit et élégant */
    .role-badge {
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        background: #f8fafc;
        color: #64748b;
    }

    /* Adaptation Mobile (Passe à 1 colonne sur petit écran) */
    @media (max-width: 1024px) {
        .grid-container { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 640px) {
        .grid-container { grid-template-columns: 1fr; }
    }
</style>
</head>

<!-- Bouton Burger Flottant -->
<div class="md:hidden fixed top-4 right-4 z-50">
    <button onclick="toggleMobileMenu()" class="p-3 bg-white shadow-xl rounded-2xl text-blue-600 border border-slate-100 active:scale-90 transition-transform">
        <svg id="burger-icon" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"/>
        </svg>
    </button>
</div>

<!-- Overlay -->
<div id="mobile-overlay" onclick="toggleMobileMenu()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 hidden opacity-0 transition-opacity duration-300"></div>

<!-- Sidebar -->
<aside id="mobile-menu" class="fixed left-0 top-0 h-screen w-80 z-50 transform -translate-x-full md:translate-x-0 transition-transform shadow-2xl flex flex-col border-r border-slate-100 bg-white">
    
    <!-- Logo & Brand -->
    <div class="p-8">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-200">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <span class="text-xl font-extrabold tracking-tight text-slate-800">Santé<span class="text-blue-600">Connect</span></span>
        </div>
    </div>

    <!-- User Profile Card -->
    <div class="px-6 mb-6">
        <div class="p-4 bg-slate-50 rounded-[2rem] border border-slate-100 flex items-center gap-4">
            <div class="relative">
                <img src="uploads/<?= htmlspecialchars((string)$photo_display) ?>" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-white shadow-sm">
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></span>
            </div>
            <div class="overflow-hidden">
                <p class="text-slate-900 font-bold truncate text-sm"><?= htmlspecialchars((string)$prenom_display) ?></p>
                <p class="text-[10px] uppercase tracking-widest font-black text-blue-500"><?= htmlspecialchars((string)$role_display) ?></p>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 space-y-1">
        <a href="dashboard.php" class="nav-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Tableau de bord
        </a>
        
        <a href="forum.php" class="nav-link <?= $current_page == 'forum.php' ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/></svg>
            Forum Médical
        </a>
        <!-- Application dans votre boucle PHP -->
        <div class="grid-container">
            <?php 
              // On vérifie si $rdvs existe et n'est pas vide
              if (!empty($rdvs) && is_array($rdvs)): 
                 foreach($rdvs as $r): 
            ?>
        <div class="user-card">
            <img src="uploads/<?= htmlspecialchars((string)($r['photo'] ?? 'default.png')) ?>" class="user-avatar">
            <h3 class="font-bold text-slate-800 text-xs">
                <?= htmlspecialchars(($r['prenom'] ?? 'Inconnu') . ' ' . ($r['nom'] ?? '')) ?>
            </h3>
            <span class="role-badge"><?= htmlspecialchars($r['statut'] ?? 'En attente') ?></span>
        </div>
        <?php 
           endforeach; 
           else: 
        ?>
        <!-- Message si aucune donnée n'est trouvée -->
        <p class="col-span-3 text-center text-slate-400 text-xs py-4 italic">
            Aucun rendez-vous à afficher.
        </p>
         <?php endif; ?>
        </div>

        <a href="profil.php" class="nav-link <?= $current_page == 'profil.php' ? 'active' : '' ?>">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            Mon Profil
        </a>

        <p class="text-xs font-semibold text-gray-400 uppercase mt-8 mb-4">Informations</p>
            <a href="annuaire.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
               <i class="fas fa-address-book w-6"></i> Annuaire Médecins
            </a>

           <a href="a-propos.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
              <i class="fas fa-info-circle w-6"></i> À Propos
            </a>

            <a href="contact.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                <i class="fas fa-paper-plane w-6"></i> Contact
            </a>
    </nav>

    <!-- Logout Footer -->
    <div class="p-6">
        <a href="logout.php" class="flex items-center justify-center gap-3 w-full py-4 bg-rose-50 text-rose-600 rounded-2xl font-bold hover:bg-rose-600 hover:text-white transition-all duration-300 group">
            <svg class="w-5 h-5 group-hover:-translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            Quitter
        </a>
    </div>
</aside>

<script>
function toggleMobileMenu() {
    const menu = document.getElementById('mobile-menu');
    const overlay = document.getElementById('mobile-overlay');
    const isOpened = menu.classList.contains('translate-x-0');

    if (isOpened) {
        menu.classList.replace('translate-x-0', '-translate-x-full');
        overlay.classList.replace('opacity-100', 'opacity-0');
        setTimeout(() => overlay.classList.add('hidden'), 300);
        document.body.style.overflow = 'auto';
    } else {
        overlay.classList.remove('hidden');
        menu.classList.replace('-translate-x-full', 'translate-x-0');
        setTimeout(() => overlay.classList.replace('opacity-0', 'opacity-100'), 10);
        document.body.style.overflow = 'hidden';
    }
}
</script>
