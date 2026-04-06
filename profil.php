<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) header('Location: login.php');

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$success = isset($_GET['success']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil | ForumMédical</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="https://cloudflare.com"/>

    <style>
        :root { --primary: #2563eb; --bg: #f8fafc; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg); color: #1e293b; }
        
        .profile-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid #f1f5f9;
            border-radius: 2.5rem;
        }

        .input-group input, .input-group textarea {
            width: 100%;
            padding: 1rem 1.25rem;
            background: #f1f5f9;
            border: 2px solid transparent;
            border-radius: 1.25rem;
            transition: all 0.3s ease;
            outline: none;
            font-weight: 500;
        }

        .input-group input:focus {
            background: white;
            border-color: var(--primary);
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.1);
        }

        .floating-label {
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
            margin-bottom: 0.5rem;
            margin-left: 0.5rem;
            display: block;
        }

        .btn-update {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .btn-update:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 25px -5px rgba(37, 99, 235, 0.3);
        }
    </style>
</head>
<body class="flex min-h-screen">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-12">
        <div class="max-w-5xl mx-auto">
            
            <!-- Header avec notification -->
            <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-12 gap-4">
                <div class="animate__animated animate__fadeInDown">
                    <h1 class="text-4xl font-extrabold tracking-tight text-slate-900">Mon Profil</h1>
                    <p class="text-slate-500 font-medium">Gérez vos informations personnelles et votre visibilité.</p>
                </div>
                
                <?php if($success): ?>
                <div id="success-toast" class="animate__animated animate__bounceInRight bg-emerald-500 text-white px-6 py-3 rounded-2xl shadow-xl flex items-center gap-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span class="font-bold">Profil mis à jour !</span>
                </div>
                <?php endif; ?>
            </header>

            <form action="traitement_profil.php" method="POST" enctype="multipart/form-data" class="grid lg:grid-cols-12 gap-8">
                
                <!-- Colonne Gauche : Identité Visuelle -->
                <div class="lg:col-span-4 space-y-6 animate__animated animate__fadeInLeft">
                    <div class="profile-card p-8 text-center shadow-sm">
                        <div class="relative inline-block group">
                            <div class="absolute inset-0 bg-blue-600 rounded-[2.5rem] rotate-6 scale-95 opacity-10 group-hover:rotate-12 transition-transform"></div>
                            <img id="preview" src="uploads/<?= $user['photo'] ?: 'default.png' ?>" 
                                 class="relative w-40 h-40 rounded-[2.5rem] object-cover border-4 border-white shadow-xl mx-auto transition-transform group-hover:scale-105">
                            
                            <label for="photo_upload" class="absolute -bottom-2 -right-2 bg-blue-600 text-white p-3 rounded-2xl cursor-pointer hover:bg-blue-700 transition shadow-xl z-10">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            </label>
                            <input type="file" name="photo" id="photo_upload" class="hidden" accept="image/*" onchange="previewImage(event)">
                        </div>
                        
                        <div class="mt-8">
                            <h2 class="font-extrabold text-slate-800 text-2xl leading-tight"><?= htmlspecialchars($user['prenom'].' '.$user['nom']) ?></h2>
                            <span class="inline-block mt-2 px-4 py-1 bg-blue-50 text-blue-600 rounded-full text-xs font-black uppercase tracking-widest">
                                <?= $user['role'] ?>
                            </span>
                        </div>
                    </div>

                    <!-- Card Statut Rapide -->
                    <div class="profile-card p-6 bg-slate-900 !text-white shadow-blue-100 shadow-2xl">
                        <p class="text-[10px] font-black uppercase opacity-50 tracking-widest mb-4">Statut de vérification</p>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-emerald-500/20 text-emerald-400 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            </div>
                            <span class="font-bold">Compte Certifié</span>
                        </div>
                    </div>
                </div>

                <!-- Colonne Droite : Formulaire Dynamique -->
                <div class="lg:col-span-8 animate__animated animate__fadeInRight">
                    <div class="profile-card p-8 lg:p-10 shadow-sm">
                        <div class="grid md:grid-cols-2 gap-6 mb-8">
                            <div class="input-group">
                                <label class="floating-label">Nom de famille</label>
                                <input type="text" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" placeholder="Nom">
                            </div>
                            <div class="input-group">
                                <label class="floating-label">Prénom</label>
                                <input type="text" name="prenom" value="<?= htmlspecialchars($user['prenom']) ?>" placeholder="Prénom">
                            </div>
                        </div>

                        <div class="input-group mb-8">
                            <label class="floating-label">Adresse Email Professionnelle</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" placeholder="email@exemple.com">
                        </div>

                        <div class="grid md:grid-cols-2 gap-6 mb-8">
                            <div class="input-group">
                                <label class="floating-label">Téléphone de contact</label>
                               <input type="text" name="specialite" value="<?= htmlspecialchars((string)($user['specialite'] ?? '')) ?>"placeholder="Ex: Cardiologue">
                            <div class="input-group">
                                <label class="floating-label">Spécialité Médicale</label>
                                <input type="text" name="specialite" value="<?= htmlspecialchars($user['specialite'] ?? '') ?>" 
                                       <?= ($user['role'] !== 'medecin') ? 'disabled' : '' ?> 
                                       class="<?= ($user['role'] !== 'medecin') ? 'opacity-40 cursor-not-allowed' : '' ?>"
                                       placeholder="Ex: Cardiologue">
                            </div>
                        </div>

                        <div class="input-group mb-10">
                            <label class="floating-label">Adresse du Cabinet / Domicile</label>
                            <textarea name="adresse" rows="3" placeholder="Votre adresse complète..."><?= htmlspecialchars($user['adresse'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn-update w-full text-white font-black py-5 rounded-2xl text-lg flex items-center justify-center gap-3">
                            <span>Sauvegarder les modifications</span>
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </main>

    <script>
        // 1. Aperçu instantané de l'image
        function previewImage(event) {
            const reader = new FileReader();
            reader.onload = () => {
                const output = document.getElementById('preview');
                output.src = reader.result;
                output.classList.add('animate__animated', 'animate__pulse');
            };
            reader.readAsDataURL(event.target.files[0]);
        }

        // 2. Auto-dissimulation du message de succès
        const toast = document.getElementById('success-toast');
        if (toast) {
            setTimeout(() => {
                toast.classList.replace('animate__bounceInRight', 'animate__fadeOutRight');
                setTimeout(() => toast.remove(), 1000);
            }, 4000);
        }
    </script>
</body>
</html>
