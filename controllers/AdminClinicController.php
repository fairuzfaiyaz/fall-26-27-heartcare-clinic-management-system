<?php
/* ==========================================================================
   AdminClinicController.php - departments, the test catalogue and the
   appointments of the whole clinic.
   ========================================================================== */
require_once __DIR__ . "/../models/Department.php";
require_once __DIR__ . "/../models/LabTest.php";
require_once __DIR__ . "/../models/Appointment.php";

// One page for everything: the list, ?add=1 for an empty form and
// ?edit=3 for the form of department 3.
function admin_departments()
{
    $form = ["department_id" => 0, "name" => "", "description" => "", "status" => "Active"];
    $errors = [];
    $show_form = isset($_GET["add"]) || is_post();

    $id = is_post() ? (int) post("department_id") : (int) get("edit");
    if ($id > 0) {
        $form = find_department($id);
        if ($form === null) {
            show_error_page(404, "Department not found", "There is no department with this number.");
        }
        $show_form = true;
    }

    if (is_post() && post("action") === "toggle") {
        if ($id > 0) {
            $status = $form["status"] === "Active" ? "Inactive" : "Active";
            set_department_status($id, $status);
            audit_log("Status Change", "Set department " . $form["name"] . " to " . $status);
            set_flash("success", $form["name"] . " is now " . strtolower($status) . ".");
        }
        redirect("admin-departments");
    }

    if (is_post()) {
        foreach (["name", "description", "status"] as $name) {
            $form[$name] = post($name);
        }
        $errors = validate_department($form);

        if (count($errors) === 0) {
            if ($id === 0) {
                add_department($form);
                audit_log("Create", "Created department " . $form["name"]);
                set_flash("success", "Department " . $form["name"] . " created.");
            } else {
                update_department($form);
                audit_log("Update", "Updated department " . $form["name"]);
                set_flash("success", "Department updated.");
            }
            redirect("admin-departments");
        }
    }

    $departments = all_departments();
    require __DIR__ . "/../views/admin/departments.php";
}

function admin_tests()
{
    $form = [
        "test_id" => 0, "name" => "", "category" => "", "sample_type" => "", "unit" => "",
        "normal_min" => "", "normal_max" => "", "price" => "", "status" => "Active",
    ];
    $errors = [];
    $show_form = isset($_GET["add"]) || is_post();

    $id = is_post() ? (int) post("test_id") : (int) get("edit");
    if ($id > 0) {
        $form = find_lab_test($id);
        if ($form === null) {
            show_error_page(404, "Test not found", "There is no laboratory test with this number.");
        }
        $show_form = true;
    }

    if (is_post() && post("action") === "toggle") {
        if ($id > 0) {
            $status = $form["status"] === "Active" ? "Inactive" : "Active";
            set_lab_test_status($id, $status);
            audit_log("Status Change", "Set lab test " . $form["name"] . " to " . $status);
            set_flash("success", $form["name"] . " is now " . strtolower($status) . ".");
        }
        redirect("admin-tests");
    }

    if (is_post()) {
        foreach (["name", "category", "sample_type", "unit", "normal_min", "normal_max", "price", "status"] as $name) {
            $form[$name] = post($name);
        }
        $errors = validate_lab_test($form);

        if (count($errors) === 0) {
            if ($id === 0) {
                add_lab_test($form);
                audit_log("Create", "Created lab test " . $form["name"]);
                set_flash("success", "Test " . $form["name"] . " added to the catalogue.");
            } else {
                update_lab_test($form);
                audit_log("Update", "Updated lab test " . $form["name"]);
                set_flash("success", "Test updated. New orders use the new price; old invoices keep theirs.");
            }
            redirect("admin-tests");
        }
    }

    $tests = all_lab_tests();
    $categories = array_unique(array_column($tests, "category"));
    require __DIR__ . "/../views/admin/tests.php";
}

// The filters are in the address (GET), so a filtered list can be linked.
// js/admin-appointments.js loads the free times from api/free-slots.php.
function admin_appointments()
{
    $errors = [];
    $slots = [];
    $id = is_post() ? (int) post("appointment_id") : (int) get("edit");
    $editing = $id > 0 ? find_appointment($id) : null;

    if ($id > 0 && $editing === null) {
        show_error_page(404, "Appointment not found", "There is no appointment with this number.");
    }

    // Asked before the form values are read: they may hold any status
    $can_edit = $editing !== null && in_array($editing["status"], ["Pending", "Confirmed"]);

    if (is_post() && $editing !== null) {
        if (!$can_edit) {
            set_flash("error", appointment_code($id) . " can no longer be changed.");
            redirect("admin-appointments");
        }
        if (post("action") === "cancel") {
            set_appointment_status($id, "Cancelled");
            audit_log("Cancel", "Admin cancelled appointment " . appointment_code($id));
            set_flash("success", appointment_code($id) . " was cancelled.");
            redirect("admin-appointments");
        }

        $editing["doctor_id"] = (int) post("doctor_id");
        $editing["appointment_date"] = post("appointment_date");
        $editing["start_time"] = post("start_time");
        $editing["status"] = post("status");
        $errors = validate_correction($editing);
        if (count($errors) === 0) {
            correct_appointment($editing);
            audit_log("Update", "Admin corrected appointment " . appointment_code($id));
            set_flash("success", appointment_code($id) . " was updated.");
            redirect("admin-appointments");
        }
    }
    if ($editing !== null) {
        $slots = free_slots($editing["doctor_id"], $editing["appointment_date"], $id);
    }

    $q = get("q");
    $date = get("date");
    $doctor = (int) get("doctor");
    $status = get("status");
    $appointments = search_appointments($q, $date, $doctor, $status);
    $total = count($appointments);
    $appointments = paginate($appointments, 20, $page_no, $pages);

    $doctors = doctor_options();
    $by_status = count_appointments_by_status();
    require __DIR__ . "/../views/admin/appointments.php";
}
