<?php
session_start();
require_once 'includes/config.php';
$user_id = $_SESSION['user_id'];

// Récupération des infos patient et documents
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$patient = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dossier Médical | <?= $patient['nom'] ?></title>
    <script src="https://tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none; }
            body { background: white; padding: 0; }
            .print-container { border: none; shadow: none; }
        }
    </style>
</head>
<body class="bg-slate-100 p-8">
    <div class="max-w-4xl mx-auto bg-white p-12 rounded-[2.5rem] shadow-xl print-container">
        <!-- En-tête Dossier -->
        <div class="flex justify-between items-start border-b-2 border-slate-100 pb-8 mb-8">
            <div>
                <h1 class="text-4xl font-black text-slate-900 uppercase">Dossier Médical</h1>
                <p class="text-blue-600 font-bold tracking-widest">SANTÉCONNECT - RÉGISTRE OFFICIEL</p>
            </div>
            <button onclick="window.print()" class="no-print bg-slate-900 text-white px-6 py-3 rounded-xl font-bold flex items-center gap-2">
                🖨️ Imprimer le dossier
            </button>
        </div>

        <!-- Infos Patient -->
        <div class="grid grid-cols-2 gap-8 mb-12">
            <div>
                <h3 class="text-xs font-black text-slate-400 uppercase mb-4 tracking-widest">Informations Patient</h3>
                <p class="text-lg font-bold"><?= $patient['prenom'] ?> <?= $patient['nom'] ?></p>
                <p class="text-slate-500 italic"><?= $patient['email'] ?></p>
                <p class="text-slate-500"><?= $patient['telephone'] ?></p>
            </div>
            <div class="bg-slate-50 p-6 rounded-3xl text-right">
                <p class="text-xs font-bold text-slate-400">Généré le :</p>
                <p class="font-black text-slate-800"><?= date('d/m/Y H:i') ?></p>
            </div>
        </div>

        <!-- Section Consultations -->
        <h3 class="text-xl font-black text-slate-900 mb-6">Historique des Consultations</h3>
        <table class="w-full text-left">
            <thead>
                <tr class="text-slate-400 text-xs uppercase border-b">
                    <th class="pb-4">Date</th>
                    <th class="pb-4">Médecin</th>
                    <th class="pb-4">Motif / Diagnostic</th>
                    <th class="pb-4 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                <!-- Boucle PHP sur vos RDV passés -->
                <tr class="border-b">
                    <td class="py-4 font-bold">12/03/2024</td>
                    <td class="py-4 italic">Dr. Martin</td>
                    <td class="py-4">Contrôle annuel - Tension stable.</td>
                    <td class="py-4 text-right text-green-600 font-black uppercase text-[10px]">Terminé</td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
