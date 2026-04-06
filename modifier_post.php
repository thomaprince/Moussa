<?php
session_start();
require_once 'includes/config.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. Récupération sécurisée du message
$stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ? AND expediteur_id = ? AND type_message = 'forum'");
$stmt->execute([$post_id, $user_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: dashboard.php?error=access_denied');
    exit();
}

// 2. Traitement du formulaire
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau_sujet = trim($_POST['sujet']);
    $nouveau_contenu = trim($_POST['contenu']);

    if (!empty($nouveau_sujet) && !empty($nouveau_contenu)) {
        $update = $pdo->prepare("UPDATE messages SET sujet = ?, contenu = ? WHERE id = ? AND expediteur_id = ?");
        $update->execute([$nouveau_sujet, $nouveau_contenu, $post_id, $user_id]);
        header('Location: dashboard.php?success=updated');
        exit();
    } else {
        $error = "Veuillez remplir tous les champs obligatoires.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Publication | SantéConnect</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="https://cloudflare.com"/>

    <style>
        :root { --primary: #2563eb; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        
        .glass-editor {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.03);
        }

        .input-custom {
            width: 100%;
            padding: 1.25rem;
            background: #f1f5f9;
            border: 2px solid transparent;
            border-radius: 1.25rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none;
        }

        .input-custom:focus {
            background: white;
            border-color: var(--primary);
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.1);
        }

        .btn-save {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(37, 99, 235, 0.4);
        }
    </style>
</head>
<body class="flex">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-12 md:ml-64">
        <div class="max-w-3xl mx-auto">
            
            <!-- Fil d'Ariane / Retour -->
            <nav class="flex items-center gap-2 mb-8 animate__animated animate__fadeIn">
                <a href="dashboard.php" class="p-2 hover:bg-white rounded-xl transition-colors text-slate-400 hover:text-blue-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-sm font-bold text-slate-500 italic">Édition de message</span>
            </nav>

            <div class="glass-editor p-8 lg:p-12 animate__animated animate__fadeInUp">
                <!-- En-tête -->
                <header class="mb-10 text-center sm:text-left">
                    <div class="inline-flex items-center justify-center w-14 h-14 bg-blue-600 text-white rounded-2xl shadow-lg shadow-blue-100 mb-6">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Mise à jour du sujet</h1>
                    <p class="text-slate-500 font-medium mt-2">Vous modifiez votre publication du <span class="text-blue-600 font-bold"><?= date('d/m/Y', strtotime($post['date_envoi'])) ?></span>.</p>
                </header>

                <?php if($error): ?>
                    <div class="bg-rose-50 border border-rose-100 text-rose-600 p-4 rounded-2xl mb-8 flex items-center gap-3 animate__animated animate__shakeX">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="font-bold text-sm"><?= $error ?></span>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" class="space-y-8">
                    <!-- Champ Sujet -->
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 tracking-[0.2em] mb-3 ml-2">Titre de la discussion</label>
                        <input type="text" name="sujet" 
                               value="<?= htmlspecialchars((string)($post['sujet'] ?? '')) ?>" required
                               class="input-custom font-bold text-slate-800 text-lg" 
                               placeholder="Ex: Conseils sur l'hypertension...">
                    </div>

                    <!-- Champ Contenu -->
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 tracking-[0.2em] mb-3 ml-2">Corps du message</label>
                        <textarea name="contenu" rows="10" required
                                  class="input-custom text-slate-600 leading-relaxed resize-none" 
                                  placeholder="Décrivez votre situation..."><?= htmlspecialchars((string)($post['contenu'] ?? '')) ?></textarea>
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-col sm:flex-row items-center gap-4 pt-4">
                        <button type="submit" class="btn-save w-full sm:w-auto px-10 py-5 text-white font-black rounded-2xl flex items-center justify-center gap-3">
                            Enregistrer
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </button>
                        
                        <a href="dashboard.php" class="w-full sm:w-auto px-10 py-5 text-slate-400 font-bold text-center hover:text-slate-600 transition-colors">
                            Abandonner
                        </a>
                    </div>
                </form>
            </div>

            <!-- Footer discret -->
            <footer class="mt-12 text-center">
                <p class="text-[10px] font-bold text-slate-300 uppercase tracking-widest">SantéConnect &copy; 2024 - Interface de modération sécurisée</p>
            </footer>
        </div>
    </main>

</body>
</html>
