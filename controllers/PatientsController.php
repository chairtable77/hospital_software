<?php
require_once __DIR__ . '/../models/Patients.php';
require_once __DIR__ . '/../helpers/Response.php';

class PatientsController {
    private $patients;

    public function __construct($conn) {
        $this->patients = new Patients($conn);
    }

    // Register patient
public function register($data) {
    if (empty($data['firstName']) || empty($data['lastName']) || empty($data['doctorId'])) {
        return Response::json(false, "First name, Last name and Doctor ID are required.");
    }

    $products = $data['products'] ?? [];

    $patient = $this->patients->registerPatient(
        $data['firstName'], 
        $data['lastName'],
        $data['cnic'] ?? null, 
        $data['bloodGroup'] ?? null,
        $data['contactNo'] ?? null,
        $data['doctorId'], 
        $products
    );

    return $patient 
        ? Response::json(true, "Patient registered successfully.", $patient) 
        : Response::json(false, "Failed to register patient.");
}

    // Get all patients
    public function getAll() {
        $patients = $this->patients->getAllPatients();
        return Response::json(true, "Patients fetched successfully.", $patients);
    }

    // Get patient by ID
    public function getById($id) {
        if (empty($id)) return Response::json(false, "Patient ID required.");
        $patient = $this->patients->getPatientById($id);
        return $patient 
            ? Response::json(true, "Patient found.", $patient) 
            : Response::json(false, "Patient not found.");
    }

    // Update patient
    public function update($data) {
        if (empty($data['id'])) return Response::json(false, "Patient ID required.");
        $patient = $this->patients->updatePatient($data);
        return $patient 
            ? Response::json(true, "Patient updated successfully.", $patient) 
            : Response::json(false, "Failed to update patient.");
    }

    // Delete patient
    public function delete($id) {
        if (empty($id)) return Response::json(false, "Patient ID required.");
        $success = $this->patients->deletePatient($id);
        return $success 
            ? Response::json(true, "Patient deleted successfully.") 
            : Response::json(false, "Failed to delete patient.");
    }

     public function getDailySales($date = null) {
        $salesData = $this->patients->getDailySales($date);
        
        if ($salesData) {
            return Response::json(true, "Daily sales data fetched successfully.", [
                'date' => $salesData['sale_date'] ?? $date,
                'total_patients' => (int)$salesData['total_patients'],
                'total_sales' => (float)$salesData['total_sales'],
                'average_sale' => (float)$salesData['average_sale']
            ]);
        } else {
            return Response::json(true, "No sales data found for the specified date.", [
                'date' => $date ?? date('Y-m-d'),
                'total_patients' => 0,
                'total_sales' => 0,
                'average_sale' => 0
            ]);
        }
    }

    // Get monthly sales
    public function getMonthlySales($year = null, $month = null) {
        $salesData = $this->patients->getMonthlySales($year, $month);
        
        if ($salesData) {
            return Response::json(true, "Monthly sales data fetched successfully.", [
                'year' => (int)$salesData['sale_year'],
                'month' => (int)$salesData['sale_month'],
                'total_patients' => (int)$salesData['total_patients'],
                'total_sales' => (float)$salesData['total_sales'],
                'average_sale' => (float)$salesData['average_sale'],
                'min_sale' => (float)$salesData['min_sale'],
                'max_sale' => (float)$salesData['max_sale']
            ]);
        } else {
            $currentYear = $year ?? date('Y');
            $currentMonth = $month ?? date('m');
            return Response::json(true, "No sales data found for the specified period.", [
                'year' => (int)$currentYear,
                'month' => (int)$currentMonth,
                'total_patients' => 0,
                'total_sales' => 0,
                'average_sale' => 0,
                'min_sale' => 0,
                'max_sale' => 0
            ]);
        }
    }

    // Get sales summary with custom date range
    public function getSalesSummary($startDate = null, $endDate = null) {
        $salesData = $this->patients->getSalesSummary($startDate, $endDate);
        
        if ($salesData && $salesData['total_patients'] > 0) {
            return Response::json(true, "Sales summary fetched successfully.", $salesData);
        } else {
            return Response::json(true, "No sales data found for the specified period.", [
                'total_patients' => 0,
                'total_sales' => 0,
                'average_sale' => 0,
                'min_sale' => 0,
                'max_sale' => 0,
                'period_start' => $startDate,
                'period_end' => $endDate
            ]);
        }
    }

    // Get daily breakdown
    public function getDailyBreakdown($startDate = null, $endDate = null) {
        $salesData = $this->patients->getDailySalesBreakdown($startDate, $endDate);
        
        return Response::json(true, "Daily sales breakdown fetched successfully.", [
            'period_start' => $startDate,
            'period_end' => $endDate,
            'daily_sales' => $salesData
        ]);
    }
// All-time doctor patients
// All-time patients
public function getDoctorPatients($doctorId) {
    $data = $this->patients->getDoctorPatients($doctorId);
    if ($data) {
        return Response::json(true, "Doctor patients fetched successfully (all time).", $data);
    } else {
        return Response::json(false, "No patients found for this doctor.");
    }
}

// Monthly patients
public function getMonthlyDoctorPatients($doctorId, $year = null, $month = null) {
    $data = $this->patients->getMonthlyDoctorPatients($doctorId, $year, $month);
    if ($data) {
        return Response::json(true, "Monthly doctor patients fetched successfully.", $data);
    } else {
        return Response::json(false, "No patients found for this month.");
    }
}

// Date range patients
public function getDoctorPatientsByDateRange($doctorId, $startDate, $endDate) {
    $data = $this->patients->getDoctorPatientsByDateRange($doctorId, $startDate, $endDate);
    if ($data) {
        return Response::json(true, "Doctor patients fetched successfully for date range.", $data);
    } else {
        return Response::json(false, "No patients found for this date range.");
    }
}


    


}
?>
