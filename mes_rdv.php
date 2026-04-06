<?php
session_start();
// Inclusion de votre connexion (vérifiez le chemin de votre fichier config ou db)
require_once 'includes/config.php'; 

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Traitement de l'annulation (sécurisé avec PDO)
if(isset($_GET['annuler'])) {
    $id_rdv = (int)$_GET['annuler'];
    $stmt = $db->prepare("UPDATE rendez_vous SET statut = 'annule' WHERE id = ? AND (id_patient = ? OR id_medecin = ?)");
    $stmt->execute([$id_rdv, $user_id, $user_id]);
    header("Location: mes_rdv.php?status=cancelled");
    exit();
}

// Récupération des rendez-vous avec jointures
try {
    if($role === 'medecin') {
        $sql = "SELECT r.*, u.nom, u.prenom, u.photo, u.email FROM rendez_vous r 
                JOIN users u ON r.id_patient = u.id WHERE r.id_medecin = ? ORDER BY r.date_rdv ASC";
    } else {
        $sql = "SELECT r.*, u.nom, u.prenom, u.photo, u.specialite FROM rendez_vous r 
                JOIN users u ON r.id_medecin = u.id WHERE r.id_patient = ? ORDER BY r.date_rdv ASC";
    }
    $stmt = $db->prepare($sql);
    $stmt->execute([$user_id]);
    $rdvs = $stmt->fetchAll();
} catch (Exception $e) { $rdvs = []; }
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Rendez-vous | SantéConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com">
    <link rel="stylesheet" href="https://cloudflare.com"/>
    <style>
        @import url('https://googleapis.com');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        
        .glass-header { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); }
        
        .rdv-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
        .rdv-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.08);
            border-color: #2563eb;
        }

        .filter-btn.active {
            background-color: #2563eb;
            color: white;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.3);
        }
    </style>
</head>
<body class="flex">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 min-h-screen p-6 md:p-12 lg:ml-72">
        
        <!-- Header -->
        <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-10 gap-4 animate__animated animate__fadeIn">
            <div>
                <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight">Mon Planning</h1>
                <p class="text-slate-500 font-medium">Gérez vos consultations et disponibilités.</p>
            </div>
            
            <?php if($role === 'patient'): ?>
            <a href="annuaire.php" class="group bg-blue-600 hover:bg-blue-700 text-white px-8 py-4 rounded-2xl font-bold shadow-xl shadow-blue-200 transition-all flex items-center gap-2">
                <i class="fas fa-plus group-hover:rotate-90 transition-transform"></i>
                Prendre RDV
            </a>
            <?php endif; ?>
        </header>

        <!-- Filtres Interactifs (JS) -->
        <div class="flex gap-3 mb-8 overflow-x-auto pb-2 animate__animated animate__fadeIn">
            <button onclick="filterRDV('all')" class="filter-btn active px-6 py-2 rounded-xl text-sm font-bold bg-white text-slate-600 border border-slate-200 transition-all">Tous</button>
            <button onclick="filterRDV('confirme')" class="filter-btn px-6 py-2 rounded-xl text-sm font-bold bg-white text-slate-600 border border-slate-200 transition-all">Confirmés</button>
            <button onclick="filterRDV('en_attente')" class="filter-btn px-6 py-2 rounded-xl text-sm font-bold bg-white text-slate-600 border border-slate-200 transition-all">En attente</button>
            <button onclick="filterRDV('annule')" class="filter-btn px-6 py-2 rounded-xl text-sm font-bold bg-white text-slate-600 border border-slate-200 transition-all">Annulés</button>
        </div>

        <!-- Liste des RDV -->
        <div id="rdvGrid" class="grid grid-cols-1 xl:grid-cols-2 gap-8">
            <?php if(empty($rdvs)): ?>
                <div class="col-span-full py-20 text-center bg-white rounded-[3rem] border-2 border-dashed border-slate-200">
                    <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-calendar-alt text-3xl text-slate-300"></i>
                    </div>
                    <p class="text-slate-500 font-bold text-lg">Aucun rendez-vous trouvé.</p>
                </div>
            <?php endif; ?>

            <?php foreach($rdvs as $r): ?>
                <div class="rdv-card bg-white p-8 rounded-[2.5rem] relative animate__animated animate__fadeInUp" data-status="<?= $r['statut'] ?>">
                    
                    <div class="flex items-start gap-6">
                        <!-- Avatar -->
                        <div class="relative">
                            <img src="uploads/<?= $r['photo'] ?: 'default_profile.png' ?>" class="w-20 h-20 rounded-3xl object-cover ring-4 ring-blue-50 shadow-sm" alt="Profil">
                            <span class="absolute -bottom-2 -right-2 w-8 h-8 bg-white rounded-xl shadow-md flex items-center justify-center">
                                <i class="fas <?= $role === 'medecin' ? 'fa-user-injured text-blue-500' : 'fa-user-md text-emerald-500' ?> text-xs"></i>
                            </span>
                        </div>

                        <div class="flex-1">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="text-xl font-extrabold text-slate-800">
                                        <?= ($role === 'medecin' ? 'M/Mme ' : 'Dr. ') . htmlspecialchars($r['prenom'].' '.$r['nom']) ?>
                                    </h3>
                                    <p class="text-blue-600 text-xs font-black uppercase tracking-widest mt-1">
                                        <?= $role === 'patient' ? htmlspecialchars($r['specialite']) : htmlspecialchars($r['email']) ?>
                                    </p>
                                </div>
                                
                                <!-- Status Badge -->
                                <?php 
                                    $config = [
                                        'en_attente' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'label' => 'En attente'],
                                        'confirme' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'label' => 'Confirmé'],
                                        'annule' => ['bg' => 'bg-red-50', 'text' => 'text-red-600', 'label' => 'Annulé']
                                    ];
                                    $st = $config[$r['statut']];
                                ?>
                                <span class="px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-tighter <?= $st['bg'] ?> <?= $st['text'] ?>">
                                    <?= $st['label'] ?>
                                </span>
                            </div>

                            <!-- Infos Date/Heure -->
                            <div class="flex gap-4 mt-6">
                                <div class="flex items-center gap-2 px-4 py-2 bg-slate-50 rounded-2xl border border-slate-100">
                                    <i class="far fa-calendar text-blue-500"></i>
                                    <span class="text-sm font-bold text-slate-700"><?= date('d M Y', strtotime($r['date_rdv'])) ?></span>
                                </div>
                                <div class="flex items-center gap-2 px-4 py-2 bg-slate-50 rounded-2xl border border-slate-100">
                                    <i class="far fa-clock text-blue-500"></i>
                                    <span class="text-sm font-bold text-slate-700"><?= date('H:i', strtotime($r['date_rdv'])) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Motif -->
                    <div class="mt-8 p-5 bg-blue-50/50 rounded-[1.5rem] border border-blue-100/50">
                        <span class="text-[10px] font-black text-blue-400 uppercase tracking-widest block mb-1">Motif de la visite</span>
                        <p class="text-slate-700 text-sm italic font-medium leading-relaxed">
                            "<?= htmlspecialchars($r['motif']) ?>"
                        </p>
                    </div>

                    <!-- Actions -->
                    <div class="mt-8 flex gap-4">
                        <?php if($r['statut'] !== 'annule'): ?>
                        <button onclick="confirmAnnulation(<?= $r['id'] ?>)" class="flex-1 py-4 rounded-2xl bg-white border-2 border-slate-100 text-slate-400 font-bold text-xs hover:border-red-200 hover:text-red-500 transition-all uppercase tracking-widest">
                            Annuler
                        </button>
                        <?php endif; ?>
                        
                        <a href="messagerie.php?contact=<?= ($role === 'medecin' ? $r['id_patient'] : $r['id_medecin']) ?>" class="flex-1 py-4 rounded-2xl bg-slate-900 text-white font-bold text-xs hover:bg-blue-600 transition-all text-center uppercase tracking-widest shadow-lg shadow-slate-200">
                            Message
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- JS pour les filtres et confirmations -->
    <script>
        // Filtrage des cartes par statut
        function filterRDV(status) {
            const cards = document.querySelectorAll('.rdv-card');
            const btns = document.querySelectorAll('.filter-btn');

            // Update Boutons
            btns.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            // Filtrage cards
            cards.forEach(card => {
                if(status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                    card.classList.add('animate__fadeIn');
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Confirmation stylisée
        function confirmAnnulation(id) {
            if(confirm("Êtes-vous sûr de vouloir annuler ce rendez-vous ? Cette action est irréversible.")) {
                window.location.href = "mes_rdv.php?annuler=" + id;
            }
        }
    </script>
</body>
</html>
