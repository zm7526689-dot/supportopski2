<?php
// search.php - ãÍÑß ÇáÈÍË ÇáãÊÞÏã
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php'; // <--- Êã ÇáÅÖÇÝÉ

requireLogin();

$pdo = getDatabaseConnection();
$query = trim($_GET['q'] ?? ''); // ÊäÙíÝ ÇáãÏÎá
$type = $_GET['type'] ?? 'all';

$results = [
    'clients' => [],
    'assets' => [],
    'tickets' => [],
    'knowledge' => []
];

if (!empty($query)) {
    // 1. ÈÍË ÇáÚãáÇÁ
    $clientStmt = $pdo->prepare("SELECT * FROM clients WHERE name LIKE ? OR phone LIKE ? OR email LIKE ?");
    $searchTerm = "%$query%";
    $clientStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results['clients'] = $clientStmt->fetchAll();

    // 2. ÈÍË ÇáÃÕæá
    $assetStmt = $pdo->prepare("SELECT a.*, c.name as client_name FROM assets a LEFT JOIN clients c ON a.client_id = c.id WHERE a.brand LIKE ? OR a.model LIKE ? OR a.serial_number LIKE ?");
    $assetStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results['assets'] = $assetStmt->fetchAll();

    // 3. ÈÍË ÇáÊÐÇßÑ
    $ticketStmt = $pdo->prepare("SELECT t.*, c.name as client_name FROM tickets t LEFT JOIN clients c ON t.client_id = c.id WHERE t.subject LIKE ? OR t.description LIKE ? OR t.ticket_number LIKE ?");
    $ticketStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results['tickets'] = $ticketStmt->fetchAll();

    // 4. ÈÍË ÇáãÚÑÝÉ
    $knowledgeStmt = $pdo->prepare("SELECT * FROM knowledge_base WHERE title LIKE ? OR content LIKE ?");
    $knowledgeStmt->execute([$searchTerm, $searchTerm]);
    $results['knowledge'] = $knowledgeStmt->fetchAll();
}

$pageTitle = "äÊÇÆÌ ÇáÈÍË: " . htmlspecialchars($query);
include __DIR__ . '/includes/header.php';
?>

<?php include __DIR__ . '/includes/footer.php'; ?>