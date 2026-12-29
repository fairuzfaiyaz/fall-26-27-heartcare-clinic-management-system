<?php
/* doctor-status.php - activates or deactivates a doctor without a reload.
   POST api/doctor-status.php with doctor_id, status and csrf_token
   Only for admins. Answer: {"message": "...", "status": "Inactive"} */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";
require_once __DIR__ . "/../models/Doctor.php";

api_method("POST");
api_role("admin");
if (!csrf_is_valid($_POST["csrf_token"] ?? "")) {
    send_json(["error" => "The page is too old. Please reload it."], 403);
}

$status = post("status");
if (!in_array($status, ["Active", "Inactive"])) {
    send_json(["error" => "The status must be Active or Inactive."], 400);
}
$doctor = find_doctor((int) post("doctor_id"));
if ($doctor === null) {
    send_json(["error" => "This doctor does not exist."], 404);
}

set_user_status($doctor["user_id"], $status);
audit_log("Status Change", "Set doctor " . $doctor["full_name"] . " to " . $status);
send_json(["message" => $doctor["full_name"] . " is now " . strtolower($status) . ".", "status" => $status]);
