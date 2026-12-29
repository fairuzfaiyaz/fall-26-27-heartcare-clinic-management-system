<?php
/* ==========================================================================
   AdminStaffController.php - the account pages: doctors, lab technicians
   and patients. Accounts are never deleted, only deactivated, so old
   appointments and results keep their names.
   ========================================================================== */
require_once __DIR__ . "/../models/Department.php";
require_once __DIR__ . "/../models/Doctor.php";
require_once __DIR__ . "/../models/LabTechnician.php";
require_once __DIR__ . "/../models/Patient.php";

// The Activate / Deactivate button. $account is a row with user_id,
// full_name and status, $kind is a word for the audit log.
function switch_account($account, $kind)
{
    $status = $account["status"] === "Active" ? "Inactive" : "Active";
    set_user_status($account["user_id"], $status);
    audit_log("Status Change", "Set " . $kind . " " . $account["full_name"] . " to " . $status);
    return $status;
}

// Copies the fields of a form from $_POST into $form.
function read_fields($form, $names)
{
    foreach ($names as $name) {
        $form[$name] = post($name);
    }
    return $form;
}

// The table is filled by js/admin-doctors.js from api/doctors.php. The
// Activate / Deactivate button uses api/doctor-status.php.
function admin_doctors()
{
    $form = [
        "doctor_id" => 0, "user_id" => 0, "full_name" => "", "email" => "", "phone" => "", "department_id" => "",
        "license_no" => "", "specialization" => "", "qualification" => "", "experience_years" => "",
        "consultation_fee" => "", "gender" => "", "status" => "Active",
    ];
    $errors = [];
    $show_form = isset($_GET["add"]) || is_post();

    $doctor_id = is_post() ? (int) post("doctor_id") : (int) get("edit");
    if ($doctor_id > 0) {
        $form = find_doctor($doctor_id);
        if ($form === null) {
            show_error_page(404, "Doctor not found", "There is no doctor with this number.");
        }
        $show_form = true;
    }

    if (is_post()) {
        $form = read_fields($form, ["full_name", "email", "phone", "department_id", "license_no", "specialization",
            "qualification", "experience_years", "consultation_fee", "gender", "status"]);
        $password = post_password("password");
        $errors = validate_doctor($form, $password);

        if (count($errors) === 0) {
            if ($doctor_id === 0) {
                add_doctor($form, $password);
                audit_log("Create", "Created doctor account " . $form["full_name"]);
                set_flash("success", "Doctor account created. They can sign in now.");
            } else {
                update_doctor($form, $password);
                audit_log("Update", "Updated doctor account " . $form["full_name"]);
                set_flash("success", "Doctor details updated.");
            }
            redirect("admin-doctors");
        }
    }

    $departments = all_departments();
    require __DIR__ . "/../views/admin/doctors.php";
}

function admin_technicians()
{
    $form = [
        "technician_id" => 0, "user_id" => 0, "full_name" => "", "email" => "", "phone" => "",
        "qualification" => "", "shift" => "Morning", "gender" => "", "status" => "Active",
    ];
    $errors = [];
    $show_form = isset($_GET["add"]) || is_post();

    $technician_id = is_post() ? (int) post("technician_id") : (int) get("edit");
    if ($technician_id > 0) {
        $form = find_technician($technician_id);
        if ($form === null) {
            show_error_page(404, "Technician not found", "There is no lab technician with this number.");
        }
        $show_form = true;
    }

    if (is_post() && post("action") === "toggle") {
        if ($technician_id > 0) {
            $status = switch_account($form, "lab technician");
            set_flash("success", $form["full_name"] . " is now " . strtolower($status) . ".");
        }
        redirect("admin-technicians");
    }

    if (is_post()) {
        $form = read_fields($form, ["full_name", "email", "phone", "qualification", "shift", "gender", "status"]);
        $password = post_password("password");
        $errors = validate_technician($form, $password);

        if (count($errors) === 0) {
            if ($technician_id === 0) {
                add_technician($form, $password);
                audit_log("Create", "Created lab technician account " . $form["full_name"]);
                set_flash("success", "Lab technician account created.");
            } else {
                update_technician($form, $password);
                audit_log("Update", "Updated lab technician account " . $form["full_name"]);
                set_flash("success", "Lab technician updated.");
            }
            redirect("admin-technicians");
        }
    }

    $technicians = all_technicians();
    require __DIR__ . "/../views/admin/technicians.php";
}

// Patients register themselves. The admin can switch an account on or off
// and set a temporary password for somebody who forgot theirs.
function admin_patients()
{
    $errors = [];
    $patient_id = is_post() ? (int) post("patient_id") : (int) get("reset");
    $reset_patient = $patient_id > 0 ? find_patient_account($patient_id) : null;

    if (is_post()) {
        if ($reset_patient === null) {
            show_error_page(404, "Patient not found", "There is no patient with this number.");
        }
        if (post("action") === "toggle") {
            $status = switch_account($reset_patient, "patient");
            set_flash("success", $reset_patient["full_name"] . " is now " . strtolower($status) . ".");
            redirect("admin-patients");
        }

        $password = post_password("password");
        if (valid_password($password)) {
            set_user_password($reset_patient["user_id"], $password);
            audit_log("Update", "Reset the password of " . $reset_patient["email"]);
            set_flash("success", "Temporary password set for " . $reset_patient["full_name"] . ". Ask them to change it in My Profile.");
            redirect("admin-patients");
        }
        $errors["password"] = "Use at least 8 characters with at least one letter and one number.";
    }

    $patients = all_patients();
    require __DIR__ . "/../views/admin/patients.php";
}
