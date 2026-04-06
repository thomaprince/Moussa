<?php
session_start();
require_once 'includes/config.php'; // Utilisation du fichier de connexion créé précédemment

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];

// Récupération optimisée des formations
try {
    $stmt = $db->query("SELECT * FROM formations WHERE formation_actif = 'oui' ORDER BY date_evenement ASC");
    $formations = $stmt->fetchAll();
} catch (Exception $e) {
    $formations = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formations & Événements | SantéConnect</title>
    
    <!-- Frameworks & Fonts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com">
    <link rel="stylesheet" href="https://cloudflare.com"/>
    
    <style>
        @import url('https://googleapis.com');
        
        :root {
            --primary: #2563eb;
            --surface: #ffffff;
            --bg: #f8fafc;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg);
            color: #1e293b;
        }

        /* Design des cartes (Glassmorphism subtil) */
        .formation-card {
            background: var(--surface);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(226, 232, 240, 0.7);
        }

        .formation-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }

        .img-zoom-container { overflow: hidden; border-radius: 2rem 2rem 0 0; }
        .formation-card:hover .img-zoom { transform: scale(1.1); }
        .img-zoom { transition: transform 0.8s ease; }

        .price-badge {
            backdrop-filter: blur(12px);
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* Custom Modal Overlay */
        .modal-overlay {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(8px);
        }

        /* Line clamping pour le texte */
        .text-truncate-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
</head>

<body class="flex min-h-screen">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 p-6 md:p-12 lg:ml-72">
        <!-- HEADER DYNAMIQUE -->
        <header class="flex flex-col md:flex-row md:items-center justify-between mb-12 gap-6">
            <div class="animate__animated animate__fadeInLeft">
                <h1 class="text-4xl font-extrabold tracking-tight text-slate-900">Catalogue Formations</h1>
                <p class="text-slate-500 mt-2 flex items-center gap-2">
                    <span class="flex h-3 w-3 bg-blue-500 rounded-full animate-pulse"></span>
                    <?= count($formations) ?> sessions d'apprentissage disponibles
                </p>
            </div>
            
            <?php if($role == 'admin'): ?>
            <button onclick="toggleModal(true)" class="group bg-blue-600 hover:bg-blue-700 text-white px-8 py-4 rounded-2xl font-bold shadow-xl shadow-blue-200 transition-all active:scale-95 flex items-center gap-3">
                <i class="fas fa-plus transition-transform group-hover:rotate-90"></i>
                Nouvelle Formation
            </button>
            <?php endif; ?>
        </header>

        <!-- GRILLE DE CONTENU -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-10">
            <?php if(empty($formations)): ?>
                <div class="col-span-full text-center py-20 bg-white rounded-[3rem] border-2 border-dashed border-slate-200">
                    <i class="fas fa-calendar-times text-5xl text-slate-300 mb-4"></i>
                    <p class="text-slate-500 font-medium">Aucun événement n'est programmé pour le moment.</p>
                </div>
            <?php endif; ?>

            <?php foreach($formations as $f): ?>
            <article class="formation-card rounded-[2.5rem] flex flex-col h-full animate__animated animate__fadeInUp">
                <!-- Image & Badge -->
                <div class="relative img-zoom-container h-60">
                    <img src="uploads/formations/<?= $f['image_couverture'] ?: 'default_event.jpg' ?>" 
                         class="w-full h-full object-cover img-zoom" alt="<?= htmlspecialchars($f['titre']) ?>">
                    
                    <div class="absolute top-5 right-5">
                        <span class="price-badge px-5 py-2 rounded-2xl text-sm font-extrabold text-slate-800 shadow-xl">
                            <?= $f['type_participation'] == 'libre' ? '✨ Gratuit' : '💳 '.$f['montant_participation'].' €' ?>
                        </span>
                    </div>
                </div>
                
                <!-- Détails -->
                <div class="p-8 flex flex-col flex-1">
                    <div class="flex items-center gap-3 text-xs font-bold text-blue-600 uppercase tracking-widest mb-4">
                        <i class="far fa-calendar-alt text-lg"></i>
                        <?= date('d M Y • H:i', strtotime($f['date_evenement'])) ?>
                    </div>

                    <h3 class="text-xl font-bold text-slate-800 mb-3 h-14 text-truncate-2">
                        <?= htmlspecialchars($f['titre']) ?>
                    </h3>
                    
                    <p class="text-slate-500 text-sm leading-relaxed mb-8 flex-1">
                        <?= substr(htmlspecialchars($f['contenu']), 0, 120) ?>...
                    </p>
                    
                    <div class="flex items-center justify-between pt-6 border-t border-slate-50">
                        <div class="flex items-center text-slate-400 text-xs font-bold">
                            <i class="fas fa-map-marker-alt mr-2 text-blue-400"></i>
                            <?= htmlspecialchars($f['lieu']) ?>
                        </div>
                        <a href="inscription_formation.php?id=<?= $f['id'] ?>" 
                           class="bg-slate-900 hover:bg-blue-600 text-white px-6 py-3 rounded-xl text-xs font-black transition-all shadow-lg hover:shadow-blue-200 uppercase">
                            Participer
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- MODAL D'AJOUT (ADMIN) -->
    <div id="modalAdd" class="hidden fixed inset-0 z-50 modal-overlay flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-xl rounded-[3rem] p-10 shadow-2xl animate__animated animate__zoomIn">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-2xl font-extrabold text-slate-800">Créer un événement</h2>
                <button onclick="toggleModal(false)" class="text-slate-400 hover:text-slate-800"><i class="fas fa-times text-xl"></i></button>
            </div>

            <form action="traitement_formation.php" method="POST" enctype="multipart/form-data" class="space-y-5">
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-2">Titre du programme</label>
                    <input type="text" name="titre" required class="w-full p-4 bg-slate-50 border-2 border-transparent rounded-2xl focus:border-blue-500 focus:bg-white outline-none transition-all" placeholder="Ex: Congrès de Cardiologie 2024">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-2">Date & Heure</label>
                        <input type="datetime-local" name="date_evenement" required class="w-full p-4 bg-slate-50 border-none rounded-2xl text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-2">Lieu</label>
                        <input type="text" name="lieu" required class="w-full p-4 bg-slate-50 border-none rounded-2xl text-sm outline-none focus:ring-2 focus:ring-blue-500" placeholder="Paris ou Zoom">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase mb-2 ml-2">Description</label>
                    <textarea name="contenu" rows="4" class="w-full p-4 bg-slate-50 border-none rounded-2xl outline-none focus:ring-2 focus:ring-blue-500" placeholder="Détails de la formation..."></textarea>
                </div>

                <div class="pt-4 flex gap-4">
                    <button type="button" onclick="toggleModal(false)" class="flex-1 py-4 font-bold text-slate-400 hover:text-slate-600 transition-colors">Annuler</button>
                    <button type="submit" class="flex-1 bg-blue-600 text-white py-4 rounded-2xl font-extrabold shadow-xl shadow-blue-100 hover:bg-blue-700 transition-all">Publier l'événement</button>
                </div>
            </form>
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script>
        function toggleModal(show) {
            const modal = document.getElementById('modalAdd');
            if(show) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            } else {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        // Fermer la modal si on clique à l'extérieur
        window.onclick = function(event) {
            const modal = document.getElementById('modalAdd');
            if (event.target == modal) toggleModal(false);
        }
    </script>
</body>
</html>
