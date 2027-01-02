<?php
/* Consultation.php - model for "consultations": what the doctor found in
   one visit. There is at most one consultation for each appointment. */
require_once __DIR__ . "/Billing.php";

// Vital sign fields: name => [label, minimum, maximum, unit]
const VITAL_SIGNS = [
    "bp_systolic"   => ["Systolic BP", 60, 250, "mmHg"],
    "bp_diastolic"  => ["Diastolic BP", 30, 150, "mmHg"],
    "pulse"         => ["Pulse", 30, 220, "bpm"],
    "temperature"   => ["Temperature", 93, 108, "°F"],
    "weight"        => ["Weight", 1, 300, "kg"],
    "blood_glucose" => ["Blood Glucose", 20, 600, "mg/dL"],
];

function find_consultation($appointment_id)
{
    return db_one("SELECT * FROM consultations WHERE appointment_id = ?", "i", [$appointment_id]);
}

function validate_consultation($form, $appointment)
{
    $errors = [];

    if ($appointment["status"] === "Cancelled") {
        $errors["symptoms"] = "This appointment was cancelled.";
    } elseif ($appointment["appointment_date"] > date("Y-m-d")) {
        $errors["symptoms"] = "You can record the consultation on or after the appointment date.";
    } elseif (mb_strlen($form["symptoms"]) < 3 || mb_strlen($form["symptoms"]) > 2000) {
        $errors["symptoms"] = "Describe the symptoms (3 to 2000 characters).";
    }
    if (mb_strlen($form["diagnosis"]) < 3 || mb_strlen($form["diagnosis"]) > 255) {
        $errors["diagnosis"] = "Diagnosis is required (3 to 255 characters).";
    }
    foreach (["treatment", "notes"] as $name) {
        if (mb_strlen($form[$name]) > 2000) {
            $errors[$name] = "Use up to 2000 characters.";
        }
    }

    foreach (VITAL_SIGNS as $name => $info) {
        if ($form[$name] === "") {
            continue;                          // vital signs are optional
        }
        if (!valid_number($form[$name]) || $form[$name] < $info[1] || $form[$name] > $info[2]) {
            $errors[$name] = $info[0] . " must be between " . $info[1] . " and " . $info[2] . " " . $info[3] . ".";
        }
    }
    if (($form["bp_systolic"] === "") !== ($form["bp_diastolic"] === "")) {
        $errors["bp_diastolic"] = "Enter both blood pressure numbers, or neither.";
    } elseif ($form["bp_systolic"] !== "" && !isset($errors["bp_systolic"]) && !isset($errors["bp_diastolic"])
        && $form["bp_systolic"] <= $form["bp_diastolic"]) {
        $errors["bp_diastolic"] = "Diastolic must be lower than systolic.";
    }
    return $errors;
}

// Saves the notes. The first time it also completes the appointment and
// creates the invoice, so the transaction keeps the three together.
function save_consultation($form, $appointment)
{
    $id = $appointment["appointment_id"];
    $values = [$form["symptoms"], $form["diagnosis"], $form["treatment"], $form["notes"]];
    foreach (VITAL_SIGNS as $name => $info) {
        $values[] = $form[$name] === "" ? null : $form[$name];      // an empty box is saved as NULL
    }
    $values[] = $id;

    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        if (find_consultation($id) === null) {
            db_exec(
                "INSERT INTO consultations (symptoms, diagnosis, treatment, notes, bp_systolic, bp_diastolic, pulse,
                                            temperature, weight, blood_glucose, appointment_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                "ssssiiidddi",
                $values
            );
        } else {
            db_exec(
                "UPDATE consultations SET symptoms = ?, diagnosis = ?, treatment = ?, notes = ?, bp_systolic = ?, bp_diastolic = ?,
                        pulse = ?, temperature = ?, weight = ?, blood_glucose = ? WHERE appointment_id = ?",
                "ssssiiidddi",
                $values
            );
        }

        if ($appointment["status"] !== "Completed") {
            db_exec("UPDATE appointments SET status = 'Completed' WHERE appointment_id = ?", "i", [$id]);
            if (db_value("SELECT COUNT(*) FROM invoices WHERE appointment_id = ?", "i", [$id]) == 0) {
                create_invoice($appointment["patient_id"], $id, null,
                    [["Consultation fee - " . $_SESSION["full_name"], $appointment["consultation_fee"]]]);
            }
        }
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function recent_consultations($doctor_id)
{
    return db_all(
        "SELECT a.appointment_id, a.appointment_date, a.patient_id, u.full_name, c.diagnosis
         FROM consultations c JOIN appointments a ON a.appointment_id = c.appointment_id
         JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE a.doctor_id = ?
         ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT 10",
        "i",
        [$doctor_id]
    );
}

// Up to four other visits of the same patient, shown next to the form.
function previous_visits($patient_id, $appointment_id)
{
    return db_all(
        "SELECT a.appointment_date, c.diagnosis, c.bp_systolic, c.bp_diastolic, c.pulse, u.full_name AS doctor
         FROM consultations c JOIN appointments a ON a.appointment_id = c.appointment_id
         JOIN doctors d ON d.doctor_id = a.doctor_id JOIN users u ON u.user_id = d.user_id
         WHERE a.patient_id = ? AND a.appointment_id <> ?
         ORDER BY a.appointment_date DESC LIMIT 4",
        "ii",
        [$patient_id, $appointment_id]
    );
}
