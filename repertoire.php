<?php
session_start();
require_once 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Paramètres de filtrage
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$specialite = isset($_GET['specialite']) ? $_GET['specialite'] : '';
$role = isset($_GET['role']) ? $_GET['role'] : '';

// Construction de la requête
$params = [$user_id]; // Exclure l'utilisateur courant
$where = ["u.id != ?"];

if (!empty($search)) {
    $where[] = "(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
    $searchTerm = "%$search%";
    array_push($params, $searchTerm, $searchTerm, $searchTerm);
}

if (!empty($specialite)) {
    $where[] = "u.specialite = ?";
    $params[] = $specialite;
}

if (!empty($role)) {
    $where[] = "u.role = ?";
    $params[] = $role;
}

$whereClause = implode(" AND ", $where);

// Récupérer la liste des spécialités pour le filtre
$stmt = $pdo->query("SELECT DISTINCT specialite FROM users WHERE specialite IS NOT NULL AND specialite != '' ORDER BY specialite");
$specialites = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Récupérer les utilisateurs
$query = "
    SELECT u.id, u.nom, u.prenom, u.email, u.specialite, u.role, u.photo, u.biographie,
           u.is_medecin, u.telephone, u.adresse,
           (SELECT COUNT(*) FROM messages 
            WHERE ((expediteur_id = u.id AND destinataire_id = ?) 
                   OR (expediteur_id = ? AND destinataire_id = u.id))
            AND type_message = 'prive') as message_count,
           (SELECT MAX(date_envoi) FROM messages 
            WHERE ((expediteur_id = u.id AND destinataire_id = ?) 
                   OR (expediteur_id = ? AND destinataire_id = u.id))
            AND type_message = 'prive') as last_contact
    FROM users u
    WHERE $whereClause
    ORDER BY u.nom ASC
";

$stmt = $pdo->prepare($query);
$stmt->execute(array_merge([$user_id, $user_id, $user_id, $user_id], $params));
$users = $stmt->fetchAll();

// Compter les résultats
$totalResults = count($users);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Répertoire - MediConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .user-card { transition: all 0.3s ease; }
        .user-card:hover { transform: translateY(-4px); }
        .fade-in { animation: fadeIn 0.5s ease-in; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex h-screen overflow-hidden">
        
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Contenu principal -->
        <main class="flex-1 flex flex-col lg:ml-72 h-screen overflow-hidden">
            
            <!-- En-tête -->
            <header class="bg-white border-b px-8 py-6">
                <div class="max-w-6xl mx-auto">
                    <h1 class="text-2xl font-bold text-slate-800 mb-2">
                        <i class="fas fa-address-book text-blue-600 mr-3"></i>Répertoire des contacts
                    </h1>
                    <p class="text-slate-500">Trouvez des professionnels de santé et commencez une conversation</p>
                </div>
            </header>

            <!-- Barre de recherche et filtres -->
            <div class="bg-white border-b px-8 py-4 shadow-sm">
                <div class="max-w-6xl mx-auto space-y-4">
                    
                    <!-- Recherche -->
                    <form method="GET" class="flex gap-3">
                        <div class="flex-1 relative">
                            <i class="fas fa-search absolute left-4 top-3.5 text-slate-400"></i>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Rechercher par nom, email..." 
                                   class="w-full pl-12 pr-4 py-3 bg-slate-100 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                        </div>
                        <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition font-medium">
                            Rechercher
                        </button>
                        <?php if (!empty($search) || !empty($specialite) || !empty($role)): ?>
                            <a href="repertoire.php" class="px-6 py-3 bg-slate-200 text-slate-700 rounded-xl hover:bg-slate-300 transition font-medium">
                                <i class="fas fa-times mr-2"></i>Réinitialiser
                            </a>
                        <?php endif; ?>
                    </form>

                    <!-- Filtres -->
                    <div class="flex flex-wrap gap-3">
                        <select name="specialite" onchange="this.form.submit()" form="filterForm" 
                                class="px-4 py-2 bg-slate-100 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Toutes les spécialités</option>
                            <?php foreach ($specialites as $spec): ?>
                                <option value="<?= htmlspecialchars($spec) ?>" <?= $specialite == $spec ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($spec) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="role" onchange="this.form.submit()" form="filterForm" 
                                class="px-4 py-2 bg-slate-100 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Tous les rôles</option>
                            <option value="medecin" <?= $role == 'medecin' ? 'selected' : '' ?>>Médecin</option>
                            <option value="membre" <?= $role == 'membre' ? 'selected' : '' ?>>Membre</option>
                            <option value="admin" <?= $role == 'admin' ? 'selected' : '' ?>>Administrateur</option>
                        </select>

                        <form id="filterForm" method="GET" class="hidden">
                            <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                        </form>
                    </div>

                    <!-- Résultats -->
                    <div class="flex items-center justify-between text-sm text-slate-500">
                        <span><?= $totalResults ?> contact<?= $totalResults > 1 ? 's' : '' ?> trouvé<?= $totalResults > 1 ? 's' : '' ?></span>
                        <div class="flex gap-2">
                            <button onclick="setView('grid')" class="p-2 rounded-lg hover:bg-slate-200 transition" title="Vue grille">
                                <i class="fas fa-th-large"></i>
                            </button>
                            <button onclick="setView('list')" class="p-2 rounded-lg hover:bg-slate-200 transition" title="Vue liste">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liste des utilisateurs -->
            <div class="flex-1 overflow-y-auto p-8">
                <div class="max-w-6xl mx-auto">
                    
                    <?php if (empty($users)): ?>
                        <!-- État vide -->
                        <div class="text-center py-16">
                            <div class="w-24 h-24 bg-slate-200 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-search text-4xl text-slate-400"></i>
                            </div>
                            <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucun contact trouvé</h3>
                            <p class="text-slate-500 mb-6">Essayez de modifier vos critères de recherche</p>
                            <a href="repertoire.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition">
                                <i class="fas fa-undo mr-2"></i>Voir tous les contacts
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- Grille de cartes -->
                        <div id="usersGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($users as $user): 
                                $hasConversation = $user['message_count'] > 0;
                                $lastContact = $user['last_contact'] ? strtotime($user['last_contact']) : null;
                            ?>
                                <div class="user-card bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden fade-in">
                                    <!-- Bannière -->
                                    <div class="h-24 bg-gradient-to-r from-blue-500 to-blue-600 relative">
                                        <?php if ($user['is_medecin']): ?>
                                            <span class="absolute top-4 right-4 bg-white/20 backdrop-blur text-white text-xs px-3 py-1 rounded-full">
                                                <i class="fas fa-user-md mr-1"></i>Médecin
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Photo et infos -->
                                    <div class="px-6 pb-6">
                                        <div class="relative -mt-12 mb-4">
                                            <img src="uploads/profiles/<?= htmlspecialchars($user['photo'] ?? 'default_profile.png') ?>" 
                                                 class="w-24 h-24 rounded-full object-cover border-4 border-white shadow-lg bg-white">
                                            <span class="absolute bottom-1 right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full" title="En ligne"></span>
                                        </div>
                                        
                                        <h3 class="font-bold text-lg text-slate-800 mb-1">
                                            Dr. <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>
                                        </h3>
                                        
                                        <?php if (!empty($user['specialite'])): ?>
                                            <p class="text-blue-600 text-sm font-medium mb-3">
                                                <i class="fas fa-stethoscope mr-1"></i><?= htmlspecialchars($user['specialite']) ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="text-slate-500 text-sm mb-3">
                                                <i class="fas fa-user mr-1"></i><?= ucfirst($user['role']) ?>
                                            </p>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($user['biographie'])): ?>
                                            <p class="text-slate-600 text-sm mb-4 line-clamp-2">
                                                <?= htmlspecialchars(substr($user['biographie'], 0, 100)) ?>...
                                            </p>
                                        <?php endif; ?>
                                        
                                        <!-- Métadonnées -->
                                        <div class="flex items-center gap-4 text-xs text-slate-500 mb-4">
                                            <?php if (!empty($user['adresse'])): ?>
                                                <span class="flex items-center gap-1">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?= htmlspecialchars(substr($user['adresse'], 0, 20)) ?>...
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($hasConversation): ?>
                                                <span class="flex items-center gap-1 text-blue-600">
                                                    <i class="fas fa-clock"></i>
                                                    <?= $lastContact ? date('d/m/Y', $lastContact) : '' ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Actions -->
                                        <div class="flex gap-2">
                                            <?php if ($hasConversation): ?>
                                                <a href="messagerie.php?contact_id=<?= $user['id'] ?>" 
                                                   class="flex-1 bg-blue-600 text-white text-center py-2.5 rounded-xl hover:bg-blue-700 transition font-medium text-sm">
                                                    <i class="fas fa-comment-dots mr-2"></i>Continuer
                                                </a>
                                            <?php else: ?>
                                                <a href="messagerie.php?contact_id=<?= $user['id'] ?>" 
                                                   class="flex-1 bg-slate-100 text-slate-700 text-center py-2.5 rounded-xl hover:bg-blue-50 hover:text-blue-600 transition font-medium text-sm">
                                                    <i class="fas fa-plus mr-2"></i>Message
                                                </a>
                                            <?php endif; ?>
                                            
                                            <button onclick="showUserDetails(<?= htmlspecialchars(json_encode($user)) ?>)" 
                                                    class="px-4 py-2.5 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition" title="Voir le profil">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal détails utilisateur -->
    <div id="userModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-lg w-full mx-4 shadow-2xl transform transition-all scale-95 opacity-0" id="modalContent">
            <div class="relative">
                <!-- Bannière -->
                <div class="h-32 bg-gradient-to-r from-blue-500 to-blue-600 rounded-t-2xl"></div>
                <button onclick="closeModal()" class="absolute top-4 right-4 text-white hover:text-slate-200 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
                
                <!-- Contenu -->
                <div class="px-8 pb-8">
                    <div class="relative -mt-16 mb-4 flex justify-between items-end">
                        <img id="modalPhoto" src="" class="w-32 h-32 rounded-full object-cover border-4 border-white shadow-lg bg-white">
                        <a id="modalMessageBtn" href="" class="bg-blue-600 text-white px-6 py-3 rounded-xl hover:bg-blue-700 transition shadow-lg">
                            <i class="fas fa-envelope mr-2"></i>Envoyer un message
                        </a>
                    </div>
                    
                    <h2 id="modalName" class="text-2xl font-bold text-slate-800 mb-1"></h2>
                    <p id="modalSpecialite" class="text-blue-600 font-medium mb-4"></p>
                    
                    <div class="space-y-4 text-sm">
                        <div class="flex items-start gap-3">
                            <i class="fas fa-envelope text-slate-400 mt-1 w-5"></i>
                            <div>
                                <p class="text-slate-500">Email</p>
                                <p id="modalEmail" class="text-slate-800 font-medium"></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3">
                            <i class="fas fa-phone text-slate-400 mt-1 w-5"></i>
                            <div>
                                <p class="text-slate-500">Téléphone</p>
                                <p id="modalPhone" class="text-slate-800 font-medium"></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3">
                            <i class="fas fa-map-marker-alt text-slate-400 mt-1 w-5"></i>
                            <div>
                                <p class="text-slate-500">Adresse</p>
                                <p id="modalAdresse" class="text-slate-800"></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3">
                            <i class="fas fa-info-circle text-slate-400 mt-1 w-5"></i>
                            <div>
                                <p class="text-slate-500">Biographie</p>
                                <p id="modalBio" class="text-slate-800 leading-relaxed"></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Afficher les détails d'un utilisateur dans le modal
        function showUserDetails(user) {
            document.getElementById('modalPhoto').src = 'uploads/profiles/' + (user.photo || 'default_profile.png');
            document.getElementById('modalName').textContent = 'Dr. ' + user.prenom + ' ' + user.nom;
            document.getElementById('modalSpecialite').textContent = user.specialite || user.role;
            document.getElementById('modalEmail').textContent = user.email;
            document.getElementById('modalPhone').textContent = user.telephone || 'Non renseigné';
            document.getElementById('modalAdresse').textContent = user.adresse || 'Non renseignée';
            document.getElementById('modalBio').textContent = user.biographie || 'Aucune biographie disponible';
            document.getElementById('modalMessageBtn').href = 'messagerie.php?contact_id=' + user.id;
            
            const modal = document.getElementById('userModal');
            const content = document.getElementById('modalContent');
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            
            setTimeout(() => {
                content.classList.remove('scale-95', 'opacity-0');
                content.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        // Fermer le modal
        function closeModal() {
            const modal = document.getElementById('userModal');
            const content = document.getElementById('modalContent');
            
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 200);
        }

        // Fermer le modal en cliquant à l'extérieur
        document.getElementById('userModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        // Changer la vue (grille/liste)
        function setView(view) {
            const grid = document.getElementById('usersGrid');
            if (view === 'list') {
                grid.classList.remove('grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-3');
                grid.classList.add('flex', 'flex-col', 'max-w-3xl');
                document.querySelectorAll('.user-card').forEach(card => {
                    card.classList.add('flex', 'items-center');
                });
            } else {
                grid.classList.remove('flex', 'flex-col', 'max-w-3xl');
                grid.classList.add('grid', 'grid-cols-1', 'md:grid-cols-2', 'lg:grid-cols-3');
                document.querySelectorAll('.user-card').forEach(card => {
                    card.classList.remove('flex', 'items-center');
                });
            }
        }

        // Animation au scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.user-card').forEach(card => {
            observer.observe(card);
        });
    </script>
</body>
</html>