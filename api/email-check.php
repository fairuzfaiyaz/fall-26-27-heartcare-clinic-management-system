<?php
/* email-check.php - is this email still free? Used by the registration form.
   GET api/email-check.php?email=sadia@example.com
   Answer: {"email": "sadia@example.com", "available": true} */
const IS_API = true;
require_once __DIR__ . "/../config/startup.php";

api_method("GET");

$email = get("email");
if (!valid_email($email)) {
    send_json(["error" => "Please send a valid email address."], 400);
}
send_json(["email" => $email, "available" => !email_taken($email)]);
