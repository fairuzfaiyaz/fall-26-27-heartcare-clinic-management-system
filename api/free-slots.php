<?php
/* free-slots.php - the free times of a doctor on one date.
   GET api/free-slots.php?doctor=1&date=2027-01-03&appointment=12
   "appointment" is optional: that appointment may keep its own time.
   For admins only. Answer: [{"value": "09:00", "label": "09:00 AM"}, ...] */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";
require_once __DIR__ . "/../models/Schedule.php";

api_method("GET");
api_role("admin");

$date = get("date");
if (!valid_date($date)) {
    send_json(["error" => "Please send a date such as 2027-01-03."], 400);
}

$answer = [];
foreach (free_slots((int) get("doctor"), $date, (int) get("appointment")) as $slot) {
    $answer[] = ["value" => $slot, "label" => fmt_time($slot)];
}
send_json($answer);
