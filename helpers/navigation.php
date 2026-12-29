<?php
/* ==========================================================================
   navigation.php - page names, menus, redirects and error pages.
   Every address looks like index.php?page=NAME.
   ========================================================================== */

// The sidebar of each role: page name => [section, text, icon].
// The first page of a role is its dashboard.
function get_menu($role)
{
    $menus = [
        "admin" => [
            "admin-dashboard" => ["Overview", "Dashboard", "dashboard"],
            "admin-departments" => ["Clinic setup", "Departments", "building"],
            "admin-doctors" => ["Clinic setup", "Doctors", "stethoscope"],
            "admin-technicians" => ["Clinic setup", "Lab Technicians", "flask"],
            "admin-patients" => ["Clinic setup", "Patients", "users"],
            "admin-tests" => ["Clinic setup", "Test Catalogue", "test-tube"],
            "admin-appointments" => ["Operations", "Appointments", "calendar"],
            "admin-reports" => ["Operations", "Monthly Reports", "chart"],
            "admin-audit-log" => ["Operations", "Audit Log", "history"],
            "admin-profile" => ["Account", "My Account", "user"],
        ],
        "doctor" => [
            "doctor-dashboard" => ["Workspace", "Dashboard", "dashboard"],
            "doctor-appointments" => ["Workspace", "Appointments", "calendar"],
            "doctor-consultation" => ["Workspace", "Consultation", "stethoscope"],
            "doctor-prescriptions" => ["Workspace", "Prescriptions", "pill"],
            "doctor-lab-orders" => ["Workspace", "Lab Orders", "flask"],
            "doctor-patient-timeline" => ["Workspace", "Patient Timeline", "activity"],
            "doctor-schedule" => ["Account", "My Schedule", "clock"],
            "doctor-profile" => ["Account", "My Profile", "user"],
        ],
        "patient" => [
            "patient-dashboard" => ["Menu", "Dashboard", "dashboard"],
            "patient-book-appointment" => ["Menu", "Book Appointment", "calendar-plus"],
            "patient-appointments" => ["Menu", "My Appointments", "calendar"],
            "patient-health-tracker" => ["Menu", "Health Tracker", "heart-pulse"],
            "patient-medical-records" => ["Records", "Medical Records", "folder"],
            "patient-prescriptions" => ["Records", "Prescriptions", "pill"],
            "patient-lab-results" => ["Records", "Lab Results", "flask"],
            "patient-invoices" => ["Billing", "Invoices", "receipt"],
            "patient-payment-methods" => ["Billing", "Payment Methods", "card"],
            "patient-profile" => ["Account", "My Profile", "user"],
        ],
        "labtech" => [
            "lab-dashboard" => ["Main menu", "Dashboard", "dashboard"],
            "lab-queue" => ["Main menu", "Lab Queue", "list"],
            "lab-add-result" => ["Main menu", "Add Test Result", "plus"],
            "lab-results" => ["Main menu", "Manage Results", "clipboard-check"],
            "lab-test-catalogue" => ["Main menu", "Test Catalogue", "book"],
            "lab-reports" => ["Main menu", "Lab Reports", "file"],
            "lab-profile" => ["Account", "My Profile", "user"],
        ],
    ];
    return $menus[$role] ?? [];
}

function role_label($role)
{
    $labels = [
        "admin"   => "Administrator",
        "doctor"  => "Doctor",
        "patient" => "Patient",
        "labtech" => "Lab Technician",
    ];
    return $labels[$role] ?? "";
}

// The page that opens after the login.
function role_home($role)
{
    return array_key_first(get_menu($role)) ?? "home";
}

// The page name in the address, "home" when there is none.
function current_page()
{
    $page = get("page");
    return $page === "" ? "home" : $page;
}

// The address of a page: page_url("patient-invoices", ["id" => 5])
function page_url($page, $values = [])
{
    return "index.php?" . http_build_query(["page" => $page] + $values);
}

// Sends the browser to another page and stops. Used after every saved form,
// so pressing Reload cannot send the form twice.
function redirect($page, $values = [])
{
    header("Location: " . page_url($page, $values));
    exit;
}

function show_error_page($status, $heading, $text)
{
    http_response_code($status);
    require __DIR__ . "/../views/errors/error.php";
    exit;
}
