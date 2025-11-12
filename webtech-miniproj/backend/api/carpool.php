<?php
// backend/api/carpool.php
header("Content-Type: application/json");

// CORS
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header("Vary: Origin");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config/supabase.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'POST':
        $action = $_GET['action'] ?? '';
        if ($action === 'create') createCarpool($input);
        else { http_response_code(400); echo json_encode(['message' => 'Invalid action']); }
        break;
    case 'GET':
        $action = $_GET['action'] ?? '';
        if ($action === 'search') searchCarpools();
        elseif ($action === 'user_carpools') getUserCarpools($_GET['user_id'] ?? '');
        else { http_response_code(400); echo json_encode(['message' => 'Invalid action']); }
        break;
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

function createCarpool($data) {
    if (!isset($data['driver_id'], $data['from_location'], $data['to_location'], $data['departure_date'], $data['departure_time'], $data['available_seats'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing required fields']);
        return;
    }

    $row = [
        'driver_id' => $data['driver_id'],
        'from_location' => $data['from_location'],
        'to_location' => $data['to_location'],
        'departure_date' => $data['departure_date'],
        'departure_time' => $data['departure_time'],
        'available_seats' => (int)$data['available_seats'],
        'created_at' => date('Y-m-d H:i:s')
    ];

    $res = supabaseRequest('POST', 'carpools', $row);
    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed', 'error' => $res['error']]);
    } else {
        $carpool = is_array($res) && count($res) ? $res[0] : $res;
        http_response_code(201);
        echo json_encode(['message' => 'Carpool created', 'carpool' => $carpool]);
    }
}

function searchCarpools() {
    $from = $_GET['from'] ?? '';
    $to = $_GET['to'] ?? '';
    $date = $_GET['date'] ?? '';

    $query = 'carpools?select=*';
    if ($from) $query .= '&from_location=ilike.*' . rawurlencode($from) . '*';
    if ($to) $query .= '&to_location=ilike.*' . rawurlencode($to) . '*';
    if ($date) $query .= '&departure_date=eq.' . rawurlencode($date);

    $res = supabaseRequest('GET', $query);
    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Search failed', 'error' => $res['error']]);
    } else {
        echo json_encode(['carpools' => $res]);
    }
}

function getUserCarpools($user_id) {
    if (!$user_id) { http_response_code(400); echo json_encode(['message' => 'User ID required']); return; }
    $res = supabaseRequest('GET', 'carpools?select=*&driver_id=eq.' . rawurlencode($user_id));
    echo json_encode($res);
}
