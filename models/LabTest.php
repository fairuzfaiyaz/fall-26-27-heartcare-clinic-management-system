<?php
/* LabTest.php - model for "lab_tests", the catalogue of the laboratory. */

function all_lab_tests()
{
    return db_all(
        "SELECT t.*, (SELECT COUNT(*) FROM lab_order_items i WHERE i.test_id = t.test_id) AS times_ordered
         FROM lab_tests t ORDER BY t.category, t.name"
    );
}

function find_lab_test($id)
{
    return db_one("SELECT * FROM lab_tests WHERE test_id = ?", "i", [$id]);
}

// $form["test_id"] is 0 for a new test.
function validate_lab_test($form)
{
    $errors = [];
    if (mb_strlen($form["name"]) < 2 || mb_strlen($form["name"]) > 100) {
        $errors["name"] = "Test name is required (2 to 100 characters).";
    } elseif (db_value("SELECT COUNT(*) FROM lab_tests WHERE name = ? AND test_id <> ?", "si", [$form["name"], $form["test_id"]]) > 0) {
        $errors["name"] = "A test with this name already exists.";
    }
    if ($form["category"] === "" || mb_strlen($form["category"]) > 50) {
        $errors["category"] = "Category is required (up to 50 characters).";
    }
    if ($form["sample_type"] === "" || mb_strlen($form["sample_type"]) > 50) {
        $errors["sample_type"] = "Sample type is required (up to 50 characters).";
    }
    if ($form["unit"] === "" || mb_strlen($form["unit"]) > 20) {
        $errors["unit"] = "Unit is required, e.g. mg/dL (up to 20 characters).";
    }
    if (!valid_number($form["normal_max"]) || $form["normal_max"] > 1000000) {
        $errors["normal_max"] = "Enter a number up to 1,000,000.";
    }
    if (!valid_number($form["normal_min"]) || $form["normal_min"] < 0) {
        $errors["normal_min"] = "Enter 0 or a positive number.";
    } elseif (!isset($errors["normal_max"]) && $form["normal_min"] >= $form["normal_max"]) {
        $errors["normal_min"] = "Minimum must be lower than the maximum.";
    }
    if (!valid_number($form["price"]) || $form["price"] <= 0 || $form["price"] > 1000000) {
        $errors["price"] = "Enter a price greater than 0, up to 1,000,000.";
    }
    if (!in_array($form["status"], ["Active", "Inactive"])) {
        $errors["status"] = "Choose a status.";
    }
    return $errors;
}

function add_lab_test($form)
{
    db_exec(
        "INSERT INTO lab_tests (name, category, sample_type, unit, normal_min, normal_max, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        "ssssddds",
        [$form["name"], $form["category"], $form["sample_type"], $form["unit"], $form["normal_min"], $form["normal_max"], $form["price"], $form["status"]]
    );
}

function update_lab_test($form)
{
    db_exec(
        "UPDATE lab_tests SET name = ?, category = ?, sample_type = ?, unit = ?, normal_min = ?, normal_max = ?, price = ?, status = ? WHERE test_id = ?",
        "ssssdddsi",
        [$form["name"], $form["category"], $form["sample_type"], $form["unit"], $form["normal_min"], $form["normal_max"], $form["price"], $form["status"], $form["test_id"]]
    );
}

function set_lab_test_status($id, $status)
{
    db_exec("UPDATE lab_tests SET status = ? WHERE test_id = ?", "si", [$status, $id]);
}
