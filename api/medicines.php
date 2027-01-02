<?php
/* medicines.php - suggestions while a doctor types a medicine name.
   GET api/medicines.php?q=aml
   Answer: [{"medicine": "Amlodipine 5 mg", "dosage": "1 tablet", "frequency": "Once daily"}, ...] */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";
require_once __DIR__ . "/../models/DoctorAppointment.php";
require_once __DIR__ . "/../models/Prescription.php";

api_method("GET");
api_role("doctor");

$text = get("q");
if (mb_strlen($text) < 2 || mb_strlen($text) > 100) {
    send_json(["error" => "Type 2 to 100 characters."], 400);
}
send_json(suggest_medicines($text, my_doctor_id()));
