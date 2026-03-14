<?php



require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AdminController {
    private $admin;
    private $jwtSecret;

    public function __construct($conn) {
        $this->admin = new Admin($conn);
        $this->jwtSecret = getenv('JWT_SECRET'); // Make sure .env is loaded
    }

    // ✅ Register
    public function register($data) {
        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            return Response::json(false, "All fields are required.");
        }

        $role = $data['role'] ?? 'admin'; // default to 'admin'
        $result = $this->admin->register($data['username'], $data['email'], $data['password'], $role);

        return $result
            ? Response::json(true, "Admin registered successfully.")
            : Response::json(false, "Registration failed.");
    }

    // ✅ Login with JWT
    public function login($data) {
        if (empty($data['email']) || empty($data['password'])) {
            return Response::json(false, "Email and password are required.");
        }

        $user = $this->admin->login($data['email']);

        if ($user && password_verify($data['password'], $user['password'])) {
            unset($user['password']); // Hide hashed password

            $payload = [
                "iss" => "http://localhost:8080",
                "aud" => "http://localhost:8080",
                "iat" => time(),
                "exp" => time() + 3600,
                "data" => [
                    "id" => $user['id'],
                    "username" => $user['username'],
                    "email" => $user['email'],
                    "role" => $user['role']
                ]
            ];

            $jwt = JWT::encode($payload, $this->jwtSecret, 'HS256');

            return Response::json(true, "Login successful.", [
                "user" => $user,
                "token" => $jwt
            ]);
        }

        return Response::json(false, "Invalid email or password.");
    }

    // ✅ Get Admin Profile using token
    public function getProfile($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));
            $adminId = $decoded->data->id;

            $user = $this->admin->getAdminById($adminId);
            return $user
                ? Response::json(true, "Profile fetched successfully.", $user)
                : Response::json(false, "Admin not found.");
        } catch (Exception $e) {
            return Response::json(false, "Invalid token: " . $e->getMessage());
        }
    }

    // ✅ Update Password using token
    public function updatePassword($token, $data) {
        if (empty($data['newPassword'])) {
            return Response::json(false, "New password is required.");
        }

        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));
            $adminId = $decoded->data->id;

            $admin = $this->admin->getAdminById($adminId);
            if (!$admin) {
                return Response::json(false, "Admin not found.");
            }

            $success = $this->admin->updatePasswordByEmail($admin['email'], $data['newPassword']);
            return $success
                ? Response::json(true, "Password updated successfully.")
                : Response::json(false, "Failed to update password.");
        } catch (Exception $e) {
            return Response::json(false, "Invalid token: " . $e->getMessage());
        }
    }

    // ✅ Verify token and return role
    public function verifyToken($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));
            return Response::json(true, "Token is valid.", $decoded->data);
        } catch (Exception $e) {
            return Response::json(false, "Invalid token: " . $e->getMessage());
        }
    }
}
?>
