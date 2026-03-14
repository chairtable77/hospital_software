<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/AdminControllers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

$database = new Database();
$conn = $database->getConnection();

$request = $_GET['request'] ?? '';
$data = json_decode(file_get_contents("php://input"), true);
$headers = getallheaders();

$adminController = new AdminController($conn);
function extractTokenFromHeader($headers) {
    $authHeader = $headers['Authorization'] ?? '';
    if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        return $matches[1]; // Clean token
    }
    return '';
}


switch ($request) {
    case 'admin-register':
        $adminController->register($data);
        break;

    case 'admin-login':
        $adminController->login($data);
        break;

   case 'admin-profile':
    $token = extractTokenFromHeader($headers);
    $adminController->getProfile($token);
    break;

    case 'admin-update-password':
        $token = $headers['Authorization'] ?? '';
        $adminController->updatePassword($token, $data);
        break;

    case 'admin-verify-token':
        $token = $headers['Authorization'] ?? '';
        $adminController->verifyToken($token);
        break;

    default:
        echo json_encode(["status" => false, "message" => "Invalid endpoint"]);
}
