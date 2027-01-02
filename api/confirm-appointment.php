<?php
/* confirm-appointment.php - a doctor confirms a pending visit without a reload.
   POST api/confirm-appointment.php with appointment_id and csrf_token
   Answer: {"message": "APT-00012 is confirmed.", "status": "Confirmed"} */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";
require_once __DIR__ . "/../models/DoctorAppointment.php";

api_method("POST");
api_role("doctor");
if (!csrf_is_valid($_POST["csrf_token"] ?? "")) {
    send_json(["error" => "The page is too old. Please reload it."], 403);
}

$id = (int) post("appointment_id");
if (!confirm_appointment($id, my_doctor_id())) {
    send_json(["error" => "This appointment can no longer be confirmed. Please reload the page."], 409);
}

audit_log("Status Change", "Confirmed appointment " . appointment_code($id));
send_json(["message" => appointment_code($id) . " is confirmed.", "status" => "Confirmed"]);
