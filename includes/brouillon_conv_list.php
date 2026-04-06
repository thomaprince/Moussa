<?php
$view = $_GET['view'] ?? 'inbox';
$user_id = $_SESSION['user_id'];

if ($view == 'inbox') {
    // Requête pour les messages reçus
    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            u.id, u.nom, u.prenom, u.photo,
            (SELECT contenu FROM messages 
             WHERE ((expediteur_id = u.id AND destinataire_id = ?) 
                    OR (expediteur_id = ? AND destinataire_id = u.id))
             AND type_message = 'prive'
             ORDER BY date_envoi DESC LIMIT 1) as last_message,
            (SELECT date_envoi FROM messages 
             WHERE ((expediteur_id = u.id AND destinataire_id = ?) 
                    OR (expediteur_id = ? AND destinataire_id = u.id))
             AND type_message = 'prive'
             ORDER BY date_envoi DESC LIMIT 1) as last_date,
            (SELECT COUNT(*) FROM messages 
             WHERE expediteur_id = u.id AND destinataire_id = ? AND lu = 'non') as unread_count
        FROM users u
        JOIN messages m ON (m.expediteur_id = u.id OR m.destinataire_id = u.id)
        WHERE (m.destinataire_id = ? OR m.expediteur_id = ?)
        AND u.id != ?
        AND m.type_message = 'prive'
        GROUP BY u.id
        ORDER BY last_date DESC
    ");
    $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
} else {
    // Messages envoyés
    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            u.id, u.nom, u.prenom, u.photo,
            (SELECT contenu FROM messages 
             WHERE expediteur_id = ? AND destinataire_id = u.id
             AND type_message = 'prive'
             ORDER BY date_envoi DESC LIMIT 1) as last_message,
            (SELECT date_envoi FROM messages 
             WHERE expediteur_id = ? AND destinataire_id = u.id
             AND type_message = 'prive'
             ORDER BY date_envoi DESC LIMIT 1) as last_date,
            0 as unread_count
        FROM users u
        JOIN messages m ON m.destinataire_id = u.id
        WHERE m.expediteur_id = ?
        AND m.type_message = 'prive'
        GROUP BY u.id
        ORDER BY last_date DESC
    ");
    $stmt->execute([$user_id, $user_id, $user_id]);
}

$conversations = $stmt->fetchAll();

if (empty($conversations)): ?>
    <div class="p-8 text-center text-slate-400">
        <i class="fas fa-inbox text-4xl mb-3"></i>
        <p class="text-sm">Aucune conversation</p>
    </div>
<?php else: 
    foreach ($conversations as $conv): 
        $isActive = ($contact_id ?? 0) == $conv['id'];
        $time = strtotime($conv['last_date']);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) $timeStr = 'À l\'instant';
        elseif ($diff < 3600) $timeStr = floor($diff/60) . ' min';
        elseif ($diff < 86400) $timeStr = date('H:i', $time);
        else $timeStr = date('d/m', $time);
    ?>
        <a href="?contact_id=<?= $conv['id'] ?>&view=<?= $view ?>" 
           class="flex items-center gap-3 p-4 hover:bg-slate-50 border-b transition <?= $isActive ? 'bg-blue-50 border-l-4 border-l-blue-600' : 'border-l-4 border-l-transparent' ?>">
            <div class="relative">
                <img src="uploads/profiles/<?= htmlspecialchars($conv['photo'] ?? 'default_profile.png') ?>" 
                     class="w-12 h-12 rounded-full object-cover">
                <?php if ($conv['unread_count'] > 0): ?>
                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full font-bold">
                        <?= $conv['unread_count'] ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex justify-between items-baseline mb-1">
                    <h4 class="font-semibold text-slate-800 truncate <?= $conv['unread_count'] > 0 ? 'text-slate-900' : '' ?>">
                        Dr. <?= htmlspecialchars($conv['nom'] . ' ' . $conv['prenom']) ?>
                    </h4>
                    <span class="text-xs text-slate-400"><?= $timeStr ?></span>
                </div>
                <p class="text-sm text-slate-500 truncate <?= $conv['unread_count'] > 0 ? 'font-medium text-slate-700' : '' ?>">
                    <?= htmlspecialchars(substr($conv['last_message'], 0, 50)) ?>...
                </p>
            </div>
        </a>
    <?php endforeach; 
endif; ?>