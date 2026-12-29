<?php
/* Appointment.php - model for the "appointments" table.
   Pending -> Confirmed -> Completed, or Cancelled. */
require_once __DIR__ . "/Schedule.php";
require_once __DIR__ . "/Doctor.php";

// The filters of the admin page. Only the filters that are filled in are
// added to the SQL, and every value still goes through a "?".
function search_appointments($text, $date, $doctor_id, $status)
{
    $sql = "SELECT a.appointment_id, a.appointment_date, a.start_time, a.status, a.reason, a.patient_id,
                   pu.full_name AS patient, pu.phone, du.full_name AS doctor, dep.name AS department
            FROM appointments a
            JOIN patients p ON p.patient_id = a.patient_id JOIN users pu ON pu.user_id = p.user_id
            JOIN doctors d ON d.doctor_id = a.doctor_id JOIN users du ON du.user_id = d.user_id
            JOIN departments dep ON dep.department_id = d.department_id
            WHERE 1 = 1";
    $types = "";
    $params = [];
    if ($text !== "") {
        $sql .= " AND (pu.full_name LIKE ? OR pu.phone LIKE ? OR a.patient_id = ? OR a.appointment_id = ?)";
        $number = (int) preg_replace("/\D/", "", $text);      // "HC-P-00012" becomes 12
        $types .= "ssii";
        array_push($params, "%$text%", "%$text%", $number, $number);
    }
    if (valid_date($date)) {
        $sql .= " AND a.appointment_date = ?";
        $types .= "s";
        $params[] = $date;
    }
    if ($doctor_id > 0) {
        $sql .= " AND a.doctor_id = ?";
        $types .= "i";
        $params[] = $doctor_id;
    }
    if ($status !== "") {
        $sql .= " AND a.status = ?";
        $types .= "s";
        $params[] = $status;
    }
    return db_all($sql . " ORDER BY a.appointment_date DESC, a.start_time DESC", $types, $params);
}

function find_appointment($appointment_id)
{
    return db_one(
        "SELECT a.*, pu.full_name AS patient FROM appointments a
         JOIN patients p ON p.patient_id = a.patient_id JOIN users pu ON pu.user_id = p.user_id
         WHERE a.appointment_id = ?",
        "i",
        [$appointment_id]
    );
}

// ["Pending" => 4, "Confirmed" => 2, ...]
function count_appointments_by_status()
{
    $rows = db_all("SELECT status, COUNT(*) AS total FROM appointments GROUP BY status");
    return array_column($rows, "total", "status");
}

function validate_correction($form)
{
    $errors = [];
    if (!doctor_is_active($form["doctor_id"])) {
        $errors["doctor_id"] = "Choose an active doctor.";
    }
    if (!valid_date($form["appointment_date"]) || $form["appointment_date"] < date("Y-m-d")) {
        $errors["appointment_date"] = "Choose today or a later date.";
    }
    // The last number leaves out this appointment, so it may keep its own time
    $slots = free_slots($form["doctor_id"], $form["appointment_date"], $form["appointment_id"]);
    if (!in_array($form["start_time"], $slots)) {
        $errors["start_time"] = "This time is not free for the chosen doctor and date.";
    }
    if (!in_array($form["status"], ["Pending", "Confirmed", "Cancelled"])) {
        $errors["status"] = "Choose a status.";
    }
    return $errors;
}

function correct_appointment($form)
{
    $end_time = date("H:i", strtotime($form["start_time"]) + SLOT_MINUTES * 60);
    db_exec(
        "UPDATE appointments SET doctor_id = ?, appointment_date = ?, start_time = ?, end_time = ?, status = ? WHERE appointment_id = ?",
        "issssi",
        [$form["doctor_id"], $form["appointment_date"], $form["start_time"], $end_time, $form["status"], $form["appointment_id"]]
    );
}

function set_appointment_status($appointment_id, $status)
{
    db_exec("UPDATE appointments SET status = ? WHERE appointment_id = ?", "si", [$status, $appointment_id]);
}
