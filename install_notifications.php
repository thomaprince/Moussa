<?php
require_once 'config/database.php';

try {
    // Vérifier si la table existe
    $result = $pdo->query("SHOW TABLES LIKE 'notifications'");
    
    if ($result->rowCount() == 0) {
        // Créer la table
        $pdo->exec("
            CREATE TABLE notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                message_id INT NOT NULL,
                type ENUM('message', 'system', 'forum') DEFAULT 'message',
                is_read TINYINT(1) DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
                INDEX idx_user_read (user_id, is_read),
                INDEX idx_message (message_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        echo "✅ Table 'notifications' créée avec succès !";
    } else {
        // Vérifier les colonnes manquantes
        $columns = $pdo->query("SHOW COLUMNS FROM notifications")->fetchAll(PDO::FETCH_COLUMN);
        $required = ['id', 'user_id', 'message_id', 'type', 'is_read', 'created_at'];
        $missing = array_diff($required, $columns);
        
        if (!empty($missing)) {
            echo "⚠️ Colonnes manquantes : " . implode(', ', $missing) . "<br>";
            echo "Supprimez et recréez la table, ou ajoutez les colonnes manuellement.";
        } else {
            echo "✅ Table 'notifications' existe et est complète.";
        }
    }
} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage();
}
?>