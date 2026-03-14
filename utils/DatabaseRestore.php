<?php
class DatabaseRestore {
    private $conn;
    private $dbName = "hospital_db"; // target DB

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function restoreFromFile($filePath) {
        if (!file_exists($filePath)) {
            return json_encode([
                "success" => false,
                "message" => "Backup file not found"
            ]);
        }

        // Read SQL file
        $sql = file_get_contents($filePath);

        // Split queries by semicolon
        $queries = array_filter(array_map('trim', explode(";", $sql)));

        // Disable FK checks
        $this->conn->query("SET FOREIGN_KEY_CHECKS=0");

        foreach ($queries as $query) {
            if (!empty($query)) {
                if (!$this->conn->query($query)) {
                    // Re-enable FK before returning
                    $this->conn->query("SET FOREIGN_KEY_CHECKS=1");
                    return json_encode([
                        "success" => false,
                        "message" => "Error executing query: " . $this->conn->error . " | Query: " . $query
                    ]);
                }
            }
        }

        // Re-enable FK checks
        $this->conn->query("SET FOREIGN_KEY_CHECKS=1");

        return json_encode([
            "success" => true,
            "message" => "Database structure and data restored successfully from " . basename($filePath)
        ]);
    }
}
?>
