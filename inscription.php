<?php
session_start();
require_once 'includes/config.php'; // Votre fichier de connexion PDO

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = htmlspecialchars($_POST['nom']);
    $prenom = htmlspecialchars($_POST['prenom']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = password_hash($_POST['mot_de_passe'], PASSWORD_BCRYPT);
    $role = $_POST['role'];
    $specialite = ($role === 'medecin') ? htmlspecialchars($_POST['specialite']) : null;
    
    // Gestion booléenne pour vos colonnes spécifiques
    $is_medecin = ($role === 'medecin') ? 1 : 0;
    $is_patient = ($role === 'patient') ? 1 : 0;

    // Gestion simplifiée de l'image
    $photo_name = "default.png";
    if (!empty($_FILES['photo']['name'])) {
        $photo_name = time() . '_' . $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo_name);
    }

    try {
        $sql = "INSERT INTO users (nom, prenom, email, mot_de_passe, role, specialite, is_medecin, is_patient, photo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $password, $role, $specialite, $is_medecin, $is_patient, $photo_name]);

        echo "Inscription réussie ! <a href='login.php'>Connectez-vous ici</a>";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            echo "Erreur : Cet email est déjà utilisé.";
        } else {
            echo "Erreur lors de l'inscription : " . $e->getMessage();
        }
    }
}
?>

<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription | SantéConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://googleapis.com" rel="stylesheet">

    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* La Carte Principale */
        .container-custom {
            max-width: 1000px;
            width: 95%;
            background: white;
            border-radius: 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            overflow: hidden;
            margin: 2rem 0;
        }

        /* Panneau d'information à gauche */
        .info-panel {
            background: var(--primary);
            background-image: radial-gradient(circle at top right, #3b82f6, var(--primary));
            padding: 3rem;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Panneau du formulaire à droite */
        .form-panel {
            padding: 3.5rem;
            background: white;
        }

        /* Inputs Modernes */
        input, select {
            width: 100%;
            padding: 1rem 1.25rem;
            border-radius: 1rem;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            outline: none;
        }

        input:focus, select:focus {
            border-color: var(--primary);
            background-color: white;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            transform: translateY(-1px);
            padding: 15px 20%;
        }

        /* Bouton dynamique */
        .btn-submit {
            background: var(--primary);
            color: white;
            font-weight: 700;
            padding: 1.1rem;
            border-radius: 1rem;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.2);
        }

        .btn-submit:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(37, 99, 235, 0.3);
        }

        /* Animation Spécialité */
        #field_specialite {
            display: none;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.4s ease;
        }

        #field_specialite.field-visible {
            display: block !important;
            opacity: 1;
            transform: translateY(0);
        }

        .check-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1.5rem;
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 1rem;
            backdrop-filter: blur(4px);
        }

        @media (max-width: 850px) {
            .container-custom { grid-template-columns: 1fr; }
            .info-panel { display: none; }
            .form-panel { padding: 2rem; }
        }
    </style>
</head>
<body>

    <div class="container-custom">
        <!-- Colonne Gauche -->
        <div class="info-panel">
            <h1 class="text-4xl font-bold mb-6">SantéConnect</h1>
            <p class="text-blue-100 text-lg mb-10">Rejoignez la première communauté d'échange médical sécurisée.</p>
            
            <div class="check-item">
                <span class="bg-white/20 p-2 rounded-lg">✓</span>
                <span class="text-sm">Accès gratuit au forum d'experts</span>
            </div>
            <div class="check-item">
                <span class="bg-white/20 p-2 rounded-lg">✓</span>
                <span class="text-sm">Profil vérifié pour les praticiens</span>
            </div>
            <div class="check-item">
                <span class="bg-white/20 p-2 rounded-lg">✓</span>
                <span class="text-sm">Espace de stockage sécurisé</span>
            </div>
        </div>

        <!-- Colonne Droite -->
        <div class="form-panel">
            <div class="mb-8 text-center md:text-left">
                <h2 class="text-3xl font-bold text-slate-800">Créer un compte</h2>
                <p class="text-slate-500 mt-2">Rejoignez-nous, c'est gratuit et rapide.</p>
            </div>

            <form action="inscription.php" method="POST" enctype="multipart/form-data" class="space-y-5">
                
                <div>
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider ml-1">Vous êtes ?</label>
                    <select name="role" id="roleSelector" onchange="toggleMedecinFields()">
                        <option value="patient">Un Patient</option>
                        <option value="medecin">Un Médecin / Professionnel</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wider ml-1">Nom</label>
                        <input type="text" name="nom" required placeholder="Doe">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-500 uppercase tracking-wider ml-1">Prénom</label>
                        <input type="text" name="prenom" required placeholder="John">
                    </div>
                </div>

                <div id="field_specialite">
                    <label class="text-xs font-bold text-blue-600 uppercase tracking-wider ml-1 italic">Votre Spécialité</label>
                    <input type="text" name="specialite" placeholder="ex: Cardiologue, Interne..." 
                           class="border-blue-200 bg-blue-50/50">
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider ml-1">Email</label>
                    <input type="email" name="email" required placeholder="john@example.com">
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider ml-1">Mot de passe</label>
                    <input type="password" name="mot_de_passe" required placeholder="••••••••">
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider ml-1">Photo de profil</label>
                    <input type="file" name="photo" accept="image/*" class="text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-blue-50 file:text-blue-700">
                </div>

                <button type="submit" class="btn-submit">
                    Finaliser l'inscription
                </button>
            </form>
            
            <p class="mt-8 text-center text-sm text-slate-500">
                Déjà membre ? <a href="login.php" class="text-blue-600 font-bold hover:underline">Se connecter</a>
            </p>
        </div>
    </div>

    <script>
    function toggleMedecinFields() {
        const selector = document.getElementById('roleSelector');
        const specialiteField = document.getElementById('field_specialite');
        
        if (selector.value === 'medecin') {
            specialiteField.classList.add('field-visible');
            specialiteField.querySelector('input').setAttribute('required', 'required');
        } else {
            specialiteField.classList.remove('field-visible');
            specialiteField.querySelector('input').removeAttribute('required');
        }
    }
    </script>
</body>
</html>
