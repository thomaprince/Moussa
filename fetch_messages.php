<?php
session_start();
require_once 'includes/config.php';

if(!isset($_SESSION['user_id']) || !isset($_GET['id'])) exit();

$user_id = $_SESSION['user_id'];
$contact_id = (int)$_GET['id'];

// On récupère la discussion entre les deux utilisateurs
$query = "SELECT * FROM messages 
          WHERE ((expediteur_id = ? AND destinataire_id = ?) 
             OR (expediteur_id = ? AND destinataire_id = ?))
          AND type_message = 'prive'
          ORDER BY date_envoi ASC";

$stmt = $pdo->prepare($query);
$stmt->execute([$user_id, $contact_id, $contact_id, $user_id]);
$messages = $stmt->fetchAll();

foreach($messages as $m): 
    $isMe = ($m['expediteur_id'] == $user_id);
?>
    <div class="flex <?= $isMe ? 'justify-end' : 'justify-start' ?> mb-4 animate__animated animate__fadeInUp">
        <div class="max-w-[75%] p-4 rounded-3xl shadow-sm text-sm <?= $isMe ? 'bg-blue-600 text-white' : 'bg-white text-slate-700' ?>">
            <?= nl2br(htmlspecialchars((string)$m['contenu'])) ?>
            <p class="text-[9px] mt-2 opacity-60 text-right"><?= date('H:i', strtotime($m['date_envoi'])) ?></p>
        </div>
    </div>
<?php endforeach; ?>
