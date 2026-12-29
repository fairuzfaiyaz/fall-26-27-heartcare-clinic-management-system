<?php
/* ==========================================================================
   Report.php - the numbers of the admin dashboard and the monthly report.
   MySQL does the counting (COUNT, SUM, GROUP BY). Each function returns one
   array, and the controller turns its keys into variables for the view.
   ========================================================================== */

// The four cards at the top of the dashboard.
function dashboard_totals()
{
    $patient_count = db_value("SELECT COUNT(*) FROM patients");
    $new_patients = db_value("SELECT COUNT(*) FROM users WHERE role = 'patient' AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    $doctor_count = db_value("SELECT COUNT(*) FROM doctors d JOIN users u ON u.user_id = d.user_id WHERE u.status = 'Active'");
    $department_count = db_value("SELECT COUNT(*) FROM departments WHERE status = 'Active'");
    $today_count = db_value("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE() AND status <> 'Cancelled'");
    $today_pending = db_value("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE() AND status = 'Pending'");
    $month_revenue = db_value(
        "SELECT COALESCE(SUM(ii.amount), 0) FROM invoices i JOIN invoice_items ii ON ii.invoice_id = i.invoice_id
         WHERE i.status = 'Paid' AND i.paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
    );
    $unpaid_total = db_value(
        "SELECT COALESCE(SUM(ii.amount), 0) FROM invoices i JOIN invoice_items ii ON ii.invoice_id = i.invoice_id WHERE i.status = 'Unpaid'"
    );

    return compact("patient_count", "new_patients", "doctor_count", "department_count",
        "today_count", "today_pending", "month_revenue", "unpaid_total");
}

// The three bar charts of the dashboard.
function dashboard_charts()
{
    // The last six months, oldest first: ["2026-07" => "Jul", ...]
    $months = [];
    for ($i = 5; $i >= 0; $i--) {
        $time = strtotime("first day of -$i month");
        $months[date("Y-m", $time)] = date("M", $time);
    }
    $six_months_ago = array_key_first($months) . "-01";

    $appointments_by_month = array_fill_keys(array_keys($months), 0);
    $rows = db_all(
        "SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS ym, COUNT(*) AS total
         FROM appointments WHERE status <> 'Cancelled' AND appointment_date >= ? AND appointment_date <= CURDATE()
         GROUP BY ym",
        "s",
        [$six_months_ago]
    );
    foreach ($rows as $row) {
        $appointments_by_month[$row["ym"]] = (int) $row["total"];
    }

    $revenue_by_month = array_fill_keys(array_keys($months), 0);
    $rows = db_all(
        "SELECT DATE_FORMAT(i.paid_at, '%Y-%m') AS ym, SUM(ii.amount) AS total
         FROM invoices i JOIN invoice_items ii ON ii.invoice_id = i.invoice_id
         WHERE i.status = 'Paid' AND i.paid_at >= ?
         GROUP BY ym",
        "s",
        [$six_months_ago]
    );
    foreach ($rows as $row) {
        $revenue_by_month[$row["ym"]] = (float) $row["total"];
    }

    $by_department = db_all(
        "SELECT dep.name, COUNT(a.appointment_id) AS total
         FROM departments dep
         LEFT JOIN doctors d ON d.department_id = dep.department_id
         LEFT JOIN appointments a ON a.doctor_id = d.doctor_id AND a.status <> 'Cancelled' AND a.appointment_date >= ?
         GROUP BY dep.department_id, dep.name
         ORDER BY total DESC",
        "s",
        [$six_months_ago]
    );
    $max_department = max(array_column($by_department, "total") ?: [0]);

    return compact("months", "appointments_by_month", "revenue_by_month", "by_department", "max_department");
}

function todays_appointments()
{
    return db_all(
        "SELECT a.appointment_id, a.start_time, a.status, pu.full_name AS patient, a.patient_id,
                du.full_name AS doctor, dep.name AS department
         FROM appointments a
         JOIN patients p ON p.patient_id = a.patient_id JOIN users pu ON pu.user_id = p.user_id
         JOIN doctors d ON d.doctor_id = a.doctor_id JOIN users du ON du.user_id = d.user_id
         JOIN departments dep ON dep.department_id = d.department_id
         WHERE a.appointment_date = CURDATE()
         ORDER BY a.start_time"
    );
}

// Everything on the monthly report. $month looks like "2026-12".
function monthly_report($month)
{
    $start = $month . "-01";
    $end = date("Y-m-t", strtotime($start));          // last day of the month
    $label = date("F Y", strtotime($start));
    $range = [$start, $end];

    $appointments = db_value("SELECT COUNT(*) FROM appointments WHERE appointment_date BETWEEN ? AND ?", "ss", $range);
    $completed = db_value("SELECT COUNT(*) FROM appointments WHERE status = 'Completed' AND appointment_date BETWEEN ? AND ?", "ss", $range);
    $cancelled = db_value("SELECT COUNT(*) FROM appointments WHERE status = 'Cancelled' AND appointment_date BETWEEN ? AND ?", "ss", $range);
    $new_patients = db_value("SELECT COUNT(*) FROM users WHERE role = 'patient' AND DATE(created_at) BETWEEN ? AND ?", "ss", $range);
    $revenue = db_value(
        "SELECT COALESCE(SUM(ii.amount), 0) FROM invoices i JOIN invoice_items ii ON ii.invoice_id = i.invoice_id
         WHERE i.status = 'Paid' AND DATE(i.paid_at) BETWEEN ? AND ?",
        "ss",
        $range
    );
    $outstanding = db_value(
        "SELECT COALESCE(SUM(ii.amount), 0) FROM invoices i JOIN invoice_items ii ON ii.invoice_id = i.invoice_id
         WHERE i.status = 'Unpaid' AND i.issue_date BETWEEN ? AND ?",
        "ss",
        $range
    );
    $lab_orders = db_value("SELECT COUNT(*) FROM lab_orders WHERE status <> 'Cancelled' AND DATE(created_at) BETWEEN ? AND ?", "ss", $range);

    // Revenue by doctor (consultation fees paid in this month)
    $by_doctor = db_all(
        "SELECT u.full_name, COUNT(DISTINCT i.invoice_id) AS invoices, SUM(ii.amount) AS total
         FROM invoices i
         JOIN invoice_items ii ON ii.invoice_id = i.invoice_id
         JOIN appointments a ON a.appointment_id = i.appointment_id
         JOIN doctors d ON d.doctor_id = a.doctor_id JOIN users u ON u.user_id = d.user_id
         WHERE i.status = 'Paid' AND DATE(i.paid_at) BETWEEN ? AND ?
         GROUP BY d.doctor_id, u.full_name
         ORDER BY total DESC",
        "ss",
        $range
    );

    // Five busiest doctors
    $busiest = db_all(
        "SELECT u.full_name, dep.name AS department, COUNT(*) AS total,
                SUM(a.status = 'Completed') AS completed
         FROM appointments a
         JOIN doctors d ON d.doctor_id = a.doctor_id JOIN users u ON u.user_id = d.user_id
         JOIN departments dep ON dep.department_id = d.department_id
         WHERE a.status <> 'Cancelled' AND a.appointment_date BETWEEN ? AND ?
         GROUP BY d.doctor_id, u.full_name, dep.name
         ORDER BY total DESC LIMIT 5",
        "ss",
        $range
    );
    $max_busy = max(array_column($busiest, "total") ?: [0]);

    // Most ordered tests, and how many results were outside the normal range
    $tests = db_all(
        "SELECT t.name, COUNT(*) AS ordered,
                SUM(i.result_value IS NOT NULL) AS with_result,
                SUM(i.result_flag IN ('Low', 'High')) AS abnormal
         FROM lab_order_items i
         JOIN lab_orders o ON o.order_id = i.order_id
         JOIN lab_tests t ON t.test_id = i.test_id
         WHERE o.status <> 'Cancelled' AND DATE(o.created_at) BETWEEN ? AND ?
         GROUP BY t.test_id, t.name
         ORDER BY ordered DESC, t.name",
        "ss",
        $range
    );
    $total_results = array_sum(array_column($tests, "with_result"));
    $total_abnormal = array_sum(array_column($tests, "abnormal"));
    $abnormal_rate = $total_results > 0 ? round($total_abnormal / $total_results * 100) : 0;

    $has_data = $appointments > 0 || $revenue > 0 || $new_patients > 0;

    return compact("label", "appointments", "completed", "cancelled", "new_patients", "revenue", "outstanding",
        "lab_orders", "by_doctor", "busiest", "max_busy", "tests", "total_results", "abnormal_rate", "has_data");
}
