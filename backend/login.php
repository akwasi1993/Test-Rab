<?php
// backend/login.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/messageQueue.php'; // provides getPdo()

function json_response(array $data, int $status = 200): void {
  http_response_code($status);
  echo json_encode($data);
  exit;
}

function read_json_body(): array {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw ?? '', true);
  return is_array($data) ? $data : [];
}

$data = read_json_body();
$username = trim((string)($data['username'] ?? ''));
$password = (string)($data['password'] ?? '');

if ($username === '' || $password === '') {
  json_response(['success' => false, 'message' => 'Username and password are required.'], 400);
}

try {
  $pdo = getPdo();

  $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :u LIMIT 1');
  $stmt->execute([':u' => $username]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$user || !isset($user['password_hash'])) {
    // Avoid leaking whether username exists
    json_response(['success' => false, 'message' => 'Invalid credentials.'], 401);
  }

  if (!password_verify($password, (string)$user['password_hash'])) {
    json_response(['success' => false, 'message' => 'Invalid credentials.'], 401);
  }

  // Optional: start a session (not required by your current frontend)
  // session_start();
  // $_SESSION['user_id'] = $user['id'];
  // $_SESSION['username'] = $user['username'];

  json_response([
    'success' => true,
    'message' => 'Login successful.',
    'username' => $user['username']
  ]);
} catch (Throwable $e) {
  json_response(['success' => false, 'message' => 'Server error during login.'], 500);
}