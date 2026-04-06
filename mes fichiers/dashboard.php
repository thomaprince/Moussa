<?php
session_start();
if(!isset($_SESSION['user_id'])) header('Location: login.php');

$role = $_SESSION['role'];
$prenom = $_SESSION['prenom'] ?? 'Utilisateur';
$photo = !empty($_SESSION['photo']) ? $_SESSION['photo'] : 'default_profile.png';

// Simulation de présence en ligne (à coupler avec une base de données)
$online_status = true; 
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo ucfirst($role); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com">
    <style>
        @import url('https://googleapis.com');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border: 1px solid rgba(226, 232, 240, 0.8); }
        .nav-link:hover { background: #eff6ff; color: #2563eb; transform: translateX(5px); }
        .nav-link { transition: all 0.3s ease; }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- SIDEBAR -->
    <aside class="w-72 bg-white border-r border-gray-200 hidden lg:flex flex-col">
        <div class="p-8 text-2xl font-bold text-blue-600 flex items-center gap-2">
            <i class="fas fa-heartbeat"></i> SantéConnect
        </div>
        
        <nav class="flex-1 px-6 space-y-2">
            <p class="text-xs font-semibold text-gray-400 uppercase mb-4">Menu Principal</p>
            
            <a href="dashboard.php" class="nav-link flex items-center p-3 text-blue-600 bg-blue-50 rounded-xl font-bold">
                <i class="fas fa-th-large w-6"></i> Dashboard
            </a>

            <!-- FONCTIONS COMMUNES : MESSAGERIE & FORUM -->
            <a href="messagerie.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                <i class="fas fa-envelope w-6"></i> Boite de réception
                <span class="ml-auto bg-red-500 text-white text-xs px-2 py-1 rounded-full">3</span>
            </a>
            <a href="forum.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                <i class="fas fa-comments w-6"></i> Forum Médical
            </a>

            <!-- SECTION ADMIN -->
            <?php if($role == 'admin'): ?>
                <p class="text-xs font-semibold text-gray-400 uppercase mt-8 mb-4">Administration</p>
                <a href="gestion_users.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-users w-6"></i> Gestion Utilisateurs
                </a>
                <a href="gestion_formations.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-graduation-cap w-6"></i> Inscriptions Formations
                </a>
                <a href="contact_messages.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-headset w-6"></i> Support / Contact
                </a>

            <!-- SECTION PATIENT -->
            <?php elseif($role == 'patient'): ?>
                <p class="text-xs font-semibold text-gray-400 uppercase mt-8 mb-4">Ma Santé</p>
                <a href="mes_rdv.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-calendar-check w-6"></i> Mes Rendez-vous
                </a>
                <a href="dossier_medical.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-file-medical w-6"></i> Mon Dossier
                </a>
                <a href="formations.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-book-medical w-6"></i> Mes Formations
                </a>

            <!-- SECTION MEDECIN -->
            <?php elseif($role == 'medecin'): ?>
                <p class="text-xs font-semibold text-gray-400 uppercase mt-8 mb-4">Cabinet</p>
                <a href="planning.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-calendar-alt w-6"></i> Mon Planning
                </a>
                <a href="mes_patients.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-user-md w-6"></i> Mes Patients
                </a>
                <a href="formations.php" class="nav-link flex items-center p-3 text-gray-600 rounded-xl">
                    <i class="fas fa-university w-6"></i> Formations Pro
                </a>
            <?php endif; ?>
        </nav>

        <div class="p-6 border-t border-gray-100">
            <a href="logout.php" class="flex items-center p-3 text-red-500 hover:bg-red-50 rounded-xl transition-all">
                <i class="fas fa-sign-out-alt w-6"></i> Déconnexion
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 flex flex-col">
        
        <!-- TOP NAV -->
        <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8">
            <div class="relative w-96">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                <input type="text" placeholder="Rechercher un membre, un dossier..." class="w-full bg-gray-50 border-none rounded-lg py-2 pl-10 focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex items-center gap-6">
                <div class="text-right">
                    <p class="text-sm font-bold text-gray-800"><?php echo $prenom; ?></p>
                    <p class="text-xs text-blue-500 font-semibold uppercase tracking-wider"><?php echo $role; ?></p>
                </div>
                <div class="relative">
                    <img src="uploads/<?php echo $photo; ?>" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-blue-100" alt="Profil">
                    <?php if($online_status): ?>
                        <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></span>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- DASHBOARD CONTENT -->
        <div class="p-8 overflow-y-auto">
            <div class="mb-8">
                <h2 class="text-3xl font-bold text-gray-800">Mon Tableau de Bord</h2>
                <p class="text-gray-500">Voici un aperçu de vos activités aujourd'hui.</p>
            </div>

            <!-- CARDS STATISTIQUES (DYNAMIQUES SELON ROLE) -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <?php if($role == 'admin'): ?>
                    <div class="glass-card p-6 rounded-3xl shadow-sm">
                        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mb-4 text-xl"><i class="fas fa-users"></i></div>
                        <p class="text-gray-500 text-sm font-medium">Membres Actifs</p>
                        <h3 class="text-2xl font-bold">1,284</h3>
                    </div>
                    <div class="glass-card p-6 rounded-3xl shadow-sm">
                        <div class="w-12 h-12 bg-yellow-100 text-yellow-600 rounded-2xl flex items-center justify-center mb-4 text-xl"><i class="fas fa-clock"></i></div>
                        <p class="text-gray-500 text-sm font-medium">Formations en attente</p>
                        <h3 class="text-2xl font-bold">12</h3>
                    </div>
                <?php else: ?>
                    <div class="glass-card p-6 rounded-3xl shadow-sm">
                        <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-2xl flex items-center justify-center mb-4 text-xl"><i class="fas fa-calendar-day"></i></div>
                        <p class="text-gray-500 text-sm font-medium">RDV cette semaine</p>
                        <h3 class="text-2xl font-bold">03</h3>
                    </div>
                <?php endif; ?>

                <div class="glass-card p-6 rounded-3xl shadow-sm">
                    <div class="w-12 h-12 bg-red-100 text-red-600 rounded-2xl flex items-center justify-center mb-4 text-xl"><i class="fas fa-comment-dots"></i></div>
                    <p class="text-gray-500 text-sm font-medium">Nouveaux messages</p>
                    <h3 class="text-2xl font-bold">05</h3>
                </div>
            </div>

            <!-- CONTENU PRINCIPAL (TABLES / LISTES) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- ZONE GAUCHE (Plus large) -->
                <div class="lg:col-span-2 space-y-8">
                    <div class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100">
                        <div class="flex justify-between items-center mb-6">
                            <h4 class="text-xl font-bold text-gray-800">
                                <?php 
                                    if($role == 'admin') echo "Gestion des Utilisateurs";
                                    elseif($role == 'medecin') echo "Prochains Patients";
                                    else echo "Historique de mes Consultations";
                                ?>
                            </h4>
                            <button class="text-blue-600 font-semibold text-sm hover:underline">Voir tout</button>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <!-- Ici, injectez vos tableaux SQL en fonction du rôle -->
                            <p class="text-gray-400 text-center py-10 italic">Aucune donnée récente à afficher.</p>
                        </div>
                    </div>
                </div>

                <!-- ZONE DROITE (Sidebar interne) -->
                <div class="space-y-8">
                    <!-- Notifications -->
                    <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                        <h4 class="text-lg font-bold mb-4">Notifications</h4>
                        <div class="space-y-4">
                            <div class="flex gap-4 p-3 bg-blue-50 rounded-2xl">
                                <div class="text-blue-500 mt-1"><i class="fas fa-info-circle"></i></div>
                                <div>
                                    <p class="text-sm font-bold">Rappel Formation</p>
                                    <p class="text-xs text-gray-500">Demain à 14h00</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Membres en ligne (Conceptuel) -->
                    <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                        <h4 class="text-lg font-bold mb-4">Membres en ligne</h4>
                        <div class="flex -space-x-2">
                            <img class="w-10 h-10 rounded-full border-2 border-white ring-2 ring-green-400" src="https://ui-avatars.com" alt="">
                            <img class="w-10 h-10 rounded-full border-2 border-white ring-2 ring-green-400" src="https://ui-avatars.com" alt="">
                            <div class="w-10 h-10 rounded-full bg-gray-100 border-2 border-white flex items-center justify-center text-xs font-bold text-gray-500">+12</div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

</body>
</html>
