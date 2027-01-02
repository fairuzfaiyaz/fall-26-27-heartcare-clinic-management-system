<?php
/* TechnicianProfile.php - the own details of a lab technician.
   Qualification and shift are changed by the admin only. */

function find_technician_profile($technician_id)
{
    return db_one(
        "SELECT u.full_name, u.email, u.phone, u.created_at, u.last_login, t.*,
                (SELECT COUNT(*) FROM lab_order_items i WHERE i.technician_id = t.technician_id) AS results
         FROM lab_technicians t JOIN users u ON u.user_id = t.user_id
         WHERE t.technician_id = ?",
        "i",
        [$technician_id]
    );
}

function validate_technician_profile($form, $user_id)
{
    $errors = validate_contact($form, $user_id);
    if (!in_array($form["gender"], ["Male", "Female", "Other"])) {
        $errors["gender"] = "Choose a gender.";
    }
    if (mb_strlen($form["address"]) > 255) {
        $errors["address"] = "Use up to 255 characters.";
    }
    return $errors;
}

function update_technician_profile($form, $technician_id, $user_id)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        update_user_contact($user_id, $form);
        db_exec("UPDATE lab_technicians SET gender = ?, address = ? WHERE technician_id = ?", "ssi", [$form["gender"], $form["address"], $technician_id]);
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
