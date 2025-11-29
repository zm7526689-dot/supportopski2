<?php
// api/engineers.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';
requireRole(['admin']); // only admin

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if($action=='list'){
  // جلب اسم المستخدم والدور وتاريخ الإنشاء لعرض معلومات كاملة
  $stmt = $pdo->prepare("SELECT username, role, created_at FROM users WHERE role='field' OR role='support' ORDER BY username");
  $stmt->execute();
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
  exit;
}

if($action=='add'){
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $role = $_POST['role'] ?? 'field';
  if(!$username || !$password) { echo json_encode(['error'=>'بيانات ناقصة']); exit; }
  // check existing
  $stmt = $pdo->prepare("SELECT id FROM users WHERE username=?");
  $stmt->execute([$username]);
  if($stmt->fetch()) { echo json_encode(['error'=>'اسم المستخدم مستخدم']); exit; }
  $hash = hash('sha256', $password);
  $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, created_at) VALUES (?, ?, ?, datetime('now'))");
  $stmt->execute([$username, $hash, $role]);
  echo json_encode(['success'=>true]);
  exit;
}

if($action=='delete'){
  $username = $_GET['username'] ?? '';
  if(!$username){ echo json_encode(['error'=>'username required']); exit; }
  $stmt = $pdo->prepare("DELETE FROM users WHERE username=?");
  $stmt->execute([$username]);
  echo json_encode(['success'=>true]);
  exit;
}

echo json_encode(['error'=>'invalid action']);