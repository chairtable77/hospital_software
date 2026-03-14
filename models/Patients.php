<?php
class Patients {
    private $conn;
    private $table = "patients";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Register Patient with products JSON
public function registerPatient($firstName, $lastName, $cnic = null, $bloodGroup = null, $contactNo = null, $doctorId, $products = []) {
    $totalAmount = 0;
    
    // Get doctor fees from doctors table
    $doctorFees = $this->getDoctorFees($doctorId);
    $totalAmount += $doctorFees;
    
    // Calculate products total (price * quantity)
    foreach ($products as $product) {
        $quantity = $product['quantity'] ?? 1;
        $price = $product['price'] ?? 0;
        $totalAmount += $price * $quantity;
    }

    $productsJson = json_encode($products);

    $sql = "INSERT INTO $this->table 
            (firstName, lastName, cnic, bloodGroup, contactNo, doctorId, products, total_amount) 
            VALUES (?,?,?,?,?,?,?,?)";
    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param("sssssssd", $firstName, $lastName, $cnic, $bloodGroup, $contactNo, $doctorId, $productsJson, $totalAmount);

    if ($stmt->execute()) {
        $patientId = $this->conn->insert_id;
        return $this->getPatientById($patientId);
    }
    return false;
}

// Method to get doctor fees from doctors table
private function getDoctorFees($doctorId) {
    $sql = "SELECT fees FROM doctors WHERE id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param("i", $doctorId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['fees'] ?? 0;
    }
    return 0; // Default fee if doctor not found
}

    // Get all patients with doctor info
    public function getAllPatients() {
        $sql = "SELECT p.*, 
                       d.name as doctorName, 
                       d.specialty as doctorSpecialty, 
                       d.contactNo as doctorContact, 
                       d.fees as doctorFees
                FROM $this->table p
                JOIN doctors d ON p.doctorId = d.id
                ORDER BY p.id DESC";

        $result = $this->conn->query($sql);
        $patients = [];

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $row['products'] = json_decode($row['products'], true) ?? [];
                $patients[] = $row;
            }
        }
        return $patients;
    }

    // Get single patient
    public function getPatientById($id) {
        $sql = "SELECT p.*, 
                       d.name as doctorName, 
                       d.specialty as doctorSpecialty, 
                       d.contactNo as doctorContact, 
                       d.fees as doctorFees
                FROM $this->table p
                JOIN doctors d ON p.doctorId = d.id
                WHERE p.id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $patient = $result->fetch_assoc();

        if ($patient) {
            $patient['products'] = json_decode($patient['products'], true) ?? [];
        }

        return $patient;
    }

    // Update patient (including products)
    public function updatePatient($data) {
        $totalAmount = 0;
        $productsJson = null;

        if (isset($data['products']) && is_array($data['products'])) {
            foreach ($data['products'] as $product) {
                $totalAmount += $product['price'];
            }
            $productsJson = json_encode($data['products']);
        } else {
            // Keep existing
            $currentPatient = $this->getPatientById($data['id']);
            $productsJson = json_encode($currentPatient['products']);
            $totalAmount = $currentPatient['total_amount'];
        }

        $sql = "UPDATE $this->table 
                SET firstName=?, lastName=?, cnic=?, bloodGroup=?, contactNo=?, doctorId=?, products=?, total_amount=? 
                WHERE id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssssssdi",
            $data['firstName'], $data['lastName'], $data['cnic'],
            $data['bloodGroup'], $data['contactNo'], $data['doctorId'],
            $productsJson, $totalAmount, $data['id']
        );

        if ($stmt->execute()) {
            return $this->getPatientById($data['id']);
        }
        return false;
    }

    // Delete patient
    public function deletePatient($id) {
        $sql = "DELETE FROM $this->table WHERE id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }



     public function getDailySales($date = null) {
        if ($date === null) {
            $date = date('Y-m-d');
        }

        $sql = "SELECT 
                    DATE(created_at) as sale_date,
                    COUNT(*) as total_patients,
                    SUM(total_amount) as total_sales,
                    AVG(total_amount) as average_sale
                FROM $this->table 
                WHERE DATE(created_at) = ?
                GROUP BY DATE(created_at)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }

    // Get monthly sales amount
    public function getMonthlySales($year = null, $month = null) {
        if ($year === null) {
            $year = date('Y');
        }
        if ($month === null) {
            $month = date('m');
        }

        $sql = "SELECT 
                    YEAR(created_at) as sale_year,
                    MONTH(created_at) as sale_month,
                    COUNT(*) as total_patients,
                    SUM(total_amount) as total_sales,
                    AVG(total_amount) as average_sale,
                    MIN(total_amount) as min_sale,
                    MAX(total_amount) as max_sale
                FROM $this->table 
                WHERE YEAR(created_at) = ? AND MONTH(created_at) = ?
                GROUP BY YEAR(created_at), MONTH(created_at)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $year, $month);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }

    // Get sales summary with date range (more flexible)
    public function getSalesSummary($startDate = null, $endDate = null) {
        if ($startDate === null) {
            $startDate = date('Y-m-01'); // First day of current month
        }
        if ($endDate === null) {
            $endDate = date('Y-m-t'); // Last day of current month
        }

        $sql = "SELECT 
                    COUNT(*) as total_patients,
                    SUM(total_amount) as total_sales,
                    AVG(total_amount) as average_sale,
                    MIN(total_amount) as min_sale,
                    MAX(total_amount) as max_sale,
                    DATE(MIN(created_at)) as period_start,
                    DATE(MAX(created_at)) as period_end
                FROM $this->table 
                WHERE DATE(created_at) BETWEEN ? AND ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }

    // Get daily sales breakdown (day by day)
    public function getDailySalesBreakdown($startDate = null, $endDate = null) {
        if ($startDate === null) {
            $startDate = date('Y-m-01');
        }
        if ($endDate === null) {
            $endDate = date('Y-m-d');
        }

        $sql = "SELECT 
                    DATE(created_at) as sale_date,
                    COUNT(*) as total_patients,
                    SUM(total_amount) as total_sales,
                    AVG(total_amount) as average_sale
                FROM $this->table 
                WHERE DATE(created_at) BETWEEN ? AND ?
                GROUP BY DATE(created_at)
                ORDER BY sale_date DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $sales = [];
        while ($row = $result->fetch_assoc()) {
            $sales[] = $row;
        }
        return $sales;
    }


// All Patients (Doctor-wise)
public function getDoctorPatients($doctorId) {
    $sql = "SELECT 
                d.id AS doctor_id,
                d.name AS doctor_name,
                d.specialty AS doctor_specialty,
                d.contactNo AS doctor_contact,
                d.fees AS doctor_fees,
                p.id AS patient_id,
                p.firstName,
                p.lastName,
                p.cnic
            FROM patients p
            JOIN doctors d ON p.doctorId = d.id
            WHERE p.doctorId = ?
              AND DATE(p.created_at) = CURDATE()
            ORDER BY p.created_at DESC";

    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param('i', $doctorId);
    $stmt->execute();
    $result = $stmt->get_result();

    $patients = [];
    $doctorInfo = null;

    while ($row = $result->fetch_assoc()) {
        if (!$doctorInfo) {
            $doctorInfo = [
                'id' => $row['doctor_id'],
                'name' => $row['doctor_name'],
                'specialty' => $row['doctor_specialty'],
                'contactNo' => $row['doctor_contact'],
                'fees' => $row['doctor_fees'],
            ];
        }

        $patients[] = [
            'name' => trim($row['firstName'] . ' ' . $row['lastName']),
            'cnic' => $row['cnic']
        ];
    }

    $totalPatients = count($patients);
    $totalAmount = $doctorInfo ? ($totalPatients * $doctorInfo['fees']) : 0;

    return $doctorInfo
        ? [
            'doctor' => $doctorInfo,
            'total_patients' => $totalPatients,
            'total_amount' => $totalAmount,
            'patients' => $patients
        ]
        : null;
}




// Monthly Patients
public function getMonthlyDoctorPatients($doctorId, $year = null, $month = null) {
    if ($year === null) $year = date('Y');
    if ($month === null) $month = date('m');

    $sql = "SELECT 
                d.id AS doctor_id,
                d.name AS doctor_name,
                d.specialty,
                d.contactNo,
                d.fees,
                p.firstName,
                p.lastName,
                p.cnic
            FROM patients p
            JOIN doctors d ON p.doctorId = d.id
            WHERE p.doctorId = ?
              AND YEAR(p.created_at) = ?
              AND MONTH(p.created_at) = ?
            ORDER BY p.created_at DESC";

    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param('iii', $doctorId, $year, $month);
    $stmt->execute();
    $result = $stmt->get_result();

    $patients = [];
    $doctorInfo = null;

    while ($row = $result->fetch_assoc()) {
        if (!$doctorInfo) {
            $doctorInfo = [
                'id' => $row['doctor_id'],
                'name' => $row['doctor_name'],
                'specialty' => $row['specialty'],
                'contactNo' => $row['contactNo'],
                'fees' => $row['fees'],
            ];
        }

        $patients[] = [
            'name' => trim($row['firstName'] . ' ' . $row['lastName']),
            'cnic' => $row['cnic']
        ];
    }

    $totalPatients = count($patients);
    $totalAmount = $doctorInfo ? ($totalPatients * $doctorInfo['fees']) : 0;

    return $doctorInfo
        ? [
            'doctor' => $doctorInfo,
            'total_patients' => $totalPatients,
            'total_amount' => $totalAmount,
            'patients' => $patients
        ]
        : null;
}



// Custom Date Range
public function getDoctorPatientsByDateRange($doctorId, $startDate, $endDate) {
    $sql = "SELECT 
                d.id AS doctor_id,
                d.name AS doctor_name,
                d.specialty,
                d.contactNo,
                d.fees,
                p.firstName,
                p.lastName,
                p.cnic
            FROM patients p
            JOIN doctors d ON p.doctorId = d.id
            WHERE p.doctorId = ?
              AND DATE(p.created_at) BETWEEN ? AND ?
            ORDER BY p.created_at DESC";

    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param('iss', $doctorId, $startDate, $endDate);
    $stmt->execute();
    $result = $stmt->get_result();

    $patients = [];
    $doctorInfo = null;

    while ($row = $result->fetch_assoc()) {
        if (!$doctorInfo) {
            $doctorInfo = [
                'id' => $row['doctor_id'],
                'name' => $row['doctor_name'],
                'specialty' => $row['specialty'],
                'contactNo' => $row['contactNo'],
                'fees' => $row['fees'],
            ];
        }

        $patients[] = [
            'name' => trim($row['firstName'] . ' ' . $row['lastName']),
            'cnic' => $row['cnic']
        ];
    }

    $totalPatients = count($patients);
    $totalAmount = $doctorInfo ? ($totalPatients * $doctorInfo['fees']) : 0;

    return $doctorInfo
        ? [
            'doctor' => $doctorInfo,
            'total_patients' => $totalPatients,
            'total_amount' => $totalAmount,
            'patients' => $patients
        ]
        : null;
}





}
?>
