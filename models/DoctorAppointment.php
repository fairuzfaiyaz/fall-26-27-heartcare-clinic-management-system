<?php
/* DoctorAppointment.php - the "appointments" table as one doctor sees it.
   Every function takes $doctor_id, so a doctor only reaches own visits. */

function my_doctor_id()
{
    return (int) db_value("SELECT doctor_id FROM doctors WHERE user_id = ?", "i", [current_user_id()]);
}

// The four cards of the dashboard.
function doctor_totals($doctor_id)
{
    $today_total = db_value("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status <> 'Cancelled'", "i", [$doctor_id]);
    $today_left = db_value("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = CURDATE() AND status IN ('Pending', 'Confirmed')", "i", [$doctor_id]);
    $pending = db_value("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'Pending' AND appointment_date >= CURDATE()", "i", [$doctor_id]);
    $completed_month = db_value("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'Completed' AND appointment_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", "i", [$doctor_id]);
    $rx_month = db_value("SELECT COUNT(*) FROM prescriptions WHERE doctor_id = ? AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", "i", [$doctor_id]);
    return compact("today_total", "today_left", "pending", "completed_month", "rx_month");
}

function doctor_today($doctor_id)
{
    return db_all(
        "SELECT a.appointment_id, a.start_time, a.end_time, a.status, a.reason, a.patient_id, u.full_name
         FROM appointments a JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE a.doctor_id = ? AND a.appointment_date = CURDATE() AND a.status <> 'Cancelled'
         ORDER BY a.start_time",
        "i",
        [$doctor_id]
    );
}

function doctor_upcoming($doctor_id)
{
    return db_all(
        "SELECT a.appointment_id, a.appointment_date, a.start_time, a.status, a.reason, a.patient_id, u.full_name
         FROM appointments a JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE a.doctor_id = ? AND a.appointment_date > CURDATE() AND a.status IN ('Pending', 'Confirmed')
         ORDER BY a.appointment_date, a.start_time LIMIT 6",
        "i",
        [$doctor_id]
    );
}

// Upcoming visits first (nearest date on top), then the past ones.
function doctor_appointments($doctor_id)
{
    return db_all(
        "SELECT a.appointment_id, a.appointment_date, a.start_time, a.status, a.reason, a.patient_id,
                u.full_name, u.phone, p.gender, p.date_of_birth
         FROM appointments a JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE a.doctor_id = ?
         ORDER BY (a.appointment_date >= CURDATE()) DESC,
                  CASE WHEN a.appointment_date >= CURDATE() THEN a.appointment_date END ASC,
                  a.appointment_date DESC, a.start_time",
        "i",
        [$doctor_id]
    );
}

// One visit with the details of its patient, or null when it is not the doctor's.
function find_doctor_appointment($appointment_id, $doctor_id)
{
    return db_one(
        "SELECT a.*, u.full_name, u.phone, p.date_of_birth, p.gender, p.blood_group, p.emergency_name, p.emergency_phone, d.consultation_fee
         FROM appointments a
         JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         JOIN doctors d ON d.doctor_id = a.doctor_id
         WHERE a.appointment_id = ? AND a.doctor_id = ?",
        "ii",
        [$appointment_id, $doctor_id]
    );
}

// Pending -> Confirmed. False when it is not this doctor's pending visit.
function confirm_appointment($appointment_id, $doctor_id)
{
    return db_exec(
        "UPDATE appointments SET status = 'Confirmed' WHERE appointment_id = ? AND doctor_id = ? AND status = 'Pending'",
        "ii",
        [$appointment_id, $doctor_id]
    ) > 0;
}

function cancel_doctor_appointment($appointment_id, $doctor_id)
{
    return db_exec(
        "UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ? AND doctor_id = ? AND status IN ('Pending', 'Confirmed')",
        "ii",
        [$appointment_id, $doctor_id]
    ) > 0;
}

// Visits of today and earlier that have no consultation yet.
function waiting_patients($doctor_id)
{
    return db_all(
        "SELECT a.appointment_id, a.appointment_date, a.start_time, a.status, a.reason, a.patient_id, u.full_name, p.gender, p.date_of_birth
         FROM appointments a JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE a.doctor_id = ? AND a.status IN ('Pending', 'Confirmed') AND a.appointment_date <= CURDATE()
         ORDER BY a.appointment_date, a.start_time",
        "i",
        [$doctor_id]
    );
}

// The <select> of the prescription and lab order forms: visits of the last 90 days.
function visits_to_write_for($doctor_id)
{
    return db_all(
        "SELECT a.appointment_id, a.appointment_date, a.patient_id, u.full_name
         FROM appointments a JOIN patients p ON p.patient_id = a.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE a.doctor_id = ? AND a.status IN ('Confirmed', 'Completed')
           AND a.appointment_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 90 DAY) AND CURDATE()
         ORDER BY a.appointment_date DESC, a.start_time DESC",
        "i",
        [$doctor_id]
    );
}

// True for a confirmed or completed visit of this doctor that is not in the future.
function can_write_for($appointment)
{
    return $appointment !== null
        && in_array($appointment["status"], ["Confirmed", "Completed"])
        && $appointment["appointment_date"] <= date("Y-m-d");
}
