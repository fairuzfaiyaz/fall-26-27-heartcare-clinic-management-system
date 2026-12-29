<?php
/* Patient.php - model for the "patients" table (the shared part: registration). */

// Checks the registration form. Returns [field name => message], empty when all is right.
function validate_registration($form, $password, $confirm, $terms)
{
    $errors = [];

    if ($form["full_name"] === "") {
        $errors["full_name"] = "Full name is required.";
    } elseif (!valid_name($form["full_name"])) {
        $errors["full_name"] = "Use letters, spaces, dots or hyphens only (2 to 100 characters).";
    }

    if ($form["email"] === "") {
        $errors["email"] = "Email address is required.";
    } elseif (!valid_email($form["email"])) {
        $errors["email"] = "Enter a valid email address.";
    } elseif (email_taken($form["email"])) {
        $errors["email"] = "An account with this email already exists.";
    }

    if ($form["phone"] === "") {
        $errors["phone"] = "Phone number is required.";
    } elseif (!valid_phone($form["phone"])) {
        $errors["phone"] = "Enter an 11-digit mobile number starting with 01.";
    } elseif (phone_taken($form["phone"])) {
        $errors["phone"] = "This phone number is already registered.";
    }

    if ($form["date_of_birth"] === "") {
        $errors["date_of_birth"] = "Date of birth is required.";
    } elseif (!valid_date($form["date_of_birth"]) || $form["date_of_birth"] >= date("Y-m-d")) {
        $errors["date_of_birth"] = "Enter a real date in the past.";
    } elseif (age($form["date_of_birth"]) > 120) {
        $errors["date_of_birth"] = "Please check the year of birth.";
    }

    if (!in_array($form["gender"], ["Male", "Female", "Other"])) {
        $errors["gender"] = "Please select a gender.";
    }

    if ($password === "") {
        $errors["password"] = "Password is required.";
    } elseif (!valid_password($password)) {
        $errors["password"] = "Use at least 8 characters with at least one letter and one number.";
    }
    if ($confirm !== $password) {
        $errors["confirm_password"] = "The passwords do not match.";
    }
    if (!$terms) {
        $errors["terms"] = "Please accept the terms and privacy policy.";
    }

    return $errors;
}

// One registration writes two rows: the login in "users" and the details in
// "patients". The transaction saves both, or none when something fails.
function add_patient($form, $password)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        $user_id = db_exec(
            "INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'patient')",
            "ssss",
            [$form["full_name"], $form["email"], $form["phone"], password_hash($password, PASSWORD_DEFAULT)]
        );
        db_exec(
            "INSERT INTO patients (user_id, date_of_birth, gender) VALUES (?, ?, ?)",
            "iss",
            [$user_id, $form["date_of_birth"], $form["gender"]]
        );
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;                          // handle_error() writes it to the log
    }
    return $user_id;
}

/* ---------- Used by the admin page "Patients" ---------- */

// Every patient with the number of visits and the unpaid amount.
function all_patients()
{
    return db_all(
        "SELECT p.patient_id, u.full_name, u.email, u.phone, u.status, u.created_at, p.date_of_birth, p.gender, p.blood_group,
                (SELECT COUNT(*) FROM appointments a WHERE a.patient_id = p.patient_id AND a.status = 'Completed') AS visits,
                (SELECT COALESCE(SUM(ii.amount), 0) FROM invoices i JOIN invoice_items ii ON ii.invoice_id = i.invoice_id
                  WHERE i.patient_id = p.patient_id AND i.status = 'Unpaid') AS balance
         FROM patients p JOIN users u ON u.user_id = p.user_id
         ORDER BY u.created_at DESC"
    );
}

function find_patient_account($patient_id)
{
    return db_one(
        "SELECT p.patient_id, u.user_id, u.full_name, u.email, u.status
         FROM patients p JOIN users u ON u.user_id = p.user_id WHERE p.patient_id = ?",
        "i",
        [$patient_id]
    );
}
