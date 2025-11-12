<?php
// backend/api/rides.php
header("Content-Type: application/json");

// CORS
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header("Vary: Origin");
header("Access-Control-Allow-Credentials: false");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config/supabase.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'POST':
        $action = $_GET['action'] ?? '';
        if ($action === 'create') {
            createRide($input);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Invalid action']);
        }
        break;

    case 'GET':
        $action = $_GET['action'] ?? '';
        if ($action === 'search') {
            searchRides();
        } elseif ($action === 'driver_rides') {
            $driver_id = $_GET['driver_id'] ?? '';
            getDriverRides($driver_id);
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

function createRide($data) {
    if (!isset($data['driver_id'], $data['start_location'], $data['end_location'], $data['departure_time'], $data['available_seats'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing required fields']);
        return;
    }

    $row = [
        'driver_id' => $data['driver_id'],
        'vehicle_id' => $data['vehicle_id'] ?? null,
        'start_location' => $data['start_location'],
        'end_location' => $data['end_location'],
        'departure_time' => $data['departure_time'],
        'available_seats' => (int)$data['available_seats'],
        'fare' => isset($data['fare']) ? (float)$data['fare'] : null,
        'created_at' => date('Y-m-d H:i:s')
    ];

    $res = supabaseRequest('POST', 'rides', $row);

    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed to create ride', 'error' => $res['error']]);
    } else {
        $ride = is_array($res) && count($res) ? $res[0] : $res;
        http_response_code(201);
        echo json_encode(['message' => 'Ride created successfully', 'ride' => $ride]);
    }
}

function searchRides() {
    $from = $_GET['from'] ?? '';
    $to = $_GET['to'] ?? '';
    $date = $_GET['date'] ?? '';

    $filters = [];
    if ($from) $filters[] = "start_location=ilike.*" . rawurlencode($from) . "*";
    if ($to) $filters[] = "end_location=ilike.*" . rawurlencode($to) . "*";
    if ($date) $filters[] = "departure_time=eq." . rawurlencode($date);

    // select all columns; you can customize to include user info using RPC or client-side join
    $query = 'rides?select=*';
    if (!empty($filters)) $query .= '&' . implode('&', $filters);
    $query .= '&available_seats=gt.0&order=departure_time.asc';

    $res = supabaseRequest('GET', $query);
    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Search failed', 'error' => $res['error']]);
    } else {
        echo json_encode(['rides' => $res]);
    }
}

function getDriverRides($driver_id) {
    if (!$driver_id) {
        http_response_code(400);
        echo json_encode(['message' => 'Driver ID required']);
        return;
    }

    $query = "rides?select=*&driver_id=eq." . rawurlencode($driver_id) . "&order=departure_time.desc";
    $res = supabaseRequest('GET', $query);
    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed', 'error' => $res['error']]);
    } else {
        echo json_encode(['rides' => $res]);
    }
}
