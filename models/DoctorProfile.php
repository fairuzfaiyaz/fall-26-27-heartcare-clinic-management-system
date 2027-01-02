<?php
/* DoctorProfile.php - what a doctor may see and change in the own profile.
   Department, licence and fee are changed by the admin only. */

function find_doctor_profile($doctor_id)
{
    return db_one(
        "SELECT u.full_name, u.email, u.phone, u.created_at, d.*, dep.name AS department,
                (SELECT COUNT(*) FROM appointments a WHERE a.doctor_id = d.doctor_id AND a.status = 'Completed') AS visits,
                (SELECT COUNT(DISTINCT a.patient_id) FROM appointments a WHERE a.doctor_id = d.doctor_id AND a.status = 'Completed') AS patients
         FROM doctors d JOIN users u ON u.user_id = d.user_id JOIN departments dep ON dep.department_id = d.department_id
         WHERE d.doctor_id = ?",
        "i",
        [$doctor_id]
    );
}

function validate_doctor_profile($form, $user_id)
{
    $errors = validate_contact($form, $user_id);
    if (!in_array($form["gender"], ["Male", "Female", "Other"])) {
        $errors["gender"] = "Choose a gender.";
    }
    if (mb_strlen($form["specialization"]) < 3 || mb_strlen($form["specialization"]) > 100) {
        $errors["specialization"] = "Use 3 to 100 characters.";
    }
    if (mb_strlen($form["qualification"]) > 150) {
        $errors["qualification"] = "Use up to 150 characters.";
    }
    if (!ctype_digit($form["experience_years"]) || (int) $form["experience_years"] > 60) {
        $errors["experience_years"] = "Enter whole years between 0 and 60.";
    }
    if (mb_strlen($form["bio"]) > 1000) {
        $errors["bio"] = "Use up to 1000 characters.";
    }
    return $errors;
}

function update_doctor_profile($form, $doctor_id, $user_id)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        update_user_contact($user_id, $form);
        db_exec(
            "UPDATE doctors SET gender = ?, specialization = ?, qualification = ?, experience_years = ?, bio = ? WHERE doctor_id = ?",
            "sssisi",
            [$form["gender"], $form["specialization"], $form["qualification"], $form["experience_years"], $form["bio"], $doctor_id]
        );
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
