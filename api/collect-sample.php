<?php
/* collect-sample.php - marks the sample of an order as collected.
   POST api/collect-sample.php with order_id and csrf_token
   Answer: {"message": "...", "status": "Processing"} */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";
require_once __DIR__ . "/../models/LabQueue.php";

api_method("POST");
api_role("labtech");
if (!csrf_is_valid($_POST["csrf_token"] ?? "")) {
    send_json(["error" => "The page is too old. Please reload it."], 403);
}

$id = (int) post("order_id");
if (!collect_sample($id)) {
    send_json(["error" => order_code($id) . " is not waiting for a sample. Please reload the page."], 409);
}
send_json(["message" => "Sample collected for " . order_code($id) . ".", "status" => "Processing"]);
