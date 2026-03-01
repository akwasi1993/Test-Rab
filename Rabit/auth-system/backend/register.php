<?php
// backend/register.php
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
if (strlen($username) < 3) {
  json_response(['success' => false, 'message' => 'Username must be at least 3 characters.'], 400);
}
if (strlen($password) < 6) {
  json_response(['success' => false, 'message' => 'Password must be at least 6 characters.'], 400);
}

try {
  $pdo = getPdo();

  // Check if username exists
  $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
  $stmt->execute([':u' => $username]);
  if ($stmt->fetch()) {
    json_response(['success' => false, 'message' => 'Username already exists.'], 409);
  }

  $hash = password_hash($password, PASSWORD_DEFAULT);
  if ($hash === false) {
    json_response(['success' => false, 'message' => 'Failed to hash password.'], 500);
  }

  $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (:u, :h, NOW())');
  $stmt->execute([':u' => $username, ':h' => $hash]);

  json_response(['success' => true, 'message' => 'Registration successful. You can now log in.', 'username' => $username]);
} catch (Throwable $e) {
  json_response(['success' => false, 'message' => 'Server error during registration.'], 500);
}