<?php
/* LabTechnician.php - model for "lab_technicians": one row here and one
   row in "users" for each technician. */

function all_technicians()
{
    return db_all(
        "SELECT t.technician_id, u.full_name, u.email, u.phone, u.status, u.last_login, t.qualification, t.shift,
                (SELECT COUNT(*) FROM lab_order_items i WHERE i.technician_id = t.technician_id) AS results
         FROM lab_technicians t JOIN users u ON u.user_id = t.user_id
         ORDER BY u.full_name"
    );
}

function find_technician($technician_id)
{
    return db_one(
        "SELECT t.technician_id, t.user_id, u.full_name, u.email, u.phone, t.qualification, t.shift, t.gender, u.status
         FROM lab_technicians t JOIN users u ON u.user_id = t.user_id WHERE t.technician_id = ?",
        "i",
        [$technician_id]
    );
}

function validate_technician($form, $password)
{
    $is_new = $form["technician_id"] === 0;
    $errors = validate_contact($form, $form["user_id"]) + validate_staff_account($form, $password, $is_new);
    if (!in_array($form["shift"], ["Morning", "Evening", "Night"])) {
        $errors["shift"] = "Choose a shift.";
    }
    return $errors;
}

function add_technician($form, $password)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        $user_id = add_user($form, $password, "labtech");
        db_exec(
            "INSERT INTO lab_technicians (user_id, qualification, shift, gender) VALUES (?, ?, ?, ?)",
            "isss",
            [$user_id, $form["qualification"], $form["shift"], $form["gender"]]
        );
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function update_technician($form, $password)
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
            "UPDATE lab_technicians SET qualification = ?, shift = ?, gender = ? WHERE technician_id = ?",
            "sssi",
            [$form["qualification"], $form["shift"], $form["gender"], $form["technician_id"]]
        );
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}
