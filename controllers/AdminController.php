<?php
/* ==========================================================================
   AdminController.php - every address index.php?page=admin-...
   admin_page() checks the role once for all admin pages, then calls the
   function of the page. The pages themselves are in this file and in
   AdminStaffController.php and AdminClinicController.php.
   ========================================================================== */
require_once __DIR__ . "/../models/Report.php";
require_once __DIR__ . "/PasswordController.php";
require_once __DIR__ . "/AdminStaffController.php";
require_once __DIR__ . "/AdminClinicController.php";

function admin_page($page)
{
    require_role("admin");

    switch ($page) {
        case "admin-dashboard":
            admin_dashboard();
            break;
        case "admin-departments":
            admin_departments();
            break;
        case "admin-doctors":
            admin_doctors();
            break;
        case "admin-technicians":
            admin_technicians();
            break;
        case "admin-patients":
            admin_patients();
            break;
        case "admin-tests":
            admin_tests();
            break;
        case "admin-appointments":
            admin_appointments();
            break;
        case "admin-reports":
            admin_reports();
            break;
        case "admin-audit-log":
            admin_audit_log();
            break;
        case "admin-profile":
            admin_profile();
            break;
        default:
            show_error_page(404, "Page not found", "There is no page at this address.");
    }
}

function admin_dashboard()
{
    // extract() makes one variable of each array key: $patient_count, $months, ...
    extract(dashboard_totals());
    extract(dashboard_charts());
    $today = todays_appointments();
    $activity = latest_activity(6);

    require __DIR__ . "/../views/admin/dashboard.php";
}

function admin_reports()
{
    $month = get("month");
    if (!preg_match("/^20\d{2}-(0[1-9]|1[0-2])$/", $month)) {
        $month = date("Y-m");
    }
    extract(monthly_report($month));

    require __DIR__ . "/../views/admin/reports.php";
}

function admin_audit_log()
{
    $user = get("user");
    $action = get("action");
    $from = get("from");
    $to = get("to");

    $errors = [];
    if ($from !== "" && !valid_date($from)) {
        $errors["from"] = "Enter a valid start date.";
    }
    if ($to !== "" && !valid_date($to)) {
        $errors["to"] = "Enter a valid end date.";
    }
    if (count($errors) === 0 && $from !== "" && $to !== "" && $from > $to) {
        $errors["from"] = "The start date must be on or before the end date.";
    }

    // Wrong dates are not used, but the other filters still work
    $has_errors = count($errors) > 0;
    $logs = search_audit_log($user, $action, $has_errors ? "" : $from, $has_errors ? "" : $to);
    $total = count($logs);
    $logs = paginate($logs, 25, $page_no, $pages);
    $actions = audit_actions();

    require __DIR__ . "/../views/admin/audit-log.php";
}

function admin_profile()
{
    $user_id = current_user_id();
    $form = find_account($user_id);
    $errors = [];
    $password_errors = [];

    if (is_post() && post("action") === "password") {
        $password_errors = change_own_password("admin-profile");
    } elseif (is_post()) {
        foreach (["full_name", "email", "phone"] as $name) {
            $form[$name] = post($name);
        }
        $errors = validate_contact($form, $user_id);
        if (count($errors) === 0) {
            update_user_contact($user_id, $form);
            $_SESSION["full_name"] = $form["full_name"];
            audit_log("Update", "Updated own account details");
            set_flash("success", "Your details were saved.");
            redirect("admin-profile");
        }
    }

    require __DIR__ . "/../views/admin/profile.php";
}
