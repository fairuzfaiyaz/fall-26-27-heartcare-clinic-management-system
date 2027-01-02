<?php
/* DoctorRecordController.php - the pages where a doctor writes medical
   records: consultation, prescriptions and lab orders. */
require_once __DIR__ . "/../models/Consultation.php";
require_once __DIR__ . "/../models/Prescription.php";
require_once __DIR__ . "/../models/LabOrder.php";

// Without ?appointment=7 the page lists the waiting patients. Saving the
// form also completes the visit and creates the invoice.
function doctor_consultation($doctor_id)
{
    $vitals = VITAL_SIGNS;
    $errors = [];
    $appointment = null;
    $appointment_id = is_post() ? (int) post("appointment_id") : (int) get("appointment");

    if ($appointment_id === 0) {
        $queue = waiting_patients($doctor_id);
        $recent = recent_consultations($doctor_id);
        require __DIR__ . "/../views/doctor/consultation.php";
        return;
    }

    $appointment = find_doctor_appointment($appointment_id, $doctor_id);
    if ($appointment === null) {
        set_flash("error", "That appointment was not found in your list.");
        redirect("doctor-consultation");
    }

    // The saved notes fill the form, or it starts empty
    $saved = find_consultation($appointment_id);
    $done = $saved !== null;
    $form = [];
    foreach (array_merge(["symptoms", "diagnosis", "treatment", "notes"], array_keys($vitals)) as $name) {
        $form[$name] = is_post() ? post($name) : (string) ($saved[$name] ?? "");
    }

    if (is_post()) {
        $errors = validate_consultation($form, $appointment);
        if (count($errors) === 0) {
            save_consultation($form, $appointment);
            audit_log("Consultation", ($done ? "Updated" : "Completed") . " consultation for appointment " . appointment_code($appointment_id));
            set_flash("success", "Consultation saved. You can now write a prescription or order lab tests.");
            redirect("doctor-consultation", ["appointment" => $appointment_id]);
        }
    }

    $history = previous_visits($appointment["patient_id"], $appointment_id);
    $prescription_id = prescription_of_visit($appointment_id);
    $order_id = lab_order_of_visit($appointment_id);
    require __DIR__ . "/../views/doctor/consultation.php";
}

// One page, four jobs: the list, ?view=3 to print, ?add=1 and ?edit=3 for
// the form. The form sends action=save or action=delete.
function doctor_prescription_pages($doctor_id)
{
    $mode = "list";
    $errors = [];
    $rx = null;
    $form = ["prescription_id" => 0, "appointment_id" => (int) get("appointment"), "diagnosis" => "", "advice" => "", "follow_up_date" => ""];
    $lines = [empty_medicine()];

    // Which prescription? It must be written by this doctor
    $id = is_post() ? (int) post("prescription_id") : (int) (get("view") ?: get("edit"));
    if ($id > 0) {
        $rx = find_doctor_prescription($id, $doctor_id);
        if ($rx === null) {
            show_error_page(404, "Prescription not found", "This prescription is not in your list.");
        }
        $mode = get("view") !== "" ? "view" : "form";
        foreach ($form as $name => $value) {
            $form[$name] = $rx[$name];
        }
        $lines = $rx["items"];
    } elseif (isset($_GET["add"])) {
        $mode = "form";
        // Start with the diagnosis of the consultation
        if (find_doctor_appointment($form["appointment_id"], $doctor_id) !== null) {
            $form["diagnosis"] = find_consultation($form["appointment_id"])["diagnosis"] ?? "";
        }
    }

    if (is_post() && post("action") === "delete" && $rx !== null) {
        delete_prescription($id);
        audit_log("Delete", "Deleted prescription " . prescription_code($id));
        set_flash("success", "Prescription deleted.");
        redirect("doctor-prescriptions");
    }

    if (is_post() && post("action") === "save") {
        $mode = "form";
        foreach (["diagnosis", "advice", "follow_up_date"] as $name) {
            $form[$name] = post($name);
        }
        if ($rx === null) {
            $form["appointment_id"] = (int) post("appointment_id");   // an old one keeps its visit
        }
        $lines = read_medicine_lines();
        $appointment = find_doctor_appointment($form["appointment_id"], $doctor_id);
        $errors = validate_prescription($form, $lines, $appointment);

        if (count($errors) === 0) {
            $saved_id = save_prescription($form, $lines, $appointment["patient_id"], $doctor_id);
            audit_log("Prescription", ($id > 0 ? "Updated" : "Issued") . " prescription " . prescription_code($saved_id));
            set_flash("success", "Prescription saved. The patient can see it in their portal.");
            redirect("doctor-prescriptions", ["view" => $saved_id]);
        }
        if (count($lines) === 0) {
            $lines = [empty_medicine()];       // the form always shows one line
        }
    }

    if ($mode === "form") {
        $appointments = visits_to_write_for($doctor_id);
    } elseif ($mode === "list") {
        $prescriptions = doctor_prescriptions($doctor_id);
    }
    require __DIR__ . "/../views/doctor/prescriptions.php";
}

// medicine[], dosage[], ... become a list of lines. Empty lines are left out.
function read_medicine_lines()
{
    $columns = [];
    foreach (array_keys(empty_medicine()) as $name) {
        $columns[$name] = post_list($name);
    }
    $lines = [];
    foreach ($columns["medicine"] as $i => $medicine) {
        $line = [];
        foreach ($columns as $name => $values) {
            $line[$name] = $values[$i] ?? "";
        }
        if (implode("", $line) !== "") {
            $lines[] = $line;
        }
    }
    return $lines;
}

// The list, ?view=3 for the report and ?add=1 for a new order.
function doctor_lab_order_pages($doctor_id)
{
    $mode = isset($_GET["add"]) ? "form" : "list";
    $errors = [];
    $form = ["appointment_id" => (int) get("appointment"), "priority" => "Normal", "clinical_notes" => "", "tests" => []];

    if (get("view") !== "") {
        $mode = "view";
        $order = load_lab_order((int) get("view"));
        if ($order === null || $order["doctor_id"] !== $doctor_id) {
            show_error_page(404, "Lab order not found", "This order is not in your list.");
        }
    }

    if (is_post() && post("action") === "cancel") {
        $id = (int) post("order_id");
        if (cancel_lab_order($id, $doctor_id)) {
            audit_log("Cancel", "Cancelled lab order " . order_code($id));
            set_flash("success", order_code($id) . " was cancelled.");
        } else {
            set_flash("error", "Only pending orders can be cancelled. The lab has already started this one.");
        }
        redirect("doctor-lab-orders");
    }

    if (is_post() && post("action") === "create") {
        $mode = "form";
        $form["appointment_id"] = (int) post("appointment_id");
        $form["priority"] = post("priority");
        $form["clinical_notes"] = post("clinical_notes");
        $form["tests"] = array_map("intval", post_list("tests"));

        $appointment = find_doctor_appointment($form["appointment_id"], $doctor_id);
        $chosen = chosen_lab_tests($form["tests"]);
        $errors = validate_lab_order($form, $chosen, $appointment);

        if (count($errors) === 0) {
            $order_id = create_lab_order($form, $chosen, $appointment["patient_id"], $doctor_id);
            audit_log("Lab Order", "Ordered " . count($chosen) . " test(s) in " . order_code($order_id));
            set_flash("success", order_code($order_id) . " was sent to the laboratory.");
            redirect("doctor-lab-orders", ["view" => $order_id]);
        }
    }

    if ($mode === "form") {
        $appointments = visits_to_write_for($doctor_id);
        $tests = active_lab_tests();
    } elseif ($mode === "list") {
        $orders = doctor_lab_orders($doctor_id);
    }
    require __DIR__ . "/../views/doctor/lab-orders.php";
}
