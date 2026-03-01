<?php
// backend/messageQueue.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function json_response(array $data, int $status = 200): void {
  http_response_code($status);
  echo json_encode($data);
  exit;
}

/**
 * DB Connection
 * Uses environment variables if available, otherwise uses safe defaults.
 * Set these in Apache env or in a .env loader if you add one later:
 * DB_HOST, DB_NAME, DB_USER, DB_PASS
 */
function getPdo(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;

  $host = getenv('DB_HOST') ?: '127.0.0.1';
  $db   = getenv('DB_NAME') ?: 'auth_db';
  $user = getenv('DB_USER') ?: 'root';
  $pass = getenv('DB_PASS') ?: '';

  $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
  $pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
  return $pdo;
}

function read_json_body(): array {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw ?? '', true);
  return is_array($data) ? $data : [];
}

/**
 * Stores a message in the database (DB-backed queue).
 */
function sendMessage(string $from, string $to, string $message): array {
  $from = trim($from);
  $to = trim($to);
  $message = trim($message);

  if ($from === '' || $to === '' || $message === '') {
    return ['success' => false, 'message' => 'from, to, and message are required.'];
  }
  if (strlen($message) > 2000) {
    return ['success' => false, 'message' => 'Message too long (max 2000 chars).'];
  }

  $pdo = getPdo();

  // Optional: ensure users exist
  $u = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
  $u->execute([':u' => $from]);
  if (!$u->fetch()) return ['success' => false, 'message' => "Sender user does not exist: {$from}"];

  $u->execute([':u' => $to]);
  if (!$u->fetch()) return ['success' => false, 'message' => "Recipient user does not exist: {$to}"];

  $stmt = $pdo->prepare(
    'INSERT INTO messages (sender, recipient, body, delivered, created_at)
     VALUES (:s, :r, :b, 0, NOW())'
  );
  $stmt->execute([':s' => $from, ':r' => $to, ':b' => $message]);

  // If you later want RabbitMQ publish, you can add it here.

  return ['success' => true, 'message' => 'Message queued successfully.'];
}

/**
 * Retrieves queued (undelivered) messages for a user and marks them delivered.
 */
function fetchMessages(string $username, int $limit = 50): array {
  $username = trim($username);
  if ($username === '') {
    return ['success' => false, 'message' => 'username is required.'];
  }
  $limit = max(1, min(200, $limit));

  $pdo = getPdo();

  // Fetch undelivered messages
  $stmt = $pdo->prepare(
    'SELECT id, sender, recipient, body, created_at
     FROM messages
     WHERE recipient = :u AND delivered = 0
     ORDER BY id ASC
     LIMIT ' . (int)$limit
  );
  $stmt->execute([':u' => $username]);
  $rows = $stmt->fetchAll();

  // Mark delivered
  if (count($rows) > 0) {
    $ids = array_column($rows, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $upd = $pdo->prepare("UPDATE messages SET delivered = 1, delivered_at = NOW() WHERE id IN ($in)");
    $upd->execute($ids);
  }

  return ['success' => true, 'messages' => $rows];
}

/**
 * API ROUTER
 * - POST JSON: { action: "send", from, to, message }
 * - GET: messageQueue.php?action=fetch&username=...&limit=50
 *
 * Note: login.php/register.php include this file; those requests should not trigger routing.
 * We only route when this file is called directly.
 */
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
  try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'POST') {
      $data = read_json_body();
      $action = (string)($data['action'] ?? '');

      if ($action === 'send') {
        $from = (string)($data['from'] ?? '');
        $to = (string)($data['to'] ?? '');
        $message = (string)($data['message'] ?? '');
        $result = sendMessage($from, $to, $message);
        json_response($result, $result['success'] ? 200 : 400);
      }

      json_response(['success' => false, 'message' => 'Unknown action. Use action="send".'], 400);
    }

    // GET
    $action = (string)($_GET['action'] ?? '');
    if ($action === 'fetch') {
      $username = (string)($_GET['username'] ?? '');
      $limit = (int)($_GET['limit'] ?? 50);
      $result = fetchMessages($username, $limit);
      json_response($result, $result['success'] ? 200 : 400);
    }

    json_response(['success' => false, 'message' => 'Use ?action=fetch or POST action=send.'], 400);
  } catch (Throwable $e) {
    json_response(['success' => false, 'message' => 'Server error in messageQueue.'], 500);
  }
}