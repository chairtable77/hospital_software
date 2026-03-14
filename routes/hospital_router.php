<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../controllers/DoctorsController.php';
require_once __DIR__ . '/../controllers/PatientsController.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../utils/DatabaseBackup.php';
require_once __DIR__ . '/../utils/DatabaseRestore.php';

$database = new Database();
$conn = $database->getConnection();

$request = $_GET['request'] ?? '';
$id = $_GET['id'] ?? 0;   // 👈 id from URL
$data = json_decode(file_get_contents("php://input"), true);

$doctorController  = new DoctorsController($conn);
$patientController = new PatientsController($conn);
$backupController  = new DatabaseBackup($conn); 
$restoreController = new DatabaseRestore($conn);

switch ($request) {
    /* ------------------- Doctors ------------------- */
    case 'add-doctor':
        echo $doctorController->create($data);
        break;

    case 'get-doctors':
        echo $doctorController->getAll();
        break;

    case 'get-doctor':
        echo $doctorController->getById($id);
        break;

    case 'update-doctor':
        $data['id'] = $id; // 👈 ensure id from URL
        echo $doctorController->update($data);
        break;

    case 'delete-doctor':
        echo $doctorController->delete($id);
        break;

    /* ------------------- Patients ------------------- */
    case 'add-patient':
        echo $patientController->register($data);
        break;

    case 'get-patients':
        echo $patientController->getAll();
        break;

    case 'get-patient':
        echo $patientController->getById($id);
        break;

    case 'update-patient':
        $data['id'] = $id;
        echo $patientController->update($data);
        break;

    case 'delete-patient':
        echo $patientController->delete($id);
        break;

    /* ------------------- Sales Reports ------------------- */
    case 'sales-daily':
        $date = $_GET['date'] ?? null;
        echo $patientController->getDailySales($date);
        break;

    case 'sales-monthly':
        $year = $_GET['year'] ?? null;
        $month = $_GET['month'] ?? null;
        echo $patientController->getMonthlySales($year, $month);
        break;

    case 'sales-summary':
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        echo $patientController->getSalesSummary($startDate, $endDate);
        break;

    case 'sales-daily-breakdown':
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;
        echo $patientController->getDailyBreakdown($startDate, $endDate);
        break;

    /* ------------------- Database Operations ------------------- */
    case 'backup-database':
        echo $backupController->createBackup();
        break;

    case 'restore-database':
        if ($_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../backups/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $filePath = $uploadDir . basename($_FILES['backup_file']['name']);
            move_uploaded_file($_FILES['backup_file']['tmp_name'], $filePath);

            echo $restoreController->restoreFromFile($filePath);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "File upload failed"
            ]);
        }
        break;

    default:
        echo json_encode([
            "success" => false,
            "message" => "Invalid endpoint"
        ]);


     


/* ------------------- Doctor Patient Reports ------------------- */

// All-time
case 'doctor-patients':
    $doctorId = $_GET['doctor_id'] ?? null;
    echo $patientController->getDoctorPatients($doctorId);
    break;

// Monthly
case 'doctor-patients-monthly':
    $doctorId = $_GET['doctor_id'] ?? null;
    $year = $_GET['year'] ?? null;
    $month = $_GET['month'] ?? null;
    echo $patientController->getMonthlyDoctorPatients($doctorId, $year, $month);
    break;

// Custom Date Range
case 'doctor-patients-range':
    $doctorId = $_GET['doctor_id'] ?? null;
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    echo $patientController->getDoctorPatientsByDateRange($doctorId, $startDate, $endDate);
    break;




}
?>