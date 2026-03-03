<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bauet_recruitment');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

// ---- Auth via token (stored in DB) ----
// Returns ['role'=>'admin'|'applicant', 'id'=>..., 'name'=>...] or null
function getAuthUser(): ?array {
    $token = $_COOKIE['auth_token'] ?? $_POST['auth_token'] ?? $_GET['auth_token'] ?? '';
    if (empty($token)) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM auth_tokens WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    if (!$row) return null;
    
    return [
        'role' => $row['role'],
        'id'   => (int)$row['user_id'],
        'name' => $row['user_name'],
    ];
}

function requireAdmin(): array {
    $user = getAuthUser();
    if (!$user || $user['role'] !== 'admin') {
        jsonResponse(false, 'Unauthorized. Please login as admin.');
    }
    return $user;
}

function requireApplicant(): array {
    $user = getAuthUser();
    if (!$user || $user['role'] !== 'applicant') {
        jsonResponse(false, 'Please login first.');
    }
    return $user;
}
