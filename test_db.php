<?php
echo "<h2>Test de connexion</h2>";

// Test 1 : Connexion sans base
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    echo "✅ Connexion MySQL OK<br>";
    
    // Liste des bases
    $stmt = $pdo->query("SHOW DATABASES");
    $databases = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Bases disponibles :</h3><ul>";
    foreach ($databases as $db) {
        echo "<li>$db</li>";
    }
    echo "</ul>";
    
    // Vérifier si forum_medical existe
    if (in_array('forum_medical', $databases)) {
        echo "✅ Base 'forum_medical' trouvée !<br>";
        
        // Test connexion avec la base
        $pdo->exec("USE forum_medical");
        echo "✅ Connexion à forum_medical OK<br>";
        
        // Vérifier tables
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "<h3>Tables dans forum_medical :</h3><ul>";
        foreach ($tables as $t) {
            echo "<li>$t</li>";
        }
        echo "</ul>";
        
    } else {
        echo "❌ Base 'forum_medical' introuvable<br>";
        echo "<a href='?create=1'>Cliquez ici pour créer la base</a>";
    }
    
} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage();
}

// Création automatique si demandée
if (isset($_GET['create'])) {
    try {
        $pdo->exec("CREATE DATABASE forum_medical CHARACTER SET utf8mb4");
        echo "<br>✅ Base créée ! <a href='test_db.php'>Re tester</a>";
    } catch (Exception $e) {
        echo "<br>❌ Impossible de créer : " . $e->getMessage();
    }
}
?>