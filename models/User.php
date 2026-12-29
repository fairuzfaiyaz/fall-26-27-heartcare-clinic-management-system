<?php
/* User.php - model for the "users" table: every account of all four roles. */

function find_user_by_email($email)
{
    return db_one("SELECT user_id, full_name, email, password_hash, role, status FROM users WHERE email = ?", "s", [$email]);
}

// "Active", "Inactive", or null when the account does not exist.
function find_user_status($user_id)
{
    return db_value("SELECT status FROM users WHERE user_id = ?", "i", [$user_id]);
}

// $except_user_id skips the account that is being edited.
function email_taken($email, $except_user_id = 0)
{
    return db_value("SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?", "si", [$email, $except_user_id]) > 0;
}

function phone_taken($phone, $except_user_id = 0)
{
    return db_value("SELECT COUNT(*) FROM users WHERE phone = ? AND user_id <> ?", "si", [$phone, $except_user_id]) > 0;
}

function save_last_login($user_id)
{
    db_exec("UPDATE users SET last_login = NOW() WHERE user_id = ?", "i", [$user_id]);
}

/* ---------- Used by the admin pages and the profile pages ---------- */

function find_account($user_id)
{
    return db_one("SELECT user_id, full_name, email, phone, status, created_at, last_login FROM users WHERE user_id = ?", "i", [$user_id]);
}

// Name, email and phone are the same in every account form.
function validate_contact($form, $user_id)
{
    $errors = [];
    if (!valid_name($form["full_name"])) {
        $errors["full_name"] = "Enter the full name (letters, spaces, dots or hyphens).";
    }
    if (!valid_email($form["email"]) || strlen($form["email"]) > 150) {
        $errors["email"] = "Enter a valid email address.";
    } elseif (email_taken($form["email"], $user_id)) {
        $errors["email"] = "This email is already used by another account.";
    }
    if (!valid_phone($form["phone"])) {
        $errors["phone"] = "Enter an 11-digit mobile number starting with 01.";
    } elseif (phone_taken($form["phone"], $user_id)) {
        $errors["phone"] = "This phone number is already used by another account.";
    }
    return $errors;
}

// Gender, status and password of a staff account. An empty password is
// fine while editing: it keeps the old one.
function validate_staff_account($form, $password, $is_new)
{
    $errors = [];
    if (!in_array($form["gender"], ["Male", "Female", "Other"])) {
        $errors["gender"] = "Choose a gender.";
    }
    if (!in_array($form["status"], ["Active", "Inactive"])) {
        $errors["status"] = "Choose a status.";
    }
    if (mb_strlen($form["qualification"]) > 150) {
        $errors["qualification"] = "Use up to 150 characters.";
    }
    if (($is_new || $password !== "") && !valid_password($password)) {
        $errors["password"] = "Use at least 8 characters with at least one letter and one number.";
    }
    return $errors;
}

function add_user($form, $password, $role)
{
    return db_exec(
        "INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)",
        "ssssss",
        [$form["full_name"], $form["email"], $form["phone"], password_hash($password, PASSWORD_DEFAULT), $role, $form["status"]]
    );
}

function update_user_contact($user_id, $form)
{
    db_exec(
        "UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?",
        "sssi",
        [$form["full_name"], $form["email"], $form["phone"], $user_id]
    );
}

function set_user_status($user_id, $status)
{
    db_exec("UPDATE users SET status = ? WHERE user_id = ?", "si", [$status, $user_id]);
}

function set_user_password($user_id, $password)
{
    db_exec("UPDATE users SET password_hash = ? WHERE user_id = ?", "si", [password_hash($password, PASSWORD_DEFAULT), $user_id]);
}

// The "Change password" card on every profile page.
function validate_password_change($user_id, $current, $new, $confirm)
{
    $errors = [];
    $hash = db_value("SELECT password_hash FROM users WHERE user_id = ?", "i", [$user_id]);
    if (!password_verify($current, $hash)) {
        $errors["current_password"] = "Your current password is not correct.";
    }
    if (!valid_password($new)) {
        $errors["new_password"] = "Use at least 8 characters with at least one letter and one number.";
    } elseif ($new === $current) {
        $errors["new_password"] = "Choose a password different from the current one.";
    }
    if ($confirm !== $new) {
        $errors["confirm_password"] = "The passwords do not match.";
    }
    return $errors;
}
