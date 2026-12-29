<?php
/* AuditLog.php - model for "audit_logs": who did what, and when. */

function audit_log($action, $details)
{
    $user_id = current_user_id() ?: null;      // null when nobody is signed in
    db_exec("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)", "iss", [$user_id, $action, $details]);
}

// $from and $to are dates, or "" for no limit.
function search_audit_log($user, $action, $from, $to)
{
    $sql = "SELECT l.log_id, l.action, l.details, l.created_at, u.full_name, u.role
            FROM audit_logs l LEFT JOIN users u ON u.user_id = l.user_id
            WHERE 1 = 1";
    $types = "";
    $params = [];
    if ($user !== "") {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
        $types .= "ss";
        array_push($params, "%$user%", "%$user%");
    }
    if ($action !== "") {
        $sql .= " AND l.action = ?";
        $types .= "s";
        $params[] = $action;
    }
    if ($from !== "") {
        $sql .= " AND DATE(l.created_at) >= ?";
        $types .= "s";
        $params[] = $from;
    }
    if ($to !== "") {
        $sql .= " AND DATE(l.created_at) <= ?";
        $types .= "s";
        $params[] = $to;
    }
    return db_all($sql . " ORDER BY l.created_at DESC, l.log_id DESC", $types, $params);
}

function audit_actions()
{
    return db_all("SELECT DISTINCT action FROM audit_logs ORDER BY action");
}

function latest_activity($limit)
{
    return db_all(
        "SELECT l.action, l.details, l.created_at, u.full_name
         FROM audit_logs l LEFT JOIN users u ON u.user_id = l.user_id
         ORDER BY l.created_at DESC, l.log_id DESC LIMIT ?",
        "i",
        [$limit]
    );
}
