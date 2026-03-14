<?php
require_once __DIR__ . '/../models/Doctors.php';
require_once __DIR__ . '/../helpers/Response.php';

class DoctorsController {
    private $doctors;

    public function __construct($conn) {
        $this->doctors = new Doctors($conn);
    }

public function create($data) {
    if (empty($data['name']) || empty($data['fees'])) {
        return Response::json(false, "Doctor name and fees are required.");
    }

    // Default specialty and contactNo to NULL if not provided
    $specialty = !empty($data['specialty']) ? $data['specialty'] : null;
    $contactNo = !empty($data['contactNo']) ? $data['contactNo'] : null;

    $result = $this->doctors->createDoctor($data['name'], $specialty, $contactNo, $data['fees']);

    if ($result['success']) {
        return Response::json(true, $result['message'], [
            "doctor_id" => $result['doctor_id']
        ]);
    } else {
        return Response::json(false, $result['message']);
    }
}



    public function getAll() {
        return Response::json(true, "Doctors fetched successfully.", $this->doctors->getAllDoctors());
    }

    public function getById($id) {
        $doctor = $this->doctors->getDoctorById($id);
        return $doctor ? Response::json(true, "Doctor found.", $doctor) : Response::json(false, "Doctor not found.");
    }

public function update($data) {
    if (empty($data['id']) || empty($data['name']) || empty($data['specialty']) || empty($data['contactNo']) || empty($data['fees'])) {
        return Response::json(false, "All fields are required.");
    }

    $result = $this->doctors->updateDoctor($data);
    return Response::json($result['success'], $result['message']);
}


    public function delete($id) {
        $success = $this->doctors->deleteDoctor($id);
        return $success ? Response::json(true, "Doctor deleted.") : Response::json(false, "Failed to delete doctor.");
    }

    
}
