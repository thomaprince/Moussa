<?php
session_start();
require 'db.php'; // Assurez-vous que ce fichier contient votre connexion PDO $db

// 1. Protection : Uniquement pour l'Admin
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = "";

// 2. TRAITEMENTS DES ACTIONS (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Modification du rôle ou adhésion
    if (isset($_POST['update_user'])) {
        $id = $_POST['user_id'];
        $new_role = $_POST['role'];
        $new_status = $_POST['is_active']; // 1 pour actif, 0 pour suspendu

        $sql = "UPDATE users SET role = ?, is_active = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        if ($stmt->execute([$new_role, $new_status, $id])) {
            $message = "Utilisateur mis à jour avec succès !";
        }
    }

    // Suppression d'un membre
    if (isset($_POST['delete_user'])) {
        $id = $_POST['user_id'];
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Membre supprimé définitivement.";
    }
}

// 3. RÉCUPÉRATION DES UTILISATEURS
$query = $db->query("SELECT id, nom, prenom, email, role, is_active, photo FROM users ORDER BY id DESC");
$users = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration - Gestion des Membres</title>
    <script src="https://tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com">
</head>
<body class="bg-slate-50 p-6">

    <div class="max-w-7xl mx-auto">
        <header class="flex justify-between items-center mb-10">
            <div>
                <h1 class="text-3xl font-bold text-slate-800">Gestion des Utilisateurs</h1>
                <p class="text-slate-500">Contrôlez les accès, les rôles et les adhésions des membres.</p>
            </div>
            <a href="dashboard.php" class="bg-white px-6 py-2 rounded-xl shadow-sm border border-slate-200 font-bold hover:bg-slate-100 transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Retour Dashboard
            </a>
        </header>

        <?php if($message): ?>
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-700 px-4 py-3 rounded-xl mb-6">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- TABLEAU DES UTILISATEURS -->
        <div class="bg-white rounded-[32px] shadow-sm border border-slate-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="p-6 font-bold text-slate-600">Utilisateur</th>
                        <th class="p-6 font-bold text-slate-600">Rôle actuel</th>
                        <th class="p-6 font-bold text-slate-600">Adhésion</th>
                        <th class="p-6 font-bold text-slate-600 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach($users as $user): ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="p-6 flex items-center gap-4">
                            <img src="uploads/<?= $user['photo'] ?: 'default_profile.png' ?>" class="w-12 h-12 rounded-full object-cover ring-2 ring-slate-100">
                            <div>
                                <p class="font-bold text-slate-800"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></p>
                                <p class="text-xs text-slate-500"><?= htmlspecialchars($user['email']) ?></p>
                            </div>
                        </td>
                        <td class="p-6">
                            <form action="" method="POST" class="flex items-center gap-2">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <select name="role" class="bg-slate-100 border-none rounded-lg text-sm p-2 focus:ring-2 focus:ring-blue-500">
                                    <option value="patient" <?= $user['role'] == 'patient' ? 'selected' : '' ?>>Patient</option>
                                    <option value="medecin" <?= $user['role'] == 'medecin' ? 'selected' : '' ?>>Médecin</option>
                                    <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                </select>
                        </td>
                        <td class="p-6">
                                <select name="is_active" class="bg-slate-100 border-none rounded-lg text-sm p-2 focus:ring-2 focus:ring-blue-500">
                                    <option value="1" <?= $user['is_active'] == 1 ? 'selected' : '' ?>>✅ Actif</option>
                                    <option value="0" <?= $user['is_active'] == 0 ? 'selected' : '' ?>>🚫 Suspendu</option>
                                </select>
                                <button type="submit" name="update_user" class="ml-2 bg-blue-600 text-white p-2 rounded-lg hover:bg-blue-700">
                                    <i class="fas fa-check"></i>
                                </button>
                            </form>
                        </td>
                        <td class="p-6 text-center">
                            <form action="" method="POST" onsubmit="return confirm('Supprimer définitivement ce membre ?');">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button type="submit" name="delete_user" class="text-red-400 hover:text-red-600 p-2 transition-colors">
                                    <i class="fas fa-trash-alt"></i> Supprimer
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
