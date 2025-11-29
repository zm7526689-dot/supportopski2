<?php
/**
 * API متقدم لتطبيق الهاتف المحمول - SupportOps Mobile API
 * يدعم جميع العمليات الأساسية مع المصادقة والاستجابة المتقدمة
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// معالجة طلبات OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();

class SupportOpsAPI {
    private $pdo;
    private $db_file;
    
    public function __construct() {
        $this->db_file = __DIR__ . '/../supportops_data.db';
        $this->connectDatabase();
    }
    
    private function connectDatabase() {
        try {
            $this->pdo = new PDO('sqlite:' . $this->db_file);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $this->sendError(500, 'Database connection failed: ' . $e->getMessage());
        }
    }
    
    private function authenticate() {
        $headers = getallheaders();
        $token = $headers['Authorization'] ?? $_GET['token'] ?? '';
        
        if (!$token) {
            $this->sendError(401, 'Authentication token required');
        }
        
        // التحقق من صحة الرمز المميز
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $this->sendError(401, 'Invalid or expired token');
        }
        
        return $user;
    }
    
    private function sendResponse($data, $status = 200) {
        http_response_code($status);
        echo json_encode([
            'success' => true,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    private function sendError($status, $message) {
        http_response_code($status);
        echo json_encode([
            'success' => false,
            'error' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = $_GET['path'] ?? '';
        $path_parts = explode('/', trim($path, '/'));
        
        try {
            switch ($method) {
                case 'POST':
                    if ($path_parts[0] === 'auth' && $path_parts[1] === 'login') {
                        $this->login();
                    } elseif ($path_parts[0] === 'tickets') {
                        $user = $this->authenticate();
                        $this->createTicket($user);
                    } elseif ($path_parts[0] === 'notes') {
                        $user = $this->authenticate();
                        $this->addNote($user);
                    } else {
                        $this->sendError(404, 'Endpoint not found');
                    }
                    break;
                    
                case 'GET':
                    $user = $this->authenticate();
                    if ($path_parts[0] === 'dashboard') {
                        $this->getDashboard($user);
                    } elseif ($path_parts[0] === 'tickets') {
                        $this->getTickets($user, $_GET);
                    } elseif ($path_parts[0] === 'clients') {
                        $this->getClients($user);
                    } elseif ($path_parts[0] === 'assets') {
                        $this->getAssets($user, $_GET);
                    } elseif ($path_parts[0] === 'knowledge') {
                        $this->getKnowledge($_GET);
                    } elseif ($path_parts[0] === 'notifications') {
                        $this->getNotifications($user);
                    } else {
                        $this->sendError(404, 'Endpoint not found');
                    }
                    break;
                    
                case 'PUT':
                    $user = $this->authenticate();
                    if ($path_parts[0] === 'tickets' && isset($path_parts[1])) {
                        $this->updateTicket($user, $path_parts[1]);
                    } else {
                        $this->sendError(404, 'Endpoint not found');
                    }
                    break;
                    
                default:
                    $this->sendError(405, 'Method not allowed');
            }
        } catch (Exception $e) {
            $this->sendError(500, 'Internal server error: ' . $e->getMessage());
        }
    }
    
    private function login() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['username']) || !isset($input['password'])) {
            $this->sendError(400, 'Username and password required');
        }
        
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$input['username']]);
        $user = $stmt->fetch();
        
        if (!$user || hash('sha256', $input['password']) !== $user['password_hash']) {
            $this->sendError(401, 'Invalid credentials');
        }
        
        // إنشاء رمز مميز بسيط (في الإنتاج يجب استخدام JWT أو نظام أكثر أماناً)
        $token = $user['id'];
        
        $this->sendResponse([
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
                'email' => $user['email']
            ]
        ]);
    }
    
    private function getDashboard($user) {
        $stats = [];
        
        // إحصائيات أساسية
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM tickets");
        $stats['total_tickets'] = $stmt->fetch()['count'];
        
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM tickets WHERE status = 'open'");
        $stats['open_tickets'] = $stmt->fetch()['count'];
        
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM tickets WHERE status = 'resolved'");
        $stats['resolved_tickets'] = $stmt->fetch()['count'];
        
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM clients");
        $stats['total_clients'] = $stmt->fetch()['count'];
        
        // التذاكر المخصصة للمستخدم (إذا كان مهندس)
        if ($user['role'] === 'field') {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM tickets WHERE assigned_to = ? AND status = 'open'");
            $stmt->execute([$user['username']]);
            $stats['my_open_tickets'] = $stmt->fetch()['count'];
        }
        
        $this->sendResponse($stats);
    }
    
    private function getTickets($user, $filters = []) {
        $where_conditions = [];
        $params = [];
        
        // التذاكر حسب الدور
        if ($user['role'] === 'field') {
            $where_conditions[] = "t.assigned_to = ?";
            $params[] = $user['username'];
        }
        
        // تطبيق الفلاتر
        if (isset($filters['status']) && $filters['status']) {
            $where_conditions[] = "t.status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['client_id']) && $filters['client_id']) {
            $where_conditions[] = "t.client_id = ?";
            $params[] = $filters['client_id'];
        }
        
        if (isset($filters['limit']) && $filters['limit']) {
            $limit = (int)$filters['limit'];
        } else {
            $limit = 50;
        }
        
        $where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);
        
        $sql = "
            SELECT t.*, c.name as client_name, c.phone as client_phone
            FROM tickets t
            LEFT JOIN clients c ON c.id = t.client_id
            $where_clause
            ORDER BY t.created_at DESC
            LIMIT $limit
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $tickets = $stmt->fetchAll();
        
        $this->sendResponse($tickets);
    }
    
    private function createTicket($user) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // التحقق من البيانات المطلوبة
        $required_fields = ['client_id', 'device', 'description'];
        foreach ($required_fields as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                $this->sendError(400, "Field '$field' is required");
            }
        }
        
        // إنشاء رقم تذكرة تلقائي
        $year = date('Y');
        $stmt = $this->pdo->prepare("SELECT COUNT(*) + 1 FROM tickets WHERE ticket_number LIKE ?");
        $stmt->execute(["TK-$year-%"]);
        $ticket_number = 'TK-' . $year . '-' . str_pad($stmt->fetchColumn(), 4, '0', STR_PAD_LEFT);
        
        // إدراج التذكرة
        $stmt = $this->pdo->prepare("
            INSERT INTO tickets (
                ticket_number, client_id, device, model, code, description,
                priority, assigned_to, created_by, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', datetime('now'))
        ");
        
        $stmt->execute([
            $ticket_number,
            $input['client_id'],
            $input['device'],
            $input['model'] ?? '',
            $input['code'] ?? '',
            $input['description'],
            $input['priority'] ?? 'medium',
            $input['assigned_to'] ?? null,
            $user['id']
        ]);
        
        $ticket_id = $this->pdo->lastInsertId();
        
        // جلب التذكرة المنشأة
        $stmt = $this->pdo->prepare("
            SELECT t.*, c.name as client_name 
            FROM tickets t
            LEFT JOIN clients c ON c.id = t.client_id
            WHERE t.id = ?
        ");
        $stmt->execute([$ticket_id]);
        $ticket = $stmt->fetch();
        
        $this->sendResponse($ticket, 201);
    }
    
    private function updateTicket($user, $ticket_id) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // التحقق من وجود التذكرة وصلاحية التعديل
        $stmt = $this->pdo->prepare("SELECT * FROM tickets WHERE id = ?");
        $stmt->execute([$ticket_id]);
        $ticket = $stmt->fetch();
        
        if (!$ticket) {
            $this->sendError(404, 'Ticket not found');
        }
        
        // فحص صلاحية التعديل
        if ($user['role'] === 'field' && $ticket['assigned_to'] !== $user['username']) {
            $this->sendError(403, 'Not authorized to update this ticket');
        }
        
        // تحديث التذكرة
        $update_fields = [];
        $params = [];
        
        if (isset($input['status'])) {
            $update_fields[] = "status = ?";
            $params[] = $input['status'];
            
            if ($input['status'] === 'resolved') {
                $update_fields[] = "resolved_at = datetime('now')";
            }
        }
        
        if (isset($input['engineer_note'])) {
            $update_fields[] = "engineer_note = ?";
            $params[] = $input['engineer_note'];
        }
        
        if (isset($input['resolution'])) {
            $update_fields[] = "resolution = ?";
            $params[] = $input['resolution'];
        }
        
        if (isset($input['assigned_to'])) {
            $update_fields[] = "assigned_to = ?";
            $params[] = $input['assigned_to'];
        }
        
        $update_fields[] = "updated_at = datetime('now')";
        $params[] = $ticket_id;
        
        if (!empty($update_fields)) {
            $sql = "UPDATE tickets SET " . implode(', ', $update_fields) . " WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
        }
        
        // جلب التذكرة المحدثة
        $stmt = $this->pdo->prepare("
            SELECT t.*, c.name as client_name 
            FROM tickets t
            LEFT JOIN clients c ON c.id = t.client_id
            WHERE t.id = ?
        ");
        $stmt->execute([$ticket_id]);
        $updated_ticket = $stmt->fetch();
        
        $this->sendResponse($updated_ticket);
    }
    
    private function getClients($user) {
        $stmt = $this->pdo->query("SELECT id, name, phone, email, address FROM clients WHERE is_active = 1 ORDER BY name");
        $clients = $stmt->fetchAll();
        $this->sendResponse($clients);
    }
    
    private function getAssets($user, $filters = []) {
        $where_conditions = [];
        $params = [];
        
        if (isset($filters['client_id']) && $filters['client_id']) {
            $where_conditions[] = "a.client_id = ?";
            $params[] = $filters['client_id'];
        }
        
        if (isset($filters['type']) && $filters['type']) {
            $where_conditions[] = "a.type = ?";
            $params[] = $filters['type'];
        }
        
        $where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);
        
        $sql = "
            SELECT a.*, c.name as client_name
            FROM assets a
            LEFT JOIN clients c ON c.id = a.client_id
            $where_clause
            ORDER BY a.created_at DESC
            LIMIT 100
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $assets = $stmt->fetchAll();
        
        $this->sendResponse($assets);
    }
    
    private function getKnowledge($filters = []) {
        $where_conditions = ["k.is_published = 1"];
        $params = [];
        
        if (isset($filters['category']) && $filters['category']) {
            $where_conditions[] = "k.category = ?";
            $params[] = $filters['category'];
        }
        
        if (isset($filters['search']) && $filters['search']) {
            $where_conditions[] = "k.title LIKE ? OR k.content LIKE ?";
            $search_term = '%' . $filters['search'] . '%';
            $params[] = $search_term;
            $params[] = $search_term;
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        
        $sql = "
            SELECT k.id, k.title, k.content, k.category, k.tags, k.author, k.view_count
            FROM knowledge k
            $where_clause
            ORDER BY k.created_at DESC
            LIMIT 50
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $articles = $stmt->fetchAll();
        
        $this->sendResponse($articles);
    }
    
    private function addNote($user) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['ticket_id']) || !isset($input['note'])) {
            $this->sendError(400, 'Ticket ID and note are required');
        }
        
        $stmt = $this->pdo->prepare("
            INSERT INTO notes (ticket_id, engineer, note, note_type, is_private, created_at)
            VALUES (?, ?, ?, ?, ?, datetime('now'))
        ");
        
        $stmt->execute([
            $input['ticket_id'],
            $user['username'],
            $input['note'],
            $input['note_type'] ?? 'general',
            isset($input['is_private']) ? (int)$input['is_private'] : 0
        ]);
        
        $note_id = $this->pdo->lastInsertId();
        
        $stmt = $this->pdo->prepare("SELECT * FROM notes WHERE id = ?");
        $stmt->execute([$note_id]);
        $note = $stmt->fetch();
        
        $this->sendResponse($note, 201);
    }
    
    private function getNotifications($user) {
        // إشعارات بسيطة (يمكن تطويرها لاحقاً)
        $notifications = [];
        
        // التذاكر المفتوحة المخصصة للمستخدم
        if ($user['role'] === 'field') {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as count 
                FROM tickets 
                WHERE assigned_to = ? AND status = 'open'
            ");
            $stmt->execute([$user['username']]);
            $open_tickets = $stmt->fetchColumn();
            
            if ($open_tickets > 0) {
                $notifications[] = [
                    'id' => 1,
                    'title' => 'تذاكر جديدة',
                    'message' => "لديك $open_tickets تذكرة مفتوحة تحتاج للمعالجة",
                    'type' => 'ticket',
                    'created_at' => date('Y-m-d H:i:s')
                ];
            }
        }
        
        $this->sendResponse($notifications);
    }
}

// تشغيل API
$api = new SupportOpsAPI();
$api->handleRequest();
?>