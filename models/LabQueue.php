<?php
/* LabQueue.php - the orders as the laboratory sees them: the queue,
   collecting the sample, the dashboard numbers and the report list. */

function my_technician_id()
{
    return (int) db_value("SELECT technician_id FROM lab_technicians WHERE user_id = ?", "i", [current_user_id()]);
}

// The four cards of the dashboard. api/lab-counts.php sends them as JSON.
function lab_counts()
{
    $row = db_one(
        "SELECT SUM(status = 'Pending') AS pending, SUM(status = 'Processing') AS processing,
                SUM(status IN ('Pending', 'Processing') AND priority IN ('Urgent', 'Emergency')) AS urgent,
                SUM(status = 'Completed' AND DATE(completed_at) = CURDATE()) AS done_today
         FROM lab_orders"
    );
    return array_map("intval", $row);          // SUM() gives text, or null without rows
}

// The queue with its filters. $status: "" for open orders, "all", or one status.
function search_lab_orders($text, $status, $priority)
{
    $sql = "SELECT o.order_id, o.priority, o.status, o.created_at, o.clinical_notes, o.patient_id,
                   pu.full_name AS patient, du.full_name AS doctor,
                   GROUP_CONCAT(t.name SEPARATOR ', ') AS tests, COUNT(i.item_id) AS test_count,
                   SUM(i.result_value IS NOT NULL) AS done
            FROM lab_orders o
            JOIN patients p ON p.patient_id = o.patient_id JOIN users pu ON pu.user_id = p.user_id
            JOIN doctors d ON d.doctor_id = o.doctor_id JOIN users du ON du.user_id = d.user_id
            JOIN lab_order_items i ON i.order_id = o.order_id JOIN lab_tests t ON t.test_id = i.test_id
            WHERE 1 = 1";
    $types = "";
    $params = [];
    if ($text !== "") {
        $number = (int) preg_replace("/\D/", "", $text);      // "LAB-00012" becomes 12
        $sql .= " AND (pu.full_name LIKE ? OR o.order_id = ? OR o.patient_id = ?)";
        $types .= "sii";
        array_push($params, "%$text%", $number, $number);
    }
    if ($status === "") {
        $sql .= " AND o.status IN ('Pending', 'Processing')";
    } elseif ($status !== "all") {
        $sql .= " AND o.status = ?";
        $types .= "s";
        $params[] = $status;
    }
    if ($priority !== "") {
        $sql .= " AND o.priority = ?";
        $types .= "s";
        $params[] = $priority;
    }
    $sql .= " GROUP BY o.order_id, o.priority, o.status, o.created_at, o.clinical_notes, o.patient_id, pu.full_name, du.full_name
              ORDER BY (o.status IN ('Pending', 'Processing')) DESC, FIELD(o.priority, 'Emergency', 'Urgent', 'Normal'), o.created_at";
    return db_all($sql, $types, $params);
}

// Pending -> Processing. False when the order is not waiting for a sample.
function collect_sample($order_id)
{
    $changed = db_exec("UPDATE lab_orders SET status = 'Processing' WHERE order_id = ? AND status = 'Pending'", "i", [$order_id]);
    if ($changed === 0) {
        return false;
    }
    db_exec("UPDATE lab_order_items SET sample_date = CURDATE() WHERE order_id = ? AND sample_date IS NULL", "i", [$order_id]);
    audit_log("Status Change", "Sample collected for " . order_code($order_id));
    return true;
}

// Finished reports, or every order that is not cancelled with $show_all.
function search_lab_reports($text, $show_all)
{
    $sql = "SELECT o.order_id, o.status, o.priority, o.created_at, o.completed_at, o.patient_id,
                   pu.full_name AS patient, du.full_name AS doctor,
                   GROUP_CONCAT(t.name SEPARATOR ', ') AS tests, SUM(i.result_flag IN ('Low', 'High')) AS abnormal
            FROM lab_orders o
            JOIN patients p ON p.patient_id = o.patient_id JOIN users pu ON pu.user_id = p.user_id
            JOIN doctors d ON d.doctor_id = o.doctor_id JOIN users du ON du.user_id = d.user_id
            JOIN lab_order_items i ON i.order_id = o.order_id JOIN lab_tests t ON t.test_id = i.test_id
            WHERE " . ($show_all ? "o.status <> 'Cancelled'" : "o.status = 'Completed'");
    $types = "";
    $params = [];
    if ($text !== "") {
        $number = (int) preg_replace("/\D/", "", $text);
        $sql .= " AND (pu.full_name LIKE ? OR pu.phone = ? OR o.order_id = ? OR o.patient_id = ?)";
        $types .= "ssii";
        array_push($params, "%$text%", $text, $number, $number);
    }
    $sql .= " GROUP BY o.order_id, o.status, o.priority, o.created_at, o.completed_at, o.patient_id, pu.full_name, du.full_name
              ORDER BY COALESCE(o.completed_at, o.created_at) DESC";
    return db_all($sql, $types, $params);
}

/* ---------- The charts of the dashboard ---------- */

function most_ordered_tests()
{
    return db_all(
        "SELECT t.name, COUNT(*) AS total FROM lab_order_items i
         JOIN lab_orders o ON o.order_id = i.order_id JOIN lab_tests t ON t.test_id = i.test_id
         WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND o.status <> 'Cancelled'
         GROUP BY t.test_id, t.name ORDER BY total DESC LIMIT 5"
    );
}

// The catalogue, with how often each test was done in the last 30 days.
function lab_catalogue()
{
    return db_all(
        "SELECT t.*,
                (SELECT COUNT(*) FROM lab_order_items i WHERE i.test_id = t.test_id AND i.result_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS done_30
         FROM lab_tests t ORDER BY t.category, t.name"
    );
}
