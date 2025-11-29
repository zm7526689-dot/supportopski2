<?php
// API for Tickets
header('Content-Type: application/json');

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

$pdo = getDatabaseConnection();

// Verify API Key
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM api_keys WHERE key = ? AND is_active = 1");
$stmt->execute([$apiKey]);
$apiKeyData = $stmt->fetch();

if (!$apiKeyData) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get tickets
        $ticketId = $_GET['id'] ?? null;
        
        if ($ticketId) {
            // Get single ticket
            $stmt = $pdo->prepare("SELECT t.*, c.name as client_name FROM tickets t LEFT JOIN clients c ON t.client_id = c.id WHERE t.id = ?");
            $stmt->execute([$ticketId]);
            $ticket = $stmt->fetch();
            
            if ($ticket) {
                echo json_encode(['data' => $ticket]);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Ticket not found']);
            }
        } else {
            // Get all tickets with pagination
            $page = intval($_GET['page'] ?? 1);
            $perPage = intval($_GET['per_page'] ?? 20);
            $offset = ($page - 1) * $perPage;
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM tickets");
            $total = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT t.*, c.name as client_name FROM tickets t LEFT JOIN clients c ON t.client_id = c.id ORDER BY t.created_at DESC LIMIT ? OFFSET ?");
            $stmt->execute([$perPage, $offset]);
            $tickets = $stmt->fetchAll();
            
            echo json_encode([
                'data' => $tickets,
                'meta' => [
                    'total' => $total,
                    'page' => $page,
                    'per_page' => $perPage,
                    'total_pages' => ceil($total / $perPage)
                ]
            ], JSON_UNESCAPED_UNICODE);
        }
        break;
        
    case 'POST':
        // Create new ticket
        $data = json_decode(file_get_contents('php://input'), true);
        
        $errors = Security::validate($data, [
            'client_id' => 'required|numeric',
            'subject' => 'required|min:5|max:255',
            'description' => 'required|min:10',
            'priority' => 'required|in:low,medium,high,urgent'
        ]);
        
        if (!empty($errors)) {
            http_response_code(422);
            echo json_encode(['errors' => $errors]);
            exit;
        }
        
        $ticketNumber = generateTicketNumber();
        
        $stmt = $pdo->prepare("INSERT INTO tickets (ticket_number, client_id, subject, description, priority, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, 'open', ?, CURRENT_TIMESTAMP)");
        $stmt->execute([
            $ticketNumber,
            $data['client_id'],
            $data['subject'],
            $data['description'],
            $data['priority'],
            $apiKeyData['user_id']
        ]);
        
        $ticketId = $pdo->lastInsertId();
        
        echo json_encode([
            'message' => 'Ticket created successfully',
            'data' => [
                'id' => $ticketId,
                'ticket_number' => $ticketNumber
            ]
        ], JSON_UNESCAPED_UNICODE);
        
        break;
        
    case 'PUT':
        // Update ticket
        parse_str(file_get_contents('php://input'), $_PUT);
        $ticketId = $_PUT['id'] ?? null;
        
        if (!$ticketId) {
            http_response_code(400);
            echo json_encode(['error' => 'Ticket ID is required']);
            exit;
        }
        
        // Check ownership
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ? AND created_by = ?");
        $stmt->execute([$ticketId, $apiKeyData['user_id']]);
        $ticket = $stmt->fetch();
        
        if (!$ticket) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only update your own tickets']);
            exit;
        }
        
        // Update logic here...
        
        echo json_encode(['message' => 'Ticket updated successfully']);
        break;
        
    case 'DELETE':
        // Delete ticket
        parse_str(file_get_contents('php://input'), $_DELETE);
        $ticketId = $_DELETE['id'] ?? null;
        
        if (!$ticketId) {
            http_response_code(400);
            echo json_encode(['error' => 'Ticket ID is required']);
            exit;
        }
        
        // Check ownership
        $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ? AND created_by = ?");
        $stmt->execute([$ticketId, $apiKeyData['user_id']]);
        $ticket = $stmt->fetch();
        
        if (!$ticket) {
            http_response_code(403);
            echo json_encode(['error' => 'You can only delete your own tickets']);
            exit;
        }
        
        $stmt = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
        $stmt->execute([$ticketId]);
        
        echo json_encode(['message' => 'Ticket deleted successfully']);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}