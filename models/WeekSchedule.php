<?php
/* WeekSchedule.php - the seven rows of "doctor_schedules" of one doctor.
   free_slots() in Schedule.php reads them when a patient books. */

const WEEK_DAYS = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];
const TIME_FIELDS = ["start_time", "end_time", "break_start", "break_end"];

// Returns ["Saturday" => row, ...] with times as HH:MM, "" when empty.
function load_week($doctor_id)
{
    $week = [];
    foreach (WEEK_DAYS as $day) {
        $week[$day] = ["is_working" => 0, "start_time" => "", "end_time" => "", "break_start" => "", "break_end" => ""];
    }
    foreach (db_all("SELECT * FROM doctor_schedules WHERE doctor_id = ?", "i", [$doctor_id]) as $row) {
        $week[$row["day_name"]]["is_working"] = $row["is_working"];
        foreach (TIME_FIELDS as $field) {
            $week[$row["day_name"]][$field] = substr((string) $row[$field], 0, 5);
        }
    }
    return $week;
}

function validate_week($week)
{
    $errors = [];
    foreach ($week as $day => $w) {
        // A time is empty or HH:MM, also on a day off
        foreach (TIME_FIELDS as $field) {
            if ($w[$field] !== "" && !preg_match("/^([01]\d|2[0-3]):[0-5]\d$/", $w[$field])) {
                $errors[$day] = "Enter times such as 09:00.";
            }
        }
        if (isset($errors[$day]) || !$w["is_working"]) {
            continue;
        }
        if ($w["start_time"] === "" || $w["end_time"] === "") {
            $errors[$day] = "Enter the start and end time.";
        } elseif ($w["start_time"] >= $w["end_time"]) {
            $errors[$day] = "The day must end after it starts.";
        } elseif (($w["break_start"] === "") !== ($w["break_end"] === "")) {
            $errors[$day] = "Enter both break times, or leave both empty.";
        } elseif ($w["break_start"] !== "" && ($w["break_start"] >= $w["break_end"] || $w["break_start"] <= $w["start_time"] || $w["break_end"] >= $w["end_time"])) {
            $errors[$day] = "The break must be inside the working hours.";
        }
    }
    return $errors;
}

// Adds a day, or changes it when the doctor already has a row for it.
function save_week($doctor_id, $week)
{
    foreach ($week as $day => $w) {
        db_exec(
            "INSERT INTO doctor_schedules (doctor_id, day_name, is_working, start_time, end_time, break_start, break_end)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE is_working = VALUES(is_working), start_time = VALUES(start_time), end_time = VALUES(end_time),
                                     break_start = VALUES(break_start), break_end = VALUES(break_end)",
            "isissss",
            [$doctor_id, $day, $w["is_working"], $w["start_time"] ?: null, $w["end_time"] ?: null, $w["break_start"] ?: null, $w["break_end"] ?: null]
        );
    }
}

// Minutes of work in the whole week, without the breaks.
function weekly_minutes($week)
{
    $total = 0;
    foreach ($week as $w) {
        if (!$w["is_working"] || $w["start_time"] === "" || $w["end_time"] === "") {
            continue;
        }
        $total += (strtotime($w["end_time"]) - strtotime($w["start_time"])) / 60;
        if ($w["break_start"] !== "" && $w["break_end"] !== "") {
            $total -= (strtotime($w["break_end"]) - strtotime($w["break_start"])) / 60;
        }
    }
    return $total;
}
