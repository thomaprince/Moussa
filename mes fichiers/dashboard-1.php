<?php
// 1. Définition des variables (AVANT la connexion)
$host = 'localhost'; 
$db   = 'forum_medical'; // <--- ÉCRIVEZ LE NOM DE VOTRE BASE ICI (ex: forum_db)
$user = 'root'; 
$pass = ''; 

try {
    // 2. Connexion en utilisant la variable $db définie juste au-dessus
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// 3. Initialisation pour éviter les erreurs d'affichage plus bas
$rdvs = [];

// 4. Exécution de la requête (Ligne 28)
try {
    $query = "SELECT r.*, u.nom as nom_patient FROM rendez_vous r 
              LEFT JOIN users u ON r.user_id = u.id 
              ORDER BY r.date_rdv DESC";
    $stmt = $pdo->query($query);
    $rdvs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Si cette ligne affiche une erreur, vérifiez que la table 'rendez_vous' existe
    echo "Erreur SQL : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SantéConnect | Hub Professionnel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="https://cloudflare.com"/>
    
    <style>
        :root { --primary: #2563eb; --glass: rgba(255, 255, 255, 0.9); }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; color: #1e293b; }
        
        .glass-card { background: var(--glass); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.7); }
        
        .action-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .action-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary);
            box-shadow: 0 20px 25px -5px rgba(37, 99, 235, 0.1);
        }
        .action-card::after {
            content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px;
            background: linear-gradient(90deg, transparent, var(--primary), transparent);
            transform: translateX(-100%); transition: 0.6s;
        }
        .action-card:hover::after { transform: translateX(100%); }

        .btn-action { transition: all 0.3s ease; }
        .btn-action:active { scale: 0.95; }
    </style>
</head>
<body class="flex">

    <?php include 'sidebar.php'; ?>
     <div class="min-h-screen flex" x-data="{ openModal: false, selectedRdv: {} }">
    <!-- Sidebar -->
    <aside class="w-72 bg-slate-900 text-white flex-col hidden lg:flex">
        <div class="p-8">
            <h1 class="text-2xl font-bold flex items-center gap-2 text-blue-400">
                <i data-lucide="activity"></i> MedControl
            </h1>
        </div>
        <nav class="flex-1 px-4 space-y-2">
            <a href="#" class="flex items-center gap-3 p-3 rounded-lg bg-blue-600 text-white"><i data-lucide="calendar"></i> Planning</a>
            <a href="#" class="flex items-center gap-3 p-3 rounded-lg hover:bg-slate-800 transition"><i data-lucide="users"></i> Mes Patients</a>
            <a href="#" class="flex items-center gap-3 p-3 rounded-lg hover:bg-slate-800 transition"><i data-lucide="mail"></i> Messages</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto">
        <!-- Top Bar -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 sticky top-0 z-10 glass-effect">
            <h2 class="text-xl font-semibold text-slate-800">Gestion du Planning</h2>
            <div class="flex items-center gap-4">
                <span class="text-sm text-slate-500"><?= date('d F Y') ?></span>
                <div class="h-10 w-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center font-bold">DR</div>
            </div>
        </header>

        <div class="p-8">
            <!-- Statistiques Rapides -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                    <p class="text-slate-500 text-sm">RDV Aujourd'hui</p>
                    <p class="text-3xl font-bold text-slate-800"><?= count($rdvs) ?></p>
                </div>
                <!-- ... autres stats ... -->
            </div>

            <!-- Table Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase">Patient & Contact</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase">Consultation</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase">Statut</th>
                            <th class="px-6 py-4 text-xs font-bold text-slate-400 uppercase text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach($rdvs as $rdv): ?>
                        <tr class="hover:bg-slate-50/80 transition group">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900"><?= $rdv['nom_patient'] ?></div>
                                <div class="text-sm text-slate-500 flex items-center gap-1">
                                    <i data-lucide="phone" class="w-3 h-3"></i> <?= $rdv['telephone_patient'] ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm font-medium text-slate-700"><?= $rdv['motif'] ?></div>
                                <div class="text-xs text-blue-600 font-bold"><?= $rdv['date_rdv'] ?> à <?= $rdv['heure_rdv'] ?></div>
                            </td>
                            <td class="px-6 py-4">
                                <form method="POST">
                                    <input type="hidden" name="id" value="<?= $rdv['id'] ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <select name="statut" onchange="this.form.submit()" 
                                        class="text-xs font-bold px-4 py-1.5 rounded-full border-0 focus:ring-2 focus:ring-blue-500 cursor-pointer
                                        <?= $rdv['statut'] == 'accepte' ? 'bg-emerald-100 text-emerald-700' : 
                                           ($rdv['statut'] == 'en_attente' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') ?>">
                                        <option value="en_attente" <?= $rdv['statut'] == 'en_attente' ? 'selected' : '' ?>>EN ATTENTE</option>
                                        <option value="accepte" <?= $rdv['statut'] == 'accepte' ? 'selected' : '' ?>>ACCEPTÉ</option>
                                        <option value="annule" <?= $rdv['statut'] == 'annule' ? 'selected' : '' ?>>ANNULÉ</option>
                                        <option value="refuse" <?= $rdv['statut'] == 'refuse' ? 'selected' : '' ?>>REFUSÉ</option>
                                    </select>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-3 opacity-0 group-hover:opacity-100 transition">
                                    <button @click="openModal = true; selectedRdv = {id: '<?= $rdv['id'] ?>', nom: '<?= addslashes($rdv['nom_patient']) ?>', email: '<?= $rdv['email_patient'] ?>'}" 
                                            class="p-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-600 hover:text-white transition shadow-sm">
                                        <i data-lucide="send" class="w-4 h-4"></i>
                                    </button>
                                    <a href="?delete=<?= $rdv['id'] ?>" class="p-2 bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-600 hover:text-white transition">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Moderne d'Envoi de Résultat -->
    <div x-show="openModal" 
         class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-cloak>
        
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden" @click.away="openModal = false">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-lg font-bold text-slate-800">Envoi du Compte-rendu</h3>
                <button @click="openModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x"></i></button>
            </div>
            
            <form method="POST" class="p-6">
                <input type="hidden" name="action" value="send_result">
                <input type="hidden" name="id" :value="selectedRdv.id">
                <input type="hidden" name="email" :value="selectedRdv.email">

                <div class="mb-4">
                    <label class="block text-sm font-semibold text-slate-700 mb-2 italic underline" x-text="'Destinataire : ' + selectedRdv.nom"></label>
                    <textarea name="resultat" rows="6" required
                        class="w-full border border-slate-200 rounded-xl p-4 text-sm focus:ring-4 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition"
                        placeholder="Saisissez vos observations médicales ici..."></textarea>
                </div>

                <div class="flex gap-3 mt-6">
                    <button type="button" @click="openModal = false" class="flex-1 px-4 py-2 text-slate-600 font-medium hover:bg-slate-100 rounded-xl transition">Annuler</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 shadow-lg shadow-blue-200 transition flex items-center justify-center gap-2">
                         <i data-lucide="mail" class="w-4 h-4"></i> Envoyer au patient
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <script>
        function confirmSuppr(id) {
            if(confirm("⚠ Attention : Cette action est irréversible. Confirmer la suppression ?")) {
                window.location.href = 'supprimer_post.php?id=' + id;
            }
        }
    </script>
</body>
</html>
