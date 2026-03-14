<?php
class Database {
    private $host = "localhost";
    private $user = "root";
    private $pass = "";
    private $dbname = "hospital_db";
    public $conn;

    public function __construct() {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
        if ($this->conn->connect_error) {
            die(json_encode([
                "status" => false,
                "message" => "Database Connection Failed: " . $this->conn->connect_error
            ]));
        }

        // Create required tables
        $this->createAdminsTable();
        $this->createDoctorsTable();
        $this->createPatientsTable();
    }

    public function getConnection() {
        return $this->conn;
    }

    // Admin table
    private function createAdminsTable() {
        $query = "CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) DEFAULT 'admin',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";

        if (!$this->conn->query($query)) {
            die(json_encode([
                "status" => false,
                "message" => "Failed to create 'admins' table: " . $this->conn->error
            ]));
        }
    }

    // Doctors table
    private function createDoctorsTable() {
        $query = "CREATE TABLE IF NOT EXISTS doctors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            specialty VARCHAR(100) NOT NULL,
            contactNo VARCHAR(20) NOT NULL,
            fees DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";

        if (!$this->conn->query($query)) {
            die(json_encode([
                "status" => false,
                "message" => "Failed to create 'doctors' table: " . $this->conn->error
            ]));
        }
    }

    // Patients table with products JSON
    private function createPatientsTable() {
        $query = "CREATE TABLE IF NOT EXISTS patients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            firstName VARCHAR(100) NOT NULL,
            lastName VARCHAR(100) NOT NULL,
            cnic VARCHAR(20) NULL,
            bloodGroup VARCHAR(10) NULL,
            contactNo VARCHAR(20) NOT NULL,
            doctorId INT NOT NULL,
            products JSON NULL, -- JSON array: [{name, price}]
            total_amount DECIMAL(10,2) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (doctorId) REFERENCES doctors(id) ON DELETE CASCADE ON UPDATE CASCADE
        )";

        if (!$this->conn->query($query)) {
            die(json_encode([
                "status" => false,
                "message" => "Failed to create 'patients' table: " . $this->conn->error
            ]));
        }
    }
}
?>
