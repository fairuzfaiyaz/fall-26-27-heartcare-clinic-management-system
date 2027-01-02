<?php
/* LabResult.php - the results inside "lab_order_items": checking, saving
   and listing them. */

// Low, Normal or High compared with the normal range of the test.
function result_flag($value, $min, $max)
{
    if ($value < $min) {
        return "Low";
    }
    if ($value > $max) {
        return "High";
    }
    return "Normal";
}

// $values and $remarks have one entry for each item_id. An empty box means
// "not ready yet", but a saved result cannot be removed.
function validate_results($items, $values, $remarks)
{
    $errors = [];
    foreach ($items as $item) {
        $id = $item["item_id"];
        $value = $values[$id] ?? "";
        if ($value === "" && $item["result_value"] !== null) {
            $errors["result[$id]"] = "A saved result cannot be removed. Enter the corrected value.";
        } elseif ($value === "" && ($remarks[$id] ?? "") !== "") {
            $errors["result[$id]"] = "Enter the result too, or clear the remarks.";
        } elseif ($value !== "" && (!valid_number($value) || $value < 0 || $value > 99999)) {
            $errors["result[$id]"] = "Enter a number from 0 to 99999.";
        }
        if (mb_strlen($remarks[$id] ?? "") > 255) {
            $errors["remarks[$id]"] = "Use up to 255 characters.";
        }
    }
    return $errors;
}

// Only the new and the changed results, with their flags.
function changed_results($items, $values, $remarks)
{
    $changed = [];
    foreach ($items as $item) {
        $id = $item["item_id"];
        $value = $values[$id] ?? "";
        $remark = $remarks[$id] ?? "";
        $is_new = $value !== "" && $item["result_value"] === null;
        $is_other = $value !== "" && ((float) $value !== (float) $item["result_value"] || $remark !== (string) $item["remarks"]);
        if ($is_new || $is_other) {
            $changed[] = [
                "item_id" => $id,
                "value" => $value,
                "flag" => result_flag((float) $value, $item["normal_min"], $item["normal_max"]),
                "remarks" => $remark,
            ];
        }
    }
    return $changed;
}

// Saves the results. When no test is waiting any more, the order becomes
// Completed and the doctor and the patient can read the report.
// Returns the new status of the order.
function save_results($order_id, $changed, $technician_id)
{
    $conn = db_connect();
    mysqli_begin_transaction($conn);
    try {
        foreach ($changed as $result) {
            db_exec(
                "UPDATE lab_order_items
                 SET result_value = ?, result_flag = ?, remarks = ?, technician_id = ?, result_date = NOW(),
                     sample_date = COALESCE(sample_date, CURDATE())
                 WHERE item_id = ? AND order_id = ?",
                "dssiii",
                [$result["value"], $result["flag"], $result["remarks"], $technician_id, $result["item_id"], $order_id]
            );
        }
        $waiting = db_value("SELECT COUNT(*) FROM lab_order_items WHERE order_id = ? AND result_value IS NULL", "i", [$order_id]);
        $status = $waiting === 0 ? "Completed" : "Processing";
        db_exec(
            "UPDATE lab_orders SET status = ?, completed_at = " . ($waiting === 0 ? "NOW()" : "NULL") . " WHERE order_id = ?",
            "si",
            [$status, $order_id]
        );
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $error) {
        mysqli_rollback($conn);
        throw $error;
    }
    return $status;
}

// The last result of the same test of this patient, to compare with.
function previous_result($patient_id, $test_id, $order_id)
{
    return db_one(
        "SELECT i.result_value, i.result_flag, i.result_date
         FROM lab_order_items i JOIN lab_orders o ON o.order_id = i.order_id
         WHERE o.patient_id = ? AND i.test_id = ? AND i.order_id <> ? AND i.result_value IS NOT NULL
         ORDER BY i.result_date DESC LIMIT 1",
        "iii",
        [$patient_id, $test_id, $order_id]
    );
}

// Every entered result. $technician_id 0 means: of all technicians.
function search_results($text, $flag, $technician_id)
{
    $sql = "SELECT i.item_id, i.order_id, i.result_value, i.result_flag, i.remarks, i.result_date,
                   t.name, t.unit, t.normal_min, t.normal_max, pu.full_name AS patient, o.patient_id, tu.full_name AS technician
            FROM lab_order_items i
            JOIN lab_tests t ON t.test_id = i.test_id
            JOIN lab_orders o ON o.order_id = i.order_id
            JOIN patients p ON p.patient_id = o.patient_id JOIN users pu ON pu.user_id = p.user_id
            LEFT JOIN lab_technicians lt ON lt.technician_id = i.technician_id LEFT JOIN users tu ON tu.user_id = lt.user_id
            WHERE i.result_value IS NOT NULL";
    $types = "";
    $params = [];
    if ($text !== "") {
        $number = (int) preg_replace("/\D/", "", $text);
        $sql .= " AND (pu.full_name LIKE ? OR t.name LIKE ? OR i.order_id = ? OR o.patient_id = ?)";
        $types .= "ssii";
        array_push($params, "%$text%", "%$text%", $number, $number);
    }
    if ($flag !== "") {
        $sql .= " AND i.result_flag = ?";
        $types .= "s";
        $params[] = $flag;
    }
    if ($technician_id > 0) {
        $sql .= " AND i.technician_id = ?";
        $types .= "i";
        $params[] = $technician_id;
    }
    return db_all($sql . " ORDER BY i.result_date DESC, i.item_id DESC", $types, $params);
}

// ["Normal" => 30, "Low" => 2, "High" => 9], of all time or of this month.
function count_results_by_flag($only_this_month)
{
    $sql = "SELECT result_flag, COUNT(*) AS total FROM lab_order_items WHERE result_value IS NOT NULL";
    if ($only_this_month) {
        $sql .= " AND result_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
    }
    $rows = db_all($sql . " GROUP BY result_flag");
    return array_column($rows, "total", "result_flag") + ["Normal" => 0, "Low" => 0, "High" => 0];
}

function count_my_results_this_month($technician_id)
{
    return db_value(
        "SELECT COUNT(*) FROM lab_order_items WHERE technician_id = ? AND result_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
        "i",
        [$technician_id]
    );
}
