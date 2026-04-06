<?php
session_start();
require_once 'includes/config.php'; 

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    // Activation des erreurs PDO pour le débogage
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// 2. Vérification de la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyer'])) {
    
    // Récupération et nettoyage sommaire des données
    // 'id_topic' provient généralement d'un champ caché <input type="hidden"> dans votre formulaire
    $id_topic = filter_input(INPUT_POST, 'id_topic', FILTER_VALIDATE_INT);
    $auteur   = htmlspecialchars($_POST['auteur']); 
    $message  = htmlspecialchars($_POST['message']);

    // 3. Validation des champs
    if ($id_topic && !empty($auteur) && !empty($message)) {
        
        try {
            // 4. Préparation et exécution de la requête d'insertion
            $query = $db->prepare("INSERT INTO reponses (id_topic, auteur, message, date_reponse) 
                                   VALUES (:id_topic, :auteur, :message, NOW())");
            
            $query->execute([
                'id_topic' => $id_topic,
                'auteur'   => $auteur,
                'message'  => $message
            ]);

            // 5. Redirection vers la page de la discussion après succès
            header("Location: voir_topic.php?id=" . $id_topic . "&statut=success");
            exit();

        } catch (PDOException $e) {
            echo "Erreur lors de l'enregistrement : " . $e->getMessage();
        }

    } else {
        echo "Veuillez remplir tous les champs correctement.";
    }
} else {
    // Si la page est accédée directement sans POST
    header("Location: index.php");
    exit();
}
?>
