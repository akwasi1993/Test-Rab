<?php
// worker/db.php
declare(strict_types=1);

function getPdo(): PDO
{
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $db   = getenv('DB_NAME') ?: 'auth_db';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';

    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";

    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function registerUser(string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['success' => false, 'message' => 'Username and password are required.'];
    }
    if (strlen($username) < 3) {
        return ['success' => false, 'message' => 'Username must be at least 3 characters.'];
    }
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'Password must be at least 6 characters.'];
    }

    $pdo = getPdo();

    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Username already exists.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        return ['success' => false, 'message' => 'Failed to hash password.'];
    }

    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:u, :h)');
    $stmt->execute([':u' => $username, ':h' => $hash]);

    return ['success' => true, 'message' => 'Registration successful. You can now log in.', 'username' => $username];
}

function loginUser(string $username, string $password): array
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['success' => false, 'message' => 'Username and password are required.'];
    }

    $pdo = getPdo();

    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Invalid credentials.'];
    }

    if (!password_verify($password, (string)$user['password_hash'])) {
        return ['success' => false, 'message' => 'Invalid credentials.'];
    }

    return ['success' => true, 'message' => 'Login successful.', 'username' => $user['username']];
}