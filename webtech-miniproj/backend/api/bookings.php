<?php
// backend/api/bookings.php
header("Content-Type: application/json");

// CORS
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header("Vary: Origin");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config/supabase.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'POST':
        createBooking($input);
        break;
    case 'GET':
        getBookings();
        break;
    case 'DELETE':
        $id = $_GET['id'] ?? '';
        if (!$id) { http_response_code(400); echo json_encode(['message' => 'Missing booking ID']); return; }
        deleteBooking($id);
        break;
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Method not allowed']);
        break;
}

function createBooking($data) {
    if (!isset($data['ride_id'], $data['user_id'], $data['seats_booked'])) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing required fields']);
        return;
    }

    $row = [
        'ride_id' => $data['ride_id'],
        'passenger_id' => $data['user_id'],
        'seats_booked' => (int)$data['seats_booked'],
        'status' => 'pending',
        'booked_at' => date('Y-m-d H:i:s')
    ];

    $res = supabaseRequest('POST', 'bookings', $row);
    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed to create booking', 'error' => $res['error']]);
    } else {
        $booking = is_array($res) && count($res) ? $res[0] : $res;
        http_response_code(201);
        echo json_encode(['message' => 'Booking created', 'booking' => $booking]);
    }
}

function getBookings() {
    $query = 'bookings?select=*';
    if (isset($_GET['user_id'])) $query .= '&passenger_id=eq.' . rawurlencode($_GET['user_id']);
    $res = supabaseRequest('GET', $query);
    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed', 'error' => $res['error']]);
    } else {
        echo json_encode(['bookings' => $res]);
    }
}

function deleteBooking($id) {
    $res = supabaseRequest('DELETE', 'bookings?id=eq.' . rawurlencode($id));
    if (isset($res['error'])) {
        http_response_code(500);
        echo json_encode(['message' => 'Delete failed', 'error' => $res['error']]);
    } else {
        // Supabase returns integer count when ?select=count is used, but for delete the response may be empty; respond success anyway
        echo json_encode(['message' => 'Booking deleted']);
    }
}
