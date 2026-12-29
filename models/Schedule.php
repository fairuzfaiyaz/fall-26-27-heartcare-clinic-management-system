<?php
/* Schedule.php - model for "doctor_schedules": which times can be booked. */

const SLOT_MINUTES = 30;   // length of one appointment

// All free start times of a doctor on one date.
// A slot is free when it is inside the doctor's working hours for that
// weekday, outside the break, not in the past, and not already booked.
// $ignore_id lets a rescheduled appointment keep its own slot.
function free_slots($doctor_id, $date, $ignore_id = 0)
{
    $slots = [];
    if (!valid_date($date) || $date < date("Y-m-d")) {
        return $slots;
    }
    $day = date("l", strtotime($date));
    $schedule = db_one(
        "SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day_name = ? AND is_working = 1",
        "is",
        [$doctor_id, $day]
    );
    if ($schedule === null) {
        return $slots;
    }

    $booked = [];
    $rows = db_all(
        "SELECT start_time FROM appointments
         WHERE doctor_id = ? AND appointment_date = ? AND status <> 'Cancelled' AND appointment_id <> ?",
        "isi",
        [$doctor_id, $date, $ignore_id]
    );
    foreach ($rows as $row) {
        $booked[] = substr($row["start_time"], 0, 5);
    }

    $start = strtotime($date . " " . $schedule["start_time"]);
    $end = strtotime($date . " " . $schedule["end_time"]);
    $break_start = $schedule["break_start"] ? strtotime($date . " " . $schedule["break_start"]) : null;
    $break_end = $schedule["break_end"] ? strtotime($date . " " . $schedule["break_end"]) : null;

    for ($t = $start; $t + SLOT_MINUTES * 60 <= $end; $t += SLOT_MINUTES * 60) {
        $slot_end = $t + SLOT_MINUTES * 60;
        $in_break = $break_start !== null && $t < $break_end && $slot_end > $break_start;
        $in_past = $t <= time();
        $taken = in_array(date("H:i", $t), $booked);
        if (!$in_break && !$in_past && !$taken) {
            $slots[] = date("H:i", $t);
        }
    }
    return $slots;
}
