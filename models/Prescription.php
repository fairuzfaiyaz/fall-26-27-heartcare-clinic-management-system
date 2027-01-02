<?php
/* Prescription.php - model for "prescriptions" and "prescription_items"
   (one row for each medicine). */

const MAX_MEDICINES = 10;

function empty_medicine()
{
    return ["medicine" => "", "dosage" => "", "frequency" => "", "duration" => "", "instructions" => ""];
}

// One prescription with patient, doctor and medicines, for the printable page.
function load_prescription($prescription_id)
{
    $rx = db_one(
        "SELECT rx.*, pu.full_name AS patient, pu.phone AS patient_phone, p.date_of_birth, p.gender, p.blood_group,
                du.full_name AS doctor, d.specialization, d.qualification, d.license_no, dep.name AS department
         FROM prescriptions rx
         JOIN patients p ON p.patient_id = rx.patient_id JOIN users pu ON pu.user_id = p.user_id
         JOIN doctors d ON d.doctor_id = rx.doctor_id JOIN users du ON du.user_id = d.user_id
         JOIN departments dep ON dep.department_id = d.department_id
         WHERE rx.prescription_id = ?",
        "i",
        [$prescription_id]
    );
    if ($rx !== null) {
        $rx["items"] = db_all("SELECT * FROM prescription_items WHERE prescription_id = ? ORDER BY item_id", "i", [$prescription_id]);
    }
    return $rx;
}

// The same, but only when this doctor wrote it.
function find_doctor_prescription($prescription_id, $doctor_id)
{
    $rx = load_prescription($prescription_id);
    return $rx !== null && $rx["doctor_id"] === $doctor_id ? $rx : null;
}

function doctor_prescriptions($doctor_id)
{
    return db_all(
        "SELECT rx.prescription_id, rx.created_at, rx.diagnosis, rx.follow_up_date, rx.patient_id, u.full_name,
                (SELECT COUNT(*) FROM prescription_items i WHERE i.prescription_id = rx.prescription_id) AS medicines
         FROM prescriptions rx JOIN patients p ON p.patient_id = rx.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE rx.doctor_id = ?
         ORDER BY rx.created_at DESC",
        "i",
        [$doctor_id]
    );
}

// The newest prescription of a visit, or null.
function prescription_of_visit($appointment_id)
{
    return db_value("SELECT prescription_id FROM prescriptions WHERE appointment_id = ? ORDER BY prescription_id DESC LIMIT 1", "i", [$appointment_id]);
}

// $appointment is the chosen visit, or null when it is not the doctor's.
function validate_prescription($form, $lines, $appointment)
{
    $errors = [];
    if (!can_write_for($appointment)) {
        $errors["appointment_id"] = "Choose one of your confirmed or completed appointments.";
    }
    if (mb_strlen($form["diagnosis"]) < 3 || mb_strlen($form["diagnosis"]) > 255) {
        $errors["diagnosis"] = "Diagnosis is required (3 to 255 characters).";
    }
    if (mb_strlen($form["advice"]) > 2000) {
        $errors["advice"] = "Use up to 2000 characters.";
    }
    if ($form["follow_up_date"] !== "" && (!valid_date($form["follow_up_date"]) || $form["follow_up_date"] <= date("Y-m-d"))) {
        $errors["follow_up_date"] = "The follow-up date must be after today.";
    }

    if (count($lines) === 0) {
        $errors["medicine"] = "Add at least one medicine.";
    } elseif (count($lines) > MAX_MEDICINES) {
        $errors["medicine"] = "A prescription can have at most " . MAX_MEDICINES . " medicines.";
    }
    foreach ($lines as $line) {
        if ($line["medicine"] === "" || $line["dosage"] === "" || $line["frequency"] === "" || $line["duration"] === "") {
            $errors["medicine"] = "Every medicine needs a name, dosage, frequency and duration.";
        } elseif (mb_strlen($line["medicine"]) > 100 || mb_strlen($line["dosage"]) > 50 || mb_strlen($line["frequency"]) > 50
            || mb_strlen($line["duration"]) > 50 || mb_strlen($line["instructions"]) > 255) {
            $errors["medicine"] = "One of the medicine lines is too long.";
        }
    }
    return $errors;
}

// Adds or changes a prescription. While editing, the old medicine lines are
// deleted and the lines of the form are written again.
function save_prescription($form, $lines, $patient_id, $doctor_id)
{
    $follow_up = $form["follow_up_date"] === "" ? null : $form["follow_up_date"];
    $id = $form["prescription_id"];

    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        if ($id > 0) {
            db_exec(
                "UPDATE prescriptions SET diagnosis = ?, advice = ?, follow_up_date = ? WHERE prescription_id = ?",
                "sssi",
                [$form["diagnosis"], $form["advice"], $follow_up, $id]
            );
            db_exec("DELETE FROM prescription_items WHERE prescription_id = ?", "i", [$id]);
        } else {
            $id = db_exec(
                "INSERT INTO prescriptions (patient_id, doctor_id, appointment_id, diagnosis, advice, follow_up_date) VALUES (?, ?, ?, ?, ?, ?)",
                "iiisss",
                [$patient_id, $doctor_id, $form["appointment_id"], $form["diagnosis"], $form["advice"], $follow_up]
            );
        }
        foreach ($lines as $line) {
            db_exec(
                "INSERT INTO prescription_items (prescription_id, medicine, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)",
                "isssss",
                [$id, $line["medicine"], $line["dosage"], $line["frequency"], $line["duration"], $line["instructions"]]
            );
        }
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
    return $id;
}

// The medicine lines go too (ON DELETE CASCADE in the database).
function delete_prescription($prescription_id)
{
    db_exec("DELETE FROM prescriptions WHERE prescription_id = ?", "i", [$prescription_id]);
}

// Medicines this doctor used before, for the suggestions while typing.
function suggest_medicines($text, $doctor_id)
{
    return db_all(
        "SELECT i.medicine, MAX(i.dosage) AS dosage, MAX(i.frequency) AS frequency
         FROM prescription_items i JOIN prescriptions rx ON rx.prescription_id = i.prescription_id
         WHERE rx.doctor_id = ? AND i.medicine LIKE ?
         GROUP BY i.medicine ORDER BY COUNT(*) DESC, i.medicine LIMIT 8",
        "is",
        [$doctor_id, "%" . $text . "%"]
    );
}
