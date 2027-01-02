<?php
/* LabOrder.php - model for "lab_orders" and "lab_order_items": ordering
   tests (doctor) and reading one order (doctor, patient and lab). */
require_once __DIR__ . "/Billing.php";

// One order with patient, doctor and tests, for the printable report.
function load_lab_order($order_id)
{
    $order = db_one(
        "SELECT o.*, pu.full_name AS patient, pu.phone AS patient_phone, p.date_of_birth, p.gender,
                du.full_name AS doctor, dep.name AS department
         FROM lab_orders o
         JOIN patients p ON p.patient_id = o.patient_id JOIN users pu ON pu.user_id = p.user_id
         JOIN doctors d ON d.doctor_id = o.doctor_id JOIN users du ON du.user_id = d.user_id
         JOIN departments dep ON dep.department_id = d.department_id
         WHERE o.order_id = ?",
        "i",
        [$order_id]
    );
    if ($order !== null) {
        $order["items"] = db_all(
            "SELECT i.*, t.name, t.unit, t.normal_min, t.normal_max, t.sample_type, tu.full_name AS technician
             FROM lab_order_items i
             JOIN lab_tests t ON t.test_id = i.test_id
             LEFT JOIN lab_technicians lt ON lt.technician_id = i.technician_id
             LEFT JOIN users tu ON tu.user_id = lt.user_id
             WHERE i.order_id = ? ORDER BY i.item_id",
            "i",
            [$order_id]
        );
    }
    return $order;
}

/* ---------- Used by the doctor pages ---------- */

function doctor_lab_orders($doctor_id)
{
    return db_all(
        "SELECT o.order_id, o.created_at, o.priority, o.status, o.patient_id, u.full_name,
                GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ') AS tests,
                SUM(i.result_value IS NOT NULL) AS done, COUNT(*) AS total,
                SUM(i.result_flag IN ('Low', 'High')) AS abnormal
         FROM lab_orders o
         JOIN lab_order_items i ON i.order_id = o.order_id JOIN lab_tests t ON t.test_id = i.test_id
         JOIN patients p ON p.patient_id = o.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE o.doctor_id = ?
         GROUP BY o.order_id, o.created_at, o.priority, o.status, o.patient_id, u.full_name
         ORDER BY o.created_at DESC",
        "i",
        [$doctor_id]
    );
}

// Orders that came back in the last 7 days, for the dashboard.
function doctor_new_results($doctor_id)
{
    return db_all(
        "SELECT o.order_id, o.completed_at, u.full_name, o.patient_id,
                SUM(i.result_flag IN ('Low', 'High')) AS abnormal, COUNT(*) AS tests
         FROM lab_orders o JOIN lab_order_items i ON i.order_id = o.order_id
         JOIN patients p ON p.patient_id = o.patient_id JOIN users u ON u.user_id = p.user_id
         WHERE o.doctor_id = ? AND o.status = 'Completed' AND o.completed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY o.order_id, o.completed_at, u.full_name, o.patient_id
         ORDER BY o.completed_at DESC LIMIT 5",
        "i",
        [$doctor_id]
    );
}

function lab_order_of_visit($appointment_id)
{
    return db_value("SELECT order_id FROM lab_orders WHERE appointment_id = ? AND status <> 'Cancelled' ORDER BY order_id DESC LIMIT 1", "i", [$appointment_id]);
}

function active_lab_tests()
{
    return db_all("SELECT test_id, name, category, sample_type, price FROM lab_tests WHERE status = 'Active' ORDER BY category, name");
}

// Keeps the active tests of the catalogue whose numbers were ticked.
function chosen_lab_tests($test_ids)
{
    $chosen = [];
    foreach (active_lab_tests() as $test) {
        if (in_array($test["test_id"], $test_ids)) {
            $chosen[] = $test;
        }
    }
    return $chosen;
}

function validate_lab_order($form, $chosen, $appointment)
{
    $errors = [];
    if (!can_write_for($appointment)) {
        $errors["appointment_id"] = "Choose one of your confirmed or completed appointments.";
    }
    if (!in_array($form["priority"], ["Normal", "Urgent", "Emergency"])) {
        $errors["priority"] = "Choose a priority.";
    }
    if (mb_strlen($form["clinical_notes"]) > 255) {
        $errors["clinical_notes"] = "Use up to 255 characters.";
    }
    if (count($chosen) === 0) {
        $errors["tests"] = "Select at least one test.";
    }
    return $errors;
}

// Order, tests and invoice together. The price is copied into the order,
// so a later price change in the catalogue does not change old orders.
function create_lab_order($form, $chosen, $patient_id, $doctor_id)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        $order_id = db_exec(
            "INSERT INTO lab_orders (patient_id, doctor_id, appointment_id, priority, clinical_notes) VALUES (?, ?, ?, ?, ?)",
            "iiiss",
            [$patient_id, $doctor_id, $form["appointment_id"], $form["priority"], $form["clinical_notes"]]
        );
        $invoice_lines = [];
        foreach ($chosen as $test) {
            db_exec("INSERT INTO lab_order_items (order_id, test_id, price) VALUES (?, ?, ?)", "iid", [$order_id, $test["test_id"], $test["price"]]);
            $invoice_lines[] = ["Lab test - " . $test["name"], $test["price"]];
        }
        create_invoice($patient_id, null, $order_id, $invoice_lines);
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
    return $order_id;
}

// Only while the lab has not started. The unpaid invoice is cancelled too.
function cancel_lab_order($order_id, $doctor_id)
{
    $changed = db_exec(
        "UPDATE lab_orders SET status = 'Cancelled' WHERE order_id = ? AND doctor_id = ? AND status = 'Pending'",
        "ii",
        [$order_id, $doctor_id]
    );
    if ($changed > 0) {
        db_exec("UPDATE invoices SET status = 'Cancelled' WHERE lab_order_id = ? AND status = 'Unpaid'", "i", [$order_id]);
    }
    return $changed > 0;
}
