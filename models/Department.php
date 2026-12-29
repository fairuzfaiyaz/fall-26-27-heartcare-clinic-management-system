<?php
/* Department.php - model for the "departments" table. */

// All departments with the number of doctors in each.
function all_departments()
{
    return db_all(
        "SELECT dep.*, COUNT(d.doctor_id) AS doctor_count
         FROM departments dep LEFT JOIN doctors d ON d.department_id = dep.department_id
         GROUP BY dep.department_id
         ORDER BY dep.name"
    );
}

function find_department($id)
{
    return db_one("SELECT department_id, name, description, status FROM departments WHERE department_id = ?", "i", [$id]);
}

// $form["department_id"] is 0 for a new department.
function validate_department($form)
{
    $errors = [];
    if (!preg_match("/^[A-Za-z][A-Za-z &\-]{2,79}$/", $form["name"])) {
        $errors["name"] = "Use 3 to 80 letters, spaces, hyphens or &.";
    } elseif (db_value("SELECT COUNT(*) FROM departments WHERE name = ? AND department_id <> ?", "si", [$form["name"], $form["department_id"]]) > 0) {
        $errors["name"] = "A department with this name already exists.";
    }
    if (mb_strlen($form["description"]) < 10 || mb_strlen($form["description"]) > 255) {
        $errors["description"] = "Write a description of 10 to 255 characters.";
    }
    if (!in_array($form["status"], ["Active", "Inactive"])) {
        $errors["status"] = "Choose a status.";
    }
    return $errors;
}

function add_department($form)
{
    db_exec(
        "INSERT INTO departments (name, description, status) VALUES (?, ?, ?)",
        "sss",
        [$form["name"], $form["description"], $form["status"]]
    );
}

function update_department($form)
{
    db_exec(
        "UPDATE departments SET name = ?, description = ?, status = ? WHERE department_id = ?",
        "sssi",
        [$form["name"], $form["description"], $form["status"], $form["department_id"]]
    );
}

function set_department_status($id, $status)
{
    db_exec("UPDATE departments SET status = ? WHERE department_id = ?", "si", [$status, $id]);
}
