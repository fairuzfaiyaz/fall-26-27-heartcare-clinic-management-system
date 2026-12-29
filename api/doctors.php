<?php
/* doctors.php - the live search of the admin page "Doctors".
   GET api/doctors.php?q=rahman&department=1&status=Active
   Only for admins. Answer: a list of doctors. */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";
require_once __DIR__ . "/../models/Doctor.php";

api_method("GET");
api_role("admin");

send_json(search_doctors(get("q"), (int) get("department"), get("status")));
