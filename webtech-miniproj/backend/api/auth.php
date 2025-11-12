<?php
// backend/api/auth.php
// Lightweight auth endpoint (register + login) using supabaseRequest helper

// For debugging during development you can enable errors.
// Remove or comment these in production.
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");

// CORS (allow dev origin; tighten in production)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header("Vary: Origin");
header("Access-Control-Allow-Credentials: false");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/supabase.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'POST':
        $action = $_GET['action'] ?? '';
        if ($action === 'register') {
            register($input);
        } elseif ($action === 'login') {
            login($input);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Invalid action']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

// ---------------------------
// Register user
// ---------------------------
function register($data) {
    if (!is_array($data) || !isset($data['username'], $data['email'], $data['password'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing required fields']);
        return;
    }

    // Use null-coalescing to avoid "Undefined index" warnings
    $role = $data['role'] ?? 'passenger';
    $full_name = $data['full_name'] ?? '';
    $phone = $data['phone'] ?? null;

    $hashed = password_hash($data['password'], PASSWORD_DEFAULT);

    $payload = [
        'username' => $data['username'],
        'email' => $data['email'],
        'password_hash' => $hashed,
        'full_name' => $full_name,
        'phone' => $phone,
        'eco_score' => 0,
        'role' => $role,
        'created_at' => date('Y-m-d H:i:s')
    ];

    $res = supabaseRequest('POST', 'users', $payload);

    // supabaseRequest returns decoded JSON (assoc array) or string.
    if (is_array($res) && isset($res['error'])) {
        // helper returns ['error' => '...'] if curl failed
        http_response_code(500);
        echo json_encode(['message' => 'Registration failed', 'error' => $res['error']]);
        return;
    }

    // On SQL constraint error Supabase REST may return an object with "code" and "details".
    if (is_array($res) && isset($res['code'])) {
        // Duplicate key (23505) - provide friendly message
        if (strpos((string)$res['message'], 'duplicate key value') !== false || ($res['code'] == '23505')) {
            http_response_code(409); // conflict
            echo json_encode(['message' => 'Registration failed: duplicate entry', 'response' => $res]);
            return;
        }
        http_response_code(400);
        echo json_encode(['message' => 'Registration failed', 'response' => $res]);
        return;
    }

    // On success Supabase returns an array of created rows due to Prefer: return=representation
    if (is_array($res) && count($res) > 0) {
        $user = $res[0];
    } elseif (is_array($res)) {
        $user = $res;
    } else {
        $user = null;
    }

    if ($user) {
        // Don't leak password hash
        if (isset($user['password_hash'])) unset($user['password_hash']);
        http_response_code(201);
        echo json_encode(['message' => 'User registered', 'user' => $user]);
    } else {
        // fallback
        http_response_code(500);
        echo json_encode(['message' => 'Registration failed', 'response' => $res]);
    }
}

// ---------------------------
// Login user
// ---------------------------
function login($data) {
    if (!is_array($data) || !isset($data['username'], $data['password'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Username and password required']);
        return;
    }

    $username = $data['username'];

    // Query Supabase for user by username or email
    // Note: urlencode username for safety
    $filter = 'or=(username.eq.' . rawurlencode($username) . ',email.eq.' . rawurlencode($username) . ')';
    $res = supabaseRequest('GET', "users?${filter}&select=*");

    if (is_array($res) && isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Login failed', 'error' => $res['error']]);
        return;
    }

    if (empty($res) || !is_array($res)) {
        http_response_code(401);
        echo json_encode(['message' => 'User not found']);
        return;
    }

    $user = $res[0];

    if (!isset($user['password_hash'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Password field missing on user']);
        return;
    }

    if (password_verify($data['password'], $user['password_hash'])) {
        unset($user['password_hash']);
        echo json_encode(['message' => 'Login successful', 'user' => $user]);
    } else {
        http_response_code(401);
        echo json_encode(['message' => 'Invalid credentials']);
    }
}
