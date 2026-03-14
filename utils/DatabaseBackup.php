<?php
class DatabaseBackup {
    private $conn;
    private $dbName = "hospital_db"; 

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function createBackup() {
        try {
            $tables = [];
            $result = $this->conn->query("SHOW TABLES");
            if (!$result) {
                throw new Exception("Failed to get tables: " . $this->conn->error);
            }
            
            while ($row = $result->fetch_row()) {
                $tables[] = $row[0];
            }

            $backupSql = "-- Database Backup: {$this->dbName}\n";
            $backupSql .= "-- Generated on " . date("Y-m-d H:i:s") . "\n\n";
            $backupSql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                // Drop table if exists
                $backupSql .= "DROP TABLE IF EXISTS `$table`;\n";

                // Table structure
                $createTableResult = $this->conn->query("SHOW CREATE TABLE `$table`");
                if ($createTableResult && $createTableRow = $createTableResult->fetch_assoc()) {
                    $backupSql .= $createTableRow['Create Table'] . ";\n\n";
                } else {
                    $backupSql .= "-- Failed to get structure for table: $table\n\n";
                }

                // Table data
                $dataResult = $this->conn->query("SELECT * FROM `$table`");
                if ($dataResult && $dataResult->num_rows > 0) {
                    $numFields = $dataResult->field_count;

                    while ($row = $dataResult->fetch_row()) {
                        $backupSql .= "INSERT INTO `$table` VALUES(";
                        for ($j = 0; $j < $numFields; $j++) {
                            if (isset($row[$j]) && $row[$j] !== null) {
                                $escapedValue = $this->conn->real_escape_string($row[$j]);
                                $backupSql .= "'" . $escapedValue . "'";
                            } else {
                                $backupSql .= "NULL";
                            }
                            if ($j < ($numFields - 1)) $backupSql .= ",";
                        }
                        $backupSql .= ");\n";
                    }
                    $backupSql .= "\n";
                } else {
                    $backupSql .= "-- No data in table: $table\n\n";
                }
            }

            $backupSql .= "SET FOREIGN_KEY_CHECKS=1;\n";

            // Set headers for file download
            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="hospital_backup_' . date('Y-m-d_H-i-s') . '.sql"');
            header('Content-Length: ' . strlen($backupSql));
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Output the SQL content directly
            echo $backupSql;
            exit;

        } catch (Exception $e) {
            // Return error as JSON if something fails
            header('Content-Type: application/json');
            echo json_encode([
                "success" => false,
                "message" => "Backup failed: " . $e->getMessage()
            ]);
            exit;
        }
    }
}
?>