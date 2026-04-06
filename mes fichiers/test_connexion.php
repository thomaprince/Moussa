<?php
require_once 'includes/config.php';
echo "✅ Connexion réussie à la base: forum_medical";
echo "<br>Tables trouvées: ";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo implode(', ', $tables);
?>