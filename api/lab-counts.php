<?php
/* lab-counts.php - the four numbers of the lab dashboard.
   GET api/lab-counts.php
   Answer: {"pending": 3, "processing": 2, "urgent": 1, "done_today": 4} */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";
require_once __DIR__ . "/../models/LabQueue.php";

api_method("GET");
api_role("labtech");
send_json(lab_counts());
