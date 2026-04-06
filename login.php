<?php
session_start();
// 2. Inclusion de la config (qui doit contenir ta connexion $db ou $pdo)
require_once 'includes/config.php'; 

// 3. Redirection si déjà connecté
if(isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// 4. Logique de connexion simplifiée (à adapter selon ton login.php)
$error = isset($_GET['error']) ? "Identifiants invalides." : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion & Support | SantéConnect</title>
    
    <!-- Scripts & Fonts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://googleapis.com" rel="stylesheet">
    
    <style>
        :root {
            --primary: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            --glass: rgba(255, 255, 255, 0.85);
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at top right, #e0e7ff, transparent),
                        radial-gradient(circle at bottom left, #f1f5f9, transparent);
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            background: var(--glass);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            border-radius: 2rem;
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
        }

        input {
            width: 100%;
            padding: 0.875rem 1.25rem;
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            background: rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
            outline: none;
        }

        input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
            background: white;
            padding: 14px;
        }

        .gradient-btn {
            background: var(--primary);
            color: white;
            font-weight: 600;
            padding: 1rem;
            border-radius: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
        }

        .gradient-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(67, 56, 202, 0.4);
        }

        /* Chat Styles */
        #chat-container {
            position: fixed;
            bottom: 100px;
            right: 25px;
            width: 350px;
            height: 500px;
            background: white;
            border-radius: 1.5rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            display: none; /* Caché par défaut */
            flex-direction: column;
            overflow: hidden;
            z-index: 50;
        }

        #chat-container.active { display: flex; }

        .chat-trigger {
            position: fixed;
            bottom: 25px;
            right: 25px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
            cursor: pointer;
            z-index: 100;
        }

       
    </style>
</head>
<body>
    

    <div class="login-card">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-900">Espace Membre</h1>
            <p class="text-gray-500 mt-2">ForumMédical</p>
        </div>

        <?php if($error): ?>
            <div class="bg-red-50 text-red-600 p-3 rounded-xl mb-6 text-sm text-center border border-red-100">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="traitement_connexion.php" method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 ml-1">Email professionnel</label>
                <input type="email" name="email" required placeholder="forummedical@santeconnect.fr">
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 ml-1">Mot de passe</label>
                <input type="password" name="mot_de_passe" required placeholder="••••••••••••••••••••">
            </div>

            <button type="submit" class="gradient-btn mt-4">
                Se connecter
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </button>
        </form>

        <p class="mt-8 text-center text-sm text-gray-500">
            Pas encore membre ? <a href="inscription.php" class="text-blue-600 font-bold hover:underline">Créer un compte</a>
        </p>
    </div>

    <!-- Chat Trigger -->
    <button class="chat-trigger" onclick="toggleChat()">
        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
    </button>

    <!-- Interface Chat -->
    <div id="chat-container">
        <div class="p-4 text-white flex justify-between items-center" style="background: var(--primary)">
            <span class="font-bold">Support SantéConnect</span>
            <button onclick="toggleChat()">✕</button>
        </div>
        <div id="chat-box" class="flex-1 p-4 bg-gray-50 overflow-y-auto">
            <div class="bg-white p-3 rounded-lg shadow-sm text-sm mb-2 max-w-[80%]">
                Bonjour ! Comment pouvons-nous vous aider ?
            </div>
        </div>
    </div>

    <script>
        function toggleChat() {
            const chat = document.getElementById('chat-container');
            chat.classList.toggle('active');
        }
    </script>
</body>
</html>
