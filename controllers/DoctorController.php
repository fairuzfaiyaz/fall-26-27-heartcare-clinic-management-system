<?php
/* ==========================================================================
   DoctorController.php - every address index.php?page=doctor-...
   doctor_page() checks the role once for all doctor pages, then calls the
   function of the page. The three pages that write medical records are in
   DoctorRecordController.php.
   ========================================================================== */
require_once __DIR__ . "/../models/DoctorAppointment.php";
require_once __DIR__ . "/../models/DoctorProfile.php";
require_once __DIR__ . "/../models/PatientRecord.php";
require_once __DIR__ . "/../models/Schedule.php";
require_once __DIR__ . "/../models/WeekSchedule.php";
require_once __DIR__ . "/PasswordController.php";
require_once __DIR__ . "/DoctorRecordController.php";

function doctor_page($page)
{
    require_role("doctor");
    $doctor_id = my_doctor_id();

    switch ($page) {
        case "doctor-dashboard":
            doctor_dashboard($doctor_id);
            break;
        case "doctor-appointments":
            doctor_appointment_list($doctor_id);
            break;
        case "doctor-consultation":
            doctor_consultation($doctor_id);
            break;
        case "doctor-prescriptions":
            doctor_prescription_pages($doctor_id);
            break;
        case "doctor-lab-orders":
            doctor_lab_order_pages($doctor_id);
            break;
        case "doctor-patient-timeline":
            doctor_patient_timeline($doctor_id);
            break;
        case "doctor-schedule":
            doctor_schedule($doctor_id);
            break;
        case "doctor-profile":
            doctor_profile($doctor_id);
            break;
        default:
            show_error_page(404, "Page not found", "There is no page at this address.");
    }
}

function doctor_dashboard($doctor_id)
{
    $doctor = find_doctor_profile($doctor_id);
    $first_name = explode(" ", preg_replace("/^Dr\.?\s+/", "", $doctor["full_name"]))[0];

    // extract() makes one variable of each array key: $today_total, $pending, ...
    extract(doctor_totals($doctor_id));
    $today = doctor_today($doctor_id);
    $upcoming = doctor_upcoming($doctor_id);
    $results = doctor_new_results($doctor_id);

    require __DIR__ . "/../views/doctor/dashboard.php";
}

// js/doctor-appointments.js confirms a visit through
// api/confirm-appointment.php. Without JavaScript the form arrives here.
function doctor_appointment_list($doctor_id)
{
    if (is_post()) {
        $id = (int) post("appointment_id");
        if (post("action") === "confirm" && confirm_appointment($id, $doctor_id)) {
            audit_log("Status Change", "Confirmed appointment " . appointment_code($id));
            set_flash("success", appointment_code($id) . " is confirmed.");
        } elseif (post("action") === "cancel" && cancel_doctor_appointment($id, $doctor_id)) {
            audit_log("Cancel", "Doctor cancelled appointment " . appointment_code($id));
            set_flash("success", appointment_code($id) . " was cancelled.");
        } else {
            set_flash("error", "This appointment can no longer be changed.");
        }
        redirect("doctor-appointments");
    }

    $appointments = doctor_appointments($doctor_id);
    $start_tab = get("status");
    require __DIR__ . "/../views/doctor/appointments.php";
}

// Without ?patient=5 the page lists the doctor's patients.
function doctor_patient_timeline($doctor_id)
{
    $patient_id = (int) get("patient");
    $patient = null;

    if ($patient_id > 0) {
        $patient = find_doctor_patient($patient_id, $doctor_id);
        if ($patient === null) {
            set_flash("error", "You can only open the timeline of your own patients.");
            redirect("doctor-patient-timeline");
        }
        $vitals = latest_vitals($patient_id);
        $events = patient_history($patient_id, true);
        // A record of another doctor is shown without a link (id 0 = no link)
        foreach ($events as $i => $event) {
            if (($event["doctor_id"] ?? $doctor_id) !== $doctor_id) {
                $events[$i]["id"] = 0;
            }
        }
        $record_links = [
            "Prescription" => page_url("doctor-prescriptions") . "&view=",
            "Lab Result" => page_url("doctor-lab-orders") . "&view=",
        ];
    } else {
        $patients = doctor_patients($doctor_id);
    }
    require __DIR__ . "/../views/doctor/patient-timeline.php";
}

function doctor_schedule($doctor_id)
{
    $week = load_week($doctor_id);
    $errors = [];

    if (is_post()) {
        $working = post_list("working");
        foreach (WEEK_DAYS as $day) {
            $week[$day]["is_working"] = isset($working[$day]) ? 1 : 0;
        }
        foreach (TIME_FIELDS as $field) {
            $times = post_list($field);
            foreach (WEEK_DAYS as $day) {
                $week[$day][$field] = $times[$day] ?? "";
            }
        }
        $errors = validate_week($week);

        if (count($errors) === 0) {
            save_week($doctor_id, $week);
            audit_log("Update", "Updated weekly schedule");
            set_flash("success", "Schedule saved. New bookings follow these hours; existing appointments are kept.");
            redirect("doctor-schedule");
        }
    }

    // The numbers on the cards describe the saved week, not a wrong form
    $saved = count($errors) > 0 ? load_week($doctor_id) : $week;
    $weekly_minutes = weekly_minutes($saved);
    $days_off = [];
    foreach ($saved as $day => $w) {
        if (!$w["is_working"]) {
            $days_off[] = $day;
        }
    }
    $today_name = date("l");
    $today = $saved[$today_name];
    $today_booked = doctor_totals($doctor_id)["today_total"];
    $today_free = count(free_slots($doctor_id, date("Y-m-d")));

    require __DIR__ . "/../views/doctor/schedule.php";
}

function doctor_profile($doctor_id)
{
    $form = find_doctor_profile($doctor_id);
    $errors = [];
    $password_errors = [];

    if (is_post() && post("action") === "password") {
        $password_errors = change_own_password("doctor-profile");
    } elseif (is_post()) {
        foreach (["full_name", "email", "phone", "gender", "specialization", "qualification", "experience_years", "bio"] as $name) {
            $form[$name] = post($name);
        }
        $errors = validate_doctor_profile($form, current_user_id());
        if (count($errors) === 0) {
            update_doctor_profile($form, $doctor_id, current_user_id());
            $_SESSION["full_name"] = $form["full_name"];
            audit_log("Update", "Updated own doctor profile");
            set_flash("success", "Your profile was saved.");
            redirect("doctor-profile");
        }
    }
    require __DIR__ . "/../views/doctor/profile.php";
}
