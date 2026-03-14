<?php
class Doctors {
    private $conn;
    private $table = "doctors";

    public function __construct($db) {
        $this->conn = $db;
    }

    // ✅ Check if doctor already exists by name (case-insensitive)
    public function doctorExists($name, $excludeId = null) {
        $sql = "SELECT id FROM $this->table WHERE LOWER(name) = LOWER(?)";
        if ($excludeId) {
            $sql .= " AND id != ?";
        }

        $stmt = $this->conn->prepare($sql);
        if ($excludeId) {
            $stmt->bind_param("si", $name, $excludeId);
        } else {
            $stmt->bind_param("s", $name);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    // ✅ Create Doctor (prevents duplicate names)
  public function createDoctor($name, $specialty, $contactNo, $fees) {
    if ($this->doctorExists($name)) {
        return [
            "success" => false,
            "message" => "Doctor with this name already exists."
        ];
    }

    $sql = "INSERT INTO $this->table (name, specialty, contactNo, fees) VALUES (?,?,?,?)";
    $stmt = $this->conn->prepare($sql);

    // Use null-safe values (MySQL will accept null)
    $stmt->bind_param("sssd",
        $name,
        $specialty,
        $contactNo,
        $fees
    );

    if ($stmt->execute()) {
        return [
            "success" => true,
            "message" => "Doctor added successfully.",
            "doctor_id" => $stmt->insert_id
        ];
    }

    return [
        "success" => false,
        "message" => "Failed to add doctor."
    ];
}


    // ✅ Get all Doctors
    public function getAllDoctors() {
        $sql = "SELECT * FROM $this->table ORDER BY id DESC";
        $result = $this->conn->query($sql);
        $doctors = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $doctors[] = $row;
            }
        }
        return $doctors;
    }

    // ✅ Get single Doctor
    public function getDoctorById($id) {
        $sql = "SELECT * FROM $this->table WHERE id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ✅ Update Doctor (prevents duplicate name)
    public function updateDoctor($data) {
        if ($this->doctorExists($data['name'], $data['id'])) {
            return [
                "success" => false,
                "message" => "Another doctor already exists with this name."
            ];
        }

        $sql = "UPDATE $this->table SET name=?, specialty=?, contactNo=?, fees=? WHERE id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssdi", $data['name'], $data['specialty'], $data['contactNo'], $data['fees'], $data['id']);

        if ($stmt->execute()) {
            return [
                "success" => true,
                "message" => "Doctor updated successfully."
            ];
        }

        return [
            "success" => false,
            "message" => "Failed to update doctor."
        ];
    }

    // ✅ Delete Doctor
    public function deleteDoctor($id) {
        $sql = "DELETE FROM $this->table WHERE id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
?>
