<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Action manquante']);
    exit;
}

switch ($action) {
    case 'get_conversation':
        getConversation($pdo, $user_id);
        break;
    case 'send':
        sendMessage($pdo, $user_id);
        break;
    case 'edit':
        editMessage($pdo, $user_id);
        break;
    case 'delete':
        deleteMessage($pdo, $user_id);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Action inconnue']);
}

function getConversation($pdo, $user_id) {
    try {
        $contact_id = intval($_GET['contact_id'] ?? 0);
        $last_id = intval($_GET['last_id'] ?? 0);
        
        if (!$contact_id) {
            echo json_encode(['success' => false, 'message' => 'Contact manquant']);
            return;
        }
        
        // REQUÊTE STRICTE : uniquement privés entre ces 2 personnes
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   u.nom as expediteur_nom, 
                   u.prenom as expediteur_prenom,
                   u.photo as expediteur_photo
            FROM messages m
            JOIN users u ON m.expediteur_id = u.id
            WHERE m.type_message = 'prive'
            AND (
                (m.expediteur_id = ? AND m.destinataire_id = ?) 
                OR 
                (m.expediteur_id = ? AND m.destinataire_id = ?)
            )
            AND m.id > ?
            ORDER BY m.date_envoi ASC
            LIMIT 50
        ");
        
        $stmt->execute([$user_id, $contact_id, $contact_id, $user_id, $last_id]);
        $messages = $stmt->fetchAll();
        
        $last_id = count($messages) > 0 ? max(array_column($messages, 'id')) : $last_id;
        
        echo json_encode([
            'success' => true,
            'messages' => $messages,
            'last_id' => $last_id
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function sendMessage($pdo, $user_id) {
    try {
        $contact_id = intval($_POST['contact_id'] ?? 0);
        $contenu = trim($_POST['contenu'] ?? '');
        $type = $_POST['type_message'] ?? 'prive';
        
        // FORCER 'prive' quoi qu'il arrive
        if ($type !== 'prive') {
            $type = 'prive';
        }
        
        if (!$contact_id || empty($contenu)) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
            return;
        }
        
        // Vérifier contact existe
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$contact_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Contact inexistant']);
            return;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO messages (type_message, contenu, expediteur_id, destinataire_id, date_envoi, lu)
            VALUES (?, ?, ?, ?, NOW(), 'non')
        ");
        $stmt->execute([$type, $contenu, $user_id, $contact_id]);
        
        echo json_encode(['success' => true, 'message_id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function editMessage($pdo, $user_id) {
    try {
        $message_id = intval($_POST['message_id'] ?? 0);
        $contenu = trim($_POST['contenu'] ?? '');
        
        if (!$message_id || empty($contenu)) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
            return;
        }
        
        $stmt = $pdo->prepare("SELECT expediteur_id FROM messages WHERE id = ? AND type_message = 'prive'");
        $stmt->execute([$message_id]);
        $msg = $stmt->fetch();
        
        if (!$msg || $msg['expediteur_id'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé']);
            return;
        }
        
        $stmt = $pdo->prepare("UPDATE messages SET contenu = ? WHERE id = ?");
        $stmt->execute([$contenu, $message_id]);
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteMessage($pdo, $user_id) {
    try {
        $message_id = intval($_GET['message_id'] ?? 0);
        
        if (!$message_id) {
            echo json_encode(['success' => false, 'message' => 'ID manquant']);
            return;
        }
        
        $stmt = $pdo->prepare("SELECT expediteur_id FROM messages WHERE id = ? AND type_message = 'prive'");
        $stmt->execute([$message_id]);
        $msg = $stmt->fetch();
        
        if (!$msg || $msg['expediteur_id'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé']);
            return;
        }
        
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->execute([$message_id]);
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}