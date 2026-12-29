<?php
/* Doctor.php - model for the "doctors" table. A doctor is one row in
   "users" (the login) and one row in "doctors" (department, licence, fee). */

// The search of the admin page. "" or 0 means: do not filter by this.
function search_doctors($text, $department_id, $status)
{
    $like = "%" . $text . "%";
    return db_all(
        "SELECT d.doctor_id, u.full_name, u.email, u.phone, u.status, d.license_no, d.specialization,
                d.experience_years, d.consultation_fee, dep.name AS department,
                (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id = d.doctor_id AND a.status = 'Completed') AS visits
         FROM doctors d
         JOIN users u ON u.user_id = d.user_id
         JOIN departments dep ON dep.department_id = d.department_id
         WHERE (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR d.license_no LIKE ?)
           AND (? = 0 OR d.department_id = ?)
           AND (? = '' OR u.status = ?)
         ORDER BY u.full_name",
        "ssssiiss",
        [$like, $like, $like, $like, $department_id, $department_id, $status, $status]
    );
}

// Every doctor for a <select> list.
function doctor_options()
{
    return db_all(
        "SELECT d.doctor_id, u.full_name, u.status, dep.name AS department
         FROM doctors d JOIN users u ON u.user_id = d.user_id JOIN departments dep ON dep.department_id = d.department_id
         ORDER BY u.full_name"
    );
}

function find_doctor($doctor_id)
{
    return db_one(
        "SELECT d.doctor_id, d.user_id, u.full_name, u.email, u.phone, d.department_id, d.license_no, d.specialization,
                d.qualification, d.experience_years, d.consultation_fee, d.gender, u.status
         FROM doctors d JOIN users u ON u.user_id = d.user_id WHERE d.doctor_id = ?",
        "i",
        [$doctor_id]
    );
}

function doctor_is_active($doctor_id)
{
    $doctor = find_doctor($doctor_id);
    return $doctor !== null && $doctor["status"] === "Active";
}

function validate_doctor($form, $password)
{
    $is_new = $form["doctor_id"] === 0;
    $errors = validate_contact($form, $form["user_id"]) + validate_staff_account($form, $password, $is_new);

    if (db_value("SELECT COUNT(*) FROM departments WHERE department_id = ?", "i", [(int) $form["department_id"]]) == 0) {
        $errors["department_id"] = "Choose a department.";
    }
    if (!preg_match("/^[A-Za-z0-9-]{5,30}$/", $form["license_no"])) {
        $errors["license_no"] = "Use 5 to 30 letters, digits or hyphens, e.g. BMDC-A-12345.";
    } elseif (db_value("SELECT COUNT(*) FROM doctors WHERE license_no = ? AND doctor_id <> ?", "si", [$form["license_no"], $form["doctor_id"]]) > 0) {
        $errors["license_no"] = "Another doctor already has this licence number.";
    }
    if (mb_strlen($form["specialization"]) < 3 || mb_strlen($form["specialization"]) > 100) {
        $errors["specialization"] = "Use 3 to 100 characters.";
    }
    if (!ctype_digit((string) $form["experience_years"]) || (int) $form["experience_years"] > 60) {
        $errors["experience_years"] = "Enter whole years between 0 and 60.";
    }
    if (!valid_number($form["consultation_fee"]) || $form["consultation_fee"] < 100 || $form["consultation_fee"] > 50000) {
        $errors["consultation_fee"] = "Enter a fee between 100 and 50,000.";
    }
    return $errors;
}

// Writes three tables, so a transaction saves everything or nothing.
function add_doctor($form, $password)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        $user_id = add_user($form, $password, "doctor");
        $doctor_id = db_exec(
            "INSERT INTO doctors (user_id, department_id, license_no, specialization, qualification, experience_years, consultation_fee, gender)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            "iisssids",
            [$user_id, $form["department_id"], $form["license_no"], $form["specialization"], $form["qualification"],
                $form["experience_years"], $form["consultation_fee"], $form["gender"]]
        );
        // First week: 09:00 to 17:00 with a lunch break, Friday off. Without
        // these rows nobody could book the new doctor.
        foreach (["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"] as $day) {
            db_exec(
                "INSERT INTO doctor_schedules (doctor_id, day_name, is_working, start_time, end_time, break_start, break_end)
                 VALUES (?, ?, ?, '09:00', '17:00', '13:00', '14:00')",
                "isi",
                [$doctor_id, $day, $day === "Friday" ? 0 : 1]
            );
        }
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function update_doctor($form, $password)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        update_user_contact($form["user_id"], $form);
        set_user_status($form["user_id"], $form["status"]);
        if ($password !== "") {
            set_user_password($form["user_id"], $password);
        }
        db_exec(
            "UPDATE doctors SET department_id = ?, license_no = ?, specialization = ?, qualification = ?,
                    experience_years = ?, consultation_fee = ?, gender = ? WHERE doctor_id = ?",
            "isssidsi",
            [$form["department_id"], $form["license_no"], $form["specialization"], $form["qualification"],
                $form["experience_years"], $form["consultation_fee"], $form["gender"], $form["doctor_id"]]
        );
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
