<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/config.php';

// Optionnel : Message de succès après envoi
$sent = isset($_GET['sent']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À Propos & Contact | ForumMédical</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://googleapis.com" rel="stylesheet">
    <link rel="stylesheet" href="https://cloudflare.com"/>

    <style>
        :root { --primary: #2563eb; --bg: #f8fafc; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg); color: #1e293b; }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid #f1f5f9;
            border-radius: 2.5rem;
        }

        .input-field {
            width: 100%;
            padding: 1rem 1.25rem;
            background: #f1f5f9;
            border: 2px solid transparent;
            border-radius: 1.25rem;
            transition: all 0.3s ease;
            outline: none;
        }

        .input-field:focus {
            background: white;
            border-color: var(--primary);
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.1);
        }

        .feature-icon {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            color: var(--primary);
        }
    </style>
</head>
<body class="flex min-h-screen">

    <?php if(isset($_SESSION['user_id'])) include 'sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-12 <?= isset($_SESSION['user_id']) ? 'md:ml-64' : '' ?>">
        <div class="max-w-6xl mx-auto">
            
            <!-- SECTION À PROPOS -->
            <section class="grid lg:grid-cols-2 gap-16 items-center mb-24">
                <div class="animate__animated animate__fadeInLeft">
                    <span class="px-4 py-1.5 bg-blue-50 text-blue-600 rounded-full text-xs font-black uppercase tracking-widest">Notre Vision</span>
                    <h1 class="text-4xl lg:text-5xl font-extrabold text-slate-900 mt-6 mb-8 leading-tight">
                        L'expertise médicale, <br><span class="text-blue-600">partout, pour tous.</span>
                    </h1>
                    <p class="text-slate-500 text-lg leading-relaxed mb-10">
                        Forum Médical n'est pas seulement un forum. C'est un écosystème numérique conçu pour briser les barrières entre le savoir médical et ceux qui en ont besoin. Nous croyons en une santé collaborative, rapide et humaine.
                    </p>
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div class="glass-card p-6 border-l-4 border-l-blue-600 shadow-sm">
                            <p class="text-3xl font-black text-slate-900">150+</p>
                            <p class="text-sm font-bold text-slate-400 uppercase tracking-tighter">Experts certifiés</p>
                        </div>
                        <div class="glass-card p-6 border-l-4 border-l-emerald-500 shadow-sm">
                            <p class="text-3xl font-black text-slate-900">24/7</p>
                            <p class="text-sm font-bold text-slate-400 uppercase tracking-tighter">Assistance Live</p>
                        </div>
                    </div>
                </div>

                <div class="relative animate__animated animate__fadeInRight">
                    <div class="absolute -inset-4 bg-blue-100 rounded-[4rem] rotate-3 scale-95 opacity-50"></div>
                    <img src="https://unsplash.com" 
                         class="relative rounded-[3.5rem] shadow-2xl object-cover h-[500px] w-full transform hover:scale-[1.02] transition-transform duration-500"
                         alt="Médecine moderne">
                </div>
            </section>

            <!-- SECTION CONTACT -->
            <section class="grid lg:grid-cols-12 gap-8 items-stretch">
                
                <!-- Infos de contact -->
                <div class="lg:col-span-4 space-y-6 animate__animated animate__fadeInUp">
                    <div class="bg-slate-900 p-10 rounded-[3rem] text-white h-full shadow-2xl shadow-blue-100 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-blue-600/20 rounded-full -mr-16 -mt-16 blur-3xl"></div>
                        
                        <h3 class="text-3xl font-extrabold mb-10">Restons en <span class="text-blue-400">contact.</span></h3>
                        
                        <div class="space-y-10">
                            <div class="flex items-center gap-6">
                                <div class="w-14 h-14 feature-icon rounded-2xl flex items-center justify-center text-2xl shadow-inner">📍</div>
                                <div>
                                    <p class="text-xs font-black uppercase tracking-widest text-slate-400 mb-1">Siège Social</p>
                                    <p class="font-bold text-lg">15 Rue N°3 Khaznadar 2017 Bardo, Tunis</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-6">
                                <div class="w-14 h-14 feature-icon rounded-2xl flex items-center justify-center text-2xl shadow-inner">📞</div>
                                <div>
                                    <p class="text-xs font-black uppercase tracking-widest text-slate-400 mb-1">Ligne Directe</p>
                                    <p class="font-bold text-lg">+216 58 378 823</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-6">
                                <div class="w-14 h-14 feature-icon rounded-2xl flex items-center justify-center text-2xl shadow-inner">✉</div>
                                <div>
                                    <p class="text-xs font-black uppercase tracking-widest text-slate-400 mb-1">Email Support</p>
                                    <p class="font-bold text-lg">forummedical@santeconnect.fr</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Formulaire -->
                <div class="lg:col-span-8 animate__animated animate__fadeInUp" style="animation-delay: 0.2s">
                    <div class="glass-card p-10 lg:p-14 shadow-sm h-full">
                        <h3 class="text-2xl font-extrabold text-slate-900 mb-2">Envoyez-nous un message</h3>
                        <p class="text-slate-500 mb-10 font-medium">Notre équipe vous répondra sous 24 heures ouvrées.</p>
                        
                        <?php if($sent): ?>
                            <div class="bg-emerald-50 text-emerald-600 p-4 rounded-2xl mb-8 font-bold flex items-center gap-3 animate__animated animate__pulse">
                                <span>✓ Votre message a été transmis avec succès.</span>
                            </div>
                        <?php endif; ?>

                        <form action="traitement_contact.php" method="POST" class="space-y-6">
                            <div class="grid md:grid-cols-2 gap-6">
                                <input type="text" name="nom" placeholder="Votre nom complet" required class="input-field">
                                <input type="email" name="email" placeholder="Adresse email" required class="input-field">
                            </div>
                            <input type="text" name="sujet" placeholder="Sujet de votre demande" required class="input-field">
                            <textarea name="message" rows="5" placeholder="Comment pouvons-nous vous aider ?" required class="input-field resize-none"></textarea>
                            
                            <button type="submit" class="w-full lg:w-auto bg-blue-600 text-white font-black px-12 py-5 rounded-2xl shadow-xl shadow-blue-100 hover:bg-blue-700 transform hover:-translate-y-1 transition-all flex items-center justify-center gap-3">
                                <span>Envoyer le message</span>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <script>
        console.log("Page Contact chargée.");
    </script>
</body>
</html>
