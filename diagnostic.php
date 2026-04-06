<?php
session_start();
require_once 'config.php';
if(!isset($_SESSION['user_id'])) header('Location: login.php');

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// 1. Si c'est un patient, on récupère ses documents reçus
// 2. Si c'est un médecin, on récupère les documents qu'il a envoyés
if ($role == 'patient') {
    $stmt = $pdo->prepare("SELECT r.*, u.nom as med_nom, u.prenom as med_prenom FROM prise_rendez_vous r 
                           JOIN users u ON r.medecin_id = u.id 
                           WHERE r.patient_id = ? AND r.fichier_diagnostic IS NOT NULL ORDER BY r.date_rdv DESC");
    $stmt->execute([$user_id]);
} else {
    $stmt = $pdo->prepare("SELECT r.*, u.nom as pat_nom, u.prenom as pat_prenom FROM prise_rendez_vous r 
                           JOIN users u ON r.patient_id = u.id 
                           WHERE r.medecin_id = ? AND r.statut = 'confirme' ORDER BY r.date_rdv DESC");
    $stmt->execute([$user_id]);
}
$documents = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dossier Médical | SantéConnect</title>
    <script src="https://tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cloudflare.com"/>
</head>
<body class="bg-slate-50 flex">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 p-8">
        <header class="mb-10">
            <h1 class="text-3xl font-bold text-gray-800 tracking-tight">Dossier Médical Sécurisé</h1>
            <p class="text-gray-500">Consultez et gérez vos documents de santé confidentiels.</p>
        </header>

        <div class="grid lg:grid-cols-3 gap-8">
            
            <!-- Section Liste des Documents (Visible par tous) -->
            <div class="lg:col-span-2 space-y-4">
                <h2 class="text-xl font-bold text-gray-700 mb-4">Documents récents</h2>
                <?php foreach($documents as $doc): ?>
                <div class="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex items-center justify-between animate__animated animate__fadeIn">
                    <div class="flex items-center space-x-4">
                        <div class="p-4 bg-blue-50 text-blue-600 rounded-2xl">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                        <div>
                            <p class="font-bold text-gray-800">
                                <?= ($role == 'patient') ? "Dr. ".$doc['med_nom'] : "Patient : ".$doc['pat_prenom']." ".$doc['pat_nom'] ?>
                            </p>
                            <p class="text-sm text-gray-400 italic">Consultation du <?= date('d/m/Y', strtotime($doc['date_rdv'])) ?></p>
                        </div>
                    </div>
                    <div class="flex space-x-2">
                        <?php if($doc['fichier_diagnostic']): ?>
                            <a href="uploads/diagnostics/<?= $doc['fichier_diagnostic'] ?>" download class="p-3 bg-slate-900 text-white rounded-xl hover:bg-blue-600 transition shadow-lg">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Section Envoi (Uniquement pour le Médecin) -->
            <?php if($role == 'medecin'): ?>
            <div class="bg-white p-8 rounded-[2.5rem] shadow-xl border border-blue-50 h-fit sticky top-8">
                <h2 class="text-xl font-bold text-gray-800 mb-6 italic">Envoyer un Diagnostic</h2>
                <form action="traitement_upload.php" method="POST" enctype="multipart/form-data" class="space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Sélectionner le Patient</label>
                        <select name="rdv_id" required class="w-full p-4 bg-slate-50 rounded-2xl outline-none focus:ring-2 focus:ring-blue-500 border-none">
                            <?php foreach($documents as $d): if(!$d['fichier_diagnostic']): ?>
                                <option value="<?= $d['id'] ?>"><?= $d['pat_nom'] ?> (RDV <?= $d['date_rdv'] ?>)</option>
                            <?php endif; endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Note médicale</label>
                        <textarea name="note" rows="3" placeholder="Résumé du diagnostic..." class="w-full p-4 bg-slate-50 rounded-2xl border-none outline-none"></textarea>
                    </div>
                    <div class="border-2 border-dashed border-blue-100 rounded-2xl p-6 text-center">
                        <input type="file" name="diag_file" id="file" class="hidden" required accept=".pdf,.jpg,.png">
                        <label for="file" class="cursor-pointer text-blue-600 font-bold hover:underline">Choisir le fichier PDF/Image</label>
                        <p class="text-xs text-gray-400 mt-1">Max 5Mo</p>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-lg shadow-blue-200 hover:scale-[1.02] transition-transform">
                        Transmettre au patient
                    </button>
                </form>
            </div>
            <?php endif; ?>

        </div>
    </main>
</body>
</html>
