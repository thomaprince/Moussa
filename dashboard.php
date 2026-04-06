<?php
session_start();
// 1. Sécurité et Connexion
if(!isset($_SESSION['user_id'])) header('Location: login.php');

$host = 'localhost'; 
$db   = 'forum_medical'; 
$user = 'root'; 
$pass = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// 2. Variables de session
$role = $_SESSION['role'] ?? 'patient';
$user_id = $_SESSION['user_id'];
$prenom = $_SESSION['prenom'] ?? 'Utilisateur';
$photo = !empty($_SESSION['photo']) ? $_SESSION['photo'] : 'default_profile.png';

// 3. Récupération des données selon le besoin (Exemple RDV)
$rdvs = [];
try {
    $query = ($role == 'medecin') 
        ? "SELECT r.*, u.nom as nom_patient FROM rendez_vous r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.date_rdv DESC LIMIT 5"
        : "SELECT r.*, u.nom as nom_medecin FROM rendez_vous r LEFT JOIN users u ON r.medecin_id = u.id WHERE r.user_id = ? ORDER BY r.date_rdv DESC";
    $stmt = $pdo->prepare($query);
    $role == 'medecin' ? $stmt->execute() : $stmt->execute([$user_id]);
    $rdvs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $error = $e->getMessage(); }
?>

<!DOCTYPE html>
<html lang="fr" x-data="{ sidebarOpen: true, openModal: false, selectedUser: {} }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👥 Forum Médical | <?php echo ucfirst($role); ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background-color: #f8fafc; 
            scroll-behavior: smooth; 
        }
        .glass-effect { 
            background: rgba(255, 255, 255, 0.7); 
            backdrop-filter: blur(12px); 
            border: 1px solid rgba(255, 255, 255, 0.5); 
        }
        .nav-link { 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
        }
        .nav-link:hover { 
            transform: translateX(8px); 
        }
        .active-link { 
            background: linear-gradient(90deg, #eff6ff 0%, #ffffff 100%); 
            border-left: 4px solid #2563eb; color: #2563eb !important; 
        }
        [x-cloak] { 
            display: none !important; 
        }
    </style>
</head>
<body class="flex min-h-screen">

    <aside :class="sidebarOpen ? 'w-72' : 'w-20'" class="bg-white border-r border-slate-200 transition-all duration-300 flex flex-col sticky top-0 h-screen z-40">
        <div class="p-6 flex items-center justify-between">
            <h1 x-show="sidebarOpen" class="text-xl font-extrabold text-blue-600 flex items-center gap-2">
                <i class="fas fa-heartbeat"></i> Forum Médical
            </h1>
            <button @click="sidebarOpen = !sidebarOpen" class="p-2 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-500">
                <i data-lucide="menu" class="w-5 h-5"></i>
            </button>
        </div>

        <nav class="flex-1 px-4 space-y-2 mt-4 overflow-y-auto">
            <p x-show="sidebarOpen" class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-4 mb-2">Menu Principal</p>
            
            <a href="dashboard.php" class="nav-link flex items-center gap-4 p-3 rounded-xl active-link text-slate-600 font-bold">
                <i data-lucide="layout-dashboard" class="w-5 h-5 text-blue-600"></i> <span x-show="sidebarOpen">Tableau de bord</span>
            </a>

            <a href="forum.php" class="nav-link flex items-center gap-4 p-3 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">
                <i data-lucide="message-square" class="w-5 h-5"></i> <span x-show="sidebarOpen">Forum Médical</span>
            </a>
            
            <a href="messagerie.php" class="nav-link flex items-center gap-4 p-3 rounded-xl text-slate-600 font-semibold hover:bg-slate-50 relative">
                <i data-lucide="mail" class="w-5 h-5"></i> <span x-show="sidebarOpen">Messages Privés</span>
                <span class="absolute top-2 right-2 bg-rose-500 text-white text-[10px] px-1.5 py-0.5 rounded-full">3</span>
            </a>

            <?php if($role == 'medecin'): ?>
                <p x-show="sidebarOpen" class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-4 mt-8 mb-2">Cabinet</p>
                <a href="planning.php" class="nav-link flex items-center gap-4 p-3 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">
                    <i data-lucide="calendar" class="w-5 h-5"></i> <span x-show="sidebarOpen">Mon Planning</span>
                </a>
                <a href="annuaire.php" class="nav-link flex items-center gap-4 p-3 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">
                    <i data-lucide="book-user" class="w-5 h-5"></i> <span x-show="sidebarOpen">Annuaire Confrères</span>
                </a>
            <?php else: ?>
                <p x-show="sidebarOpen" class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-4 mt-8 mb-2">Santé</p>
                <a href="annuaire.php" class="nav-link flex items-center gap-4 p-3 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">
                    <i data-lucide="search" class="w-5 h-5"></i> <span x-show="sidebarOpen">Trouver un médecin</span>
                </a>
                <a href="mes_rdv.php" class="nav-link flex items-center gap-4 p-3 rounded-xl text-slate-600 font-semibold hover:bg-slate-50">
                    <i data-lucide="check-circle" class="w-5 h-5"></i> <span x-show="sidebarOpen">Mes Rendez-vous</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="p-4 border-t border-slate-100">
            <a href="logout.php" class="flex items-center gap-4 p-3 text-rose-500 font-bold rounded-xl hover:bg-rose-50 transition-all">
                <i data-lucide="log-out" class="w-5 h-5"></i> <span x-show="sidebarOpen">Quitter</span>
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col overflow-hidden">
        
        <header class="h-20 glass-effect sticky top-0 z-30 flex items-center justify-between px-8">
            <div class="flex items-center gap-4 flex-1 text-slate-400">
                <i data-lucide="search" class="w-5 h-5"></i>
                <input type="text" placeholder="Rechercher..." class="bg-transparent border-none outline-none text-slate-800 w-1/2">
            </div>

            <div class="flex items-center gap-6">
                <button class="relative p-2 text-slate-400 hover:text-blue-600">
                    <i data-lucide="bell" class="w-6 h-6"></i>
                    <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-blue-600 border-2 border-white rounded-full"></span>
                </button>

                <div class="flex items-center gap-4 border-l pl-6 border-slate-200">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-black text-slate-900 leading-none"><?php echo $prenom; ?></p>
                        <p class="text-[10px] font-bold text-blue-500 uppercase tracking-tighter mt-1"><?php echo $role; ?></p>
                    </div>
                    <div class="relative">
                        <img src="uploads/<?php echo $photo; ?>" class="w-11 h-11 rounded-2xl object-cover ring-2 ring-blue-50" alt="Avatar">
                        <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-white rounded-full shadow-sm"></span>
                    </div>
                </div>
            </div>
        </header>

        <div class="p-6 lg:p-10 overflow-y-auto space-y-8">
            
            <div class="flex justify-between items-end">
                <div>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight">Bonjour, <?php echo $prenom; ?> 👋</h2>
                    <p class="text-slate-500 mt-1">Gérez vos activités médicales en toute simplicité.</p>
                </div>
                <div class="text-sm font-bold text-slate-400 bg-white px-4 py-2 rounded-xl shadow-sm border border-slate-100 italic">
                    <?php echo date('d F Y'); ?>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-slate-100 flex items-center gap-5 group hover:border-blue-500 transition-all duration-500">
                    <div class="w-14 h-14 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center text-xl group-hover:bg-blue-600 group-hover:text-white transition-colors">
                        <i data-lucide="calendar-days"></i>
                    </div>
                    <div>
                        <p class="text-slate-400 text-[11px] font-black uppercase">Rendez-vous</p>
                        <h3 class="text-2xl font-bold text-slate-800"><?php echo count($rdvs); ?></h3>
                    </div>
                </div>
                </div>

            <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                <div class="p-8 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                    <h4 class="text-lg font-black text-slate-800 tracking-tight flex items-center gap-3">
                        <i data-lucide="activity" class="text-blue-500 w-5 h-5"></i> 
                        <?php echo ($role == 'medecin') ? "Flux des consultations" : "Mes prochains soins"; ?>
                    </h4>
                    <button class="text-sm font-bold text-blue-600 hover:bg-blue-50 px-4 py-2 rounded-xl transition">Filtrer</button>
                </div>
                
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-50">
                            <th class="px-8 py-5">Intervenant</th>
                            <th class="px-8 py-5">Motif / Consultation</th>
                            <th class="px-8 py-5">Statut</th>
                            <th class="px-8 py-5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if(empty($rdvs)): ?>
                            <tr><td colspan="4" class="px-8 py-20 text-center text-slate-400 italic">Aucune donnée planifiée pour le moment.</td></tr>
                        <?php else: foreach($rdvs as $rdv): ?>
                        <tr class="hover:bg-slate-50/50 transition group">
                            <td class="px-8 py-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center font-bold text-slate-500 italic">
                                        <?php echo substr($rdv['nom_patient'] ?? $rdv['nom_medecin'], 0, 2); ?>
                                    </div>
                                    <span class="font-bold text-slate-700"><?php echo htmlspecialchars($rdv['nom_patient'] ?? $rdv['nom_medecin']); ?></span>
                                </div>
                            </td>
                            <td class="px-8 py-5">
                                <p class="text-sm text-slate-600 font-semibold"><?php echo $rdv['motif']; ?></p>
                                <p class="text-[11px] text-blue-500 font-bold"><?php echo date('d M Y', strtotime($rdv['date_rdv'])); ?> à <?php echo $rdv['heure_rdv']; ?></p>
                            </td>
                            <td class="px-8 py-5">
                                <span class="px-3 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest 
                                    <?php echo ($rdv['statut'] == 'accepte') ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600'; ?>">
                                    <?php echo $rdv['statut']; ?>
                                </span>
                            </td>
                            <td class="px-8 py-5 text-right">
                                <button @click="openModal = true; selectedUser = {id: '<?php echo $rdv['id']; ?>', nom: '<?php echo addslashes($rdv['nom_patient'] ?? 'Patient'); ?>'}" 
                                        class="p-2.5 bg-blue-50 text-blue-600 rounded-xl hover:bg-blue-600 hover:text-white transition shadow-sm">
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div x-show="openModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-md" x-cloak x-transition>
        <div @click.away="openModal = false" class="bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden p-8 animate__animated animate__zoomIn">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-black text-slate-800">Compte-rendu médical</h3>
                <button @click="openModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x"></i></button>
            </div>
            
            <form method="POST" action="traitement_rdv.php" class="space-y-4">
                <input type="hidden" name="rdv_id" :value="selectedUser.id">
                <p class="text-sm text-slate-500 font-semibold mb-4">Destinataire : <span class="text-blue-600 font-black" x-text="selectedUser.nom"></span></p>
                
                <textarea name="message" rows="5" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Saisissez les observations..."></textarea>
                
                <div class="flex gap-3 pt-4">
                    <button type="button" @click="openModal = false" class="flex-1 py-3 text-slate-500 font-bold rounded-2xl hover:bg-slate-100 transition">Annuler</button>
                    <button type="submit" class="flex-1 py-3 bg-blue-600 text-white font-black rounded-2xl shadow-lg shadow-blue-100 hover:bg-blue-700 transition transform active:scale-95">
                        Envoyer le rapport
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
        // Simulation Presence (Visual Only)
        console.log("Système SantéConnect actif - Mode : <?php echo $role; ?>");
        // Vérifier ce qui est stocké
        console.log('LocalStorage:', localStorage.getItem('user'));
       console.log('SessionStorage:', sessionStorage.getItem('user'));

        // Vérifier l'URL de l'image actuelle
       const img = document.querySelector('img.profile-image');
        console.log('Image src:', img?.src);
           console.log('Image error:', img?.error);
           // Re-fetch l'URL fraîche après reconnexion
           async function loadUserProfile() {
        const response = await fetch('/api/user/profile', {
           headers: { 'Authorization': `Bearer ${token}` }
        });
        const user = await response.json();
        // Toujours utiliser l'URL fraîche du serveur
         document.getElementById('profile-img').src = user.avatarUrl;
   }
         // Ajouter un timestamp pour forcer le rechargement
         img.src = `${user.avatarUrl}?t=${Date.now()}`;
    </script>
</body>
</html>