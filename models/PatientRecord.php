<?php
/* PatientRecord.php - the medical history of one patient, collected from
   four tables. Used by the doctor (timeline) and the patient (records). */

// A list of events, newest first. $with_readings adds the readings the
// patient takes at home.
function patient_history($patient_id, $with_readings)
{
    $events = [];

    // 1. Consultations (the doctor's private notes are left out)
    $rows = db_all(
        "SELECT a.appointment_date, a.start_time, c.symptoms, c.diagnosis, c.treatment, c.bp_systolic, c.bp_diastolic, c.pulse,
                u.full_name AS doctor
         FROM consultations c JOIN appointments a ON a.appointment_id = c.appointment_id
         JOIN doctors d ON d.doctor_id = a.doctor_id JOIN users u ON u.user_id = d.user_id
         WHERE a.patient_id = ?",
        "i",
        [$patient_id]
    );
    foreach ($rows as $r) {
        $meta = $r["doctor"];
        if ($r["bp_systolic"]) {
            $meta .= " · BP " . $r["bp_systolic"] . "/" . $r["bp_diastolic"] . " · Pulse " . $r["pulse"];
        }
        $events[] = [
            "date" => $r["appointment_date"] . " " . $r["start_time"], "type" => "Consultation", "icon" => "stethoscope", "color" => "",
            "title" => $r["diagnosis"], "text" => $r["symptoms"] . ($r["treatment"] ? " Plan: " . $r["treatment"] : ""),
            "meta" => $meta, "id" => 0,
        ];
    }

    // 2. Prescriptions with their medicine names
    $rows = db_all(
        "SELECT rx.prescription_id, rx.doctor_id, rx.created_at, rx.diagnosis, u.full_name AS doctor,
                GROUP_CONCAT(i.medicine SEPARATOR ', ') AS medicines
         FROM prescriptions rx JOIN prescription_items i ON i.prescription_id = rx.prescription_id
         JOIN doctors d ON d.doctor_id = rx.doctor_id JOIN users u ON u.user_id = d.user_id
         WHERE rx.patient_id = ? GROUP BY rx.prescription_id, rx.doctor_id, rx.created_at, rx.diagnosis, u.full_name",
        "i",
        [$patient_id]
    );
    foreach ($rows as $r) {
        $events[] = [
            "date" => $r["created_at"], "type" => "Prescription", "icon" => "pill", "color" => "violet",
            "title" => prescription_code($r["prescription_id"]) . ": " . $r["diagnosis"], "text" => $r["medicines"],
            "meta" => $r["doctor"], "id" => $r["prescription_id"], "doctor_id" => $r["doctor_id"],
        ];
    }

    // 3. Lab orders with each test's result (or "waiting")
    $rows = db_all(
        "SELECT o.order_id, o.doctor_id, o.created_at, o.status, u.full_name AS doctor,
                GROUP_CONCAT(CONCAT(t.name, ': ', COALESCE(CONCAT(0 + i.result_value, ' ', t.unit, ' (', i.result_flag, ')'), 'waiting')) SEPARATOR '; ') AS results
         FROM lab_orders o JOIN lab_order_items i ON i.order_id = o.order_id JOIN lab_tests t ON t.test_id = i.test_id
         JOIN doctors d ON d.doctor_id = o.doctor_id JOIN users u ON u.user_id = d.user_id
         WHERE o.patient_id = ? AND o.status <> 'Cancelled'
         GROUP BY o.order_id, o.doctor_id, o.created_at, o.status, u.full_name",
        "i",
        [$patient_id]
    );
    foreach ($rows as $r) {
        $events[] = [
            "date" => $r["created_at"], "type" => "Lab Result", "icon" => "flask", "color" => "green",
            "title" => order_code($r["order_id"]) . " (" . $r["status"] . ")", "text" => $r["results"],
            "meta" => "Ordered by " . $r["doctor"], "id" => $r["order_id"], "doctor_id" => $r["doctor_id"],
        ];
    }

    // 4. Home readings from the health tracker
    if ($with_readings) {
        $rows = db_all("SELECT * FROM health_logs WHERE patient_id = ?", "i", [$patient_id]);
        foreach ($rows as $r) {
            if ($r["log_type"] === "Blood Pressure") {
                $value = $r["systolic"] . "/" . $r["diastolic"] . " mmHg";
            } elseif ($r["log_type"] === "Blood Glucose") {
                $value = (float) $r["glucose"] . " mg/dL (" . $r["context"] . ")";
            } else {
                $value = (float) $r["weight"] . " kg";
            }
            $events[] = [
                "date" => $r["log_date"] . " 20:00:00", "type" => "Home Reading", "icon" => "heart-pulse", "color" => "red",
                "title" => $r["log_type"] . ": " . $value, "text" => (string) $r["note"], "meta" => "Recorded by the patient", "id" => 0,
            ];
        }
    }

    // Newest first
    array_multisort(array_column($events, "date"), SORT_DESC, $events);
    return $events;
}

// The newest consultation that has a blood pressure.
function latest_vitals($patient_id)
{
    return db_one(
        "SELECT c.*, a.appointment_date FROM consultations c JOIN appointments a ON a.appointment_id = c.appointment_id
         WHERE a.patient_id = ? AND c.bp_systolic IS NOT NULL ORDER BY a.appointment_date DESC LIMIT 1",
        "i",
        [$patient_id]
    );
}

/* ---------- Used by the doctor pages ---------- */

// Everybody who booked with this doctor.
function doctor_patients($doctor_id)
{
    return db_all(
        "SELECT p.patient_id, u.full_name, u.phone, p.gender, p.date_of_birth,
                COUNT(a.appointment_id) AS visits, MAX(a.appointment_date) AS last_visit
         FROM appointments a JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE a.doctor_id = ? AND a.status <> 'Cancelled'
         GROUP BY p.patient_id, u.full_name, u.phone, p.gender, p.date_of_birth
         ORDER BY last_visit DESC",
        "i",
        [$doctor_id]
    );
}

// Null when the patient never booked with this doctor.
function find_doctor_patient($patient_id, $doctor_id)
{
    return db_one(
        "SELECT p.*, u.full_name, u.email, u.phone, u.created_at,
                (SELECT MIN(appointment_date) FROM appointments WHERE patient_id = p.patient_id AND status = 'Completed') AS first_visit
         FROM patients p JOIN users u ON u.user_id = p.user_id
         WHERE p.patient_id = ?
           AND EXISTS (SELECT 1 FROM appointments a WHERE a.patient_id = p.patient_id AND a.doctor_id = ? AND a.status <> 'Cancelled')",
        "ii",
        [$patient_id, $doctor_id]
    );
}
