<?php
session_start();
require_once 'includes/config.php';
// --- CONFIGURATION BDD ---
$host = 'localhost'; $db = 'forum_medical'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) { die('Erreur : ' . $e->getMessage()); }

// --- LOGIQUE ACTIONS (Simplifiée) ---
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    if(isset($_POST['change_role'])){
        $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$_POST['role'], $_POST['user_id']]);
    }
    if(isset($_POST['renew_sub'])){
        $pdo->prepare("UPDATE users SET date_expiration=DATE_ADD(NOW(), INTERVAL 1 YEAR) WHERE id=?")->execute([$_POST['user_id']]);
    }
    header("Location: users.php"); exit;
}
if(isset($_GET['delete'])){
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$_GET['delete']]);
    header("Location: users.php"); exit;
}

$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestion Utilisateurs</title>
    <!-- Bootstrap 5 & Google Fonts -->
    <link href="https://jsdelivr.net" rel="stylesheet">
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="https://cloudflare.com">

    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --danger: #f72585;
            --bg-body: #f8f9fa;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            color: #2b2d42;
        }

        /* Dashboard Header */
        .glass-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 2rem;
            border-radius: 0 0 25px 25px;
            margin-bottom: -50px;
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.3);
        }

        /* Table Card Container */
        .main-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            overflow: hidden;
            background: white;
        }

        /* User Avatar */
        .avatar-container {
            position: relative;
            display: inline-block;
        }
        .user-img {
            width: 45px; height: 45px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid #fff;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        /* Table Styling */
        .table thead th {
            background-color: #fcfcfd;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 1px;
            color: #8d99ae;
            border-bottom: 1px solid #edf2f4;
            padding: 1.2rem;
        }
        .table tbody td {
            padding: 1.2rem;
            vertical-align: middle;
            border-bottom: 1px solid #edf2f4;
        }

        /* Dynamic Badges */
        .role-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-patient { background: #e3f2fd; color: #1976d2; }
        .badge-medecin { background: #f3e5f5; color: #7b1fa2; }
        .badge-admin { background: #fff3e0; color: #e65100; }

        /* Actions Buttons */
        .btn-action {
            width: 35px; height: 35px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-renew { background: #4cc9f01a; color: #4cc9f0; }
        .btn-delete { background: #f725851a; color: #f72585; }
        .btn-action:hover { transform: translateY(-2px); filter: brightness(0.9); }

        /* Custom Select */
        .role-select {
            border: 1px solid #edf2f4;
            border-radius: 8px;
            font-size: 0.85rem;
            padding: 5px;
        }
    </style>
</head>
<body>

<div class="glass-header text-center">
    <h2 class="fw-bold"><i class="fas fa-users-cog me-2"></i> Administration des Utilisateurs</h2>
    <p class="opacity-75">Gérez les rôles, les adhésions et les accès membres</p>
</div>

<div class="container-fluid px-4 mt-5">
    <div class="card main-card mb-5">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Profil</th>
                            <th>Utilisateur</th>
                            <th>Contact & Localisation</th>
                            <th>Statut Adhésion</th>
                            <th>Rôle & Rang</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $u): ?>
                        <tr>
                            <td>
                                <div class="avatar-container">
                                    <img src="uploads/<?php echo $u['photo'] ?: 'default.png'; ?>" class="user-img">
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($u['nom'] . ' ' . $u['prenom']); ?></div>
                                <div class="text-muted small"><i class="far fa-envelope me-1"></i><?php echo $u['email']; ?></div>
                            </td>
                            <td>
                                <div class="small mb-1"><i class="fas fa-phone-alt me-2 text-muted"></i><?php echo $u['telephone']; ?></div>
                                <div class="small text-truncate" style="max-width: 150px;"><i class="fas fa-map-marker-alt me-2 text-muted"></i><?php echo $u['adresse']; ?></div>
                            </td>
                            <td>
                                <?php 
                                // On vérifie si la date existe, sinon on utilise la date actuelle par défaut
                                $date_brute = $u['date_expiration'] ?? date('Y-m-d'); 
        
                                $isExpired = strtotime($date_brute) < time();
                                $dateExp = date('d M Y', strtotime($date_brute));
                                ?>
    
                                <span class="d-block mb-1 <?php echo $isExpired ? 'text-danger' : 'text-success'; ?> fw-semibold small">
                                    <i class="fas <?php echo $isExpired ? 'fa-clock' : 'fa-check-circle'; ?> me-1"></i>
                                    <?php echo ($u['date_expiration']) ? $dateExp : "Non définie"; ?>
                                </span>
    
                               <form method="POST">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button type="submit" name="renew_sub" class="btn btn-sm btn-renew w-100 py-1" title="Renouveler 1 an">
                                        <i class="fas fa-sync-alt me-1"></i> Renouveler
                                    </button>
                                </form>
                            </td>

                            <td>
                                <form method="POST" class="d-flex align-items-center gap-2">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <select name="role" class="role-select form-select-sm" onchange="this.form.submit()">
                                        <option value="patient" <?php if($u['role']=='patient') echo 'selected';?>>Patient</option>
                                        <option value="medecin" <?php if($u['role']=='medecin') echo 'selected';?>>Médecin</option>
                                        <option value="admin" <?php if($u['role']=='admin') echo 'selected';?>>Admin</option>
                                    </select>
                                    <input type="hidden" name="change_role" value="1">
                                    <span class="role-badge badge-<?php echo $u['role'];?> d-none d-lg-inline-block">
                                        <?php echo ucfirst($u['role']);?>
                                    </span>
                                </form>
                            </td>
                            <td class="text-center">
                                <a href="users.php?delete=<?php echo $u['id']; ?>" 
                                   class="btn-action btn-delete" 
                                   onclick="return confirm('Confirmer la suppression ?')"
                                   title="Supprimer">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://jsdelivr.net"></script>
</body>
</html>
