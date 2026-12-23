<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$allowedOrigins = [
   'http://localhost',
    'http://127.0.0.1',
    'http://localhost:5500',
    'http://127.0.0.1:5500',
    'http://localhost:5501',
    'http://127.0.0.1:5501',
];
$configuredOrigins = getenv('VISIT_ETHIOPIA_ALLOWED_ORIGINS');
if ($configuredOrigins) {
    $allowedOrigins = array_filter(array_map('trim', explode(',', $configuredOrigins)));
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    if (!in_array($origin, $allowedOrigins, true)) {
        http_response_code(403);
        echo json_encode(['error' => 'Origin is not allowed.']);
        exit;
    }
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST, OPTIONS');
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$input = $_POST;
if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($decoded)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request body.']);
        exit;
    }
    $input = $decoded;
}

$visitorName = trim((string) ($input['visitor_name'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));
$phone = trim((string) ($input['phone'] ?? ''));
$message = trim((string) ($input['message'] ?? ''));
$adventureId = filter_var($input['adventure_id'] ?? null, FILTER_VALIDATE_INT);
$guests = filter_var($input['guests'] ?? null, FILTER_VALIDATE_INT);
$visitDate = trim((string) ($input['visit_date'] ?? ''));
$honeypot = trim((string) ($input['website'] ?? ''));

if ($honeypot !== '') {
    http_response_code(400);
    echo json_encode(['error' => 'Booking could not be submitted.']);
    exit;
}

$date = DateTimeImmutable::createFromFormat('!Y-m-d', $visitDate);
$dateIsValid = $date !== false && $date->format('Y-m-d') === $visitDate;
$today = new DateTimeImmutable('today');

if (
    $visitorName === ''
    || strlen($visitorName) > 120
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 254
    || strlen($phone) > 40
    || strlen($message) > 1000
    || $adventureId === false
    || $adventureId < 1
    || $guests === false
    || $guests < 1
    || $guests > 20
    || !$dateIsValid
    || $date < $today
) {
    http_response_code(422);
    echo json_encode(['error' => 'Check the booking details and choose a valid upcoming date.']);
    exit;
}

try {
    $adventureCheck = $pdo->prepare(
        'SELECT id FROM adventures WHERE id = :id AND is_active = 1'
    );
    $adventureCheck->execute(['id' => $adventureId]);
    if (!$adventureCheck->fetch()) {
        http_response_code(422);
        echo json_encode(['error' => 'That adventure is no longer available.']);
        exit;
    }

    $statement = $pdo->prepare(
        'INSERT INTO bookings
          (adventure_id, visitor_name, email, phone, visit_date, guests, message)
         VALUES
          (:adventure_id, :visitor_name, :email, :phone, :visit_date, :guests, :message)'
    );
    $statement->execute([
        'adventure_id' => $adventureId,
        'visitor_name' => $visitorName,
        'email' => $email,
        'phone' => $phone,
        'visit_date' => $visitDate,
        'guests' => $guests,
        'message' => $message,
    ]);

    http_response_code(201);
    echo json_encode([
        'message' => 'Your booking request has been received. The Visit Ethiopia team will confirm it.',
        'booking_id' => (int) $pdo->lastInsertId(),
    ]);
} catch (Throwable $exception) {
    error_log($exception->__toString());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to submit your booking right now. Please try again later.']);
}
