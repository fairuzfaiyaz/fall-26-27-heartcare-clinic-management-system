<?php
/* ==========================================================================
   startup.php - the first file of every request.
   index.php and every file in api/ require it. It loads the settings and
   the helpers, decides what happens after an error, and starts the session.
   ========================================================================== */
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/../helpers/validation.php";
require_once __DIR__ . "/../helpers/format.php";
require_once __DIR__ . "/../helpers/icons.php";
require_once __DIR__ . "/../helpers/session.php";
require_once __DIR__ . "/../helpers/navigation.php";
require_once __DIR__ . "/../helpers/api.php";
require_once __DIR__ . "/../models/User.php";
require_once __DIR__ . "/../models/AuditLog.php";

date_default_timezone_set("Asia/Dhaka");
ini_set("display_errors", SHOW_ERRORS ? "1" : "0");

// PHP calls this when an exception (for example a MySQL error) is not caught.
// The details go to logs/error.log. The visitor only sees a short message.
function handle_error($error)
{
    $line = date("Y-m-d H:i:s") . " " . $error->getMessage()
        . " in " . $error->getFile() . ":" . $error->getLine() . "\n";
    file_put_contents(__DIR__ . "/../logs/error.log", $line, FILE_APPEND);

    if (defined("IS_API")) {
        send_json(["error" => "Something went wrong on the server."], 500);
    }
    http_response_code(500);
    $details = SHOW_ERRORS ? $error->getMessage() : "";
    require __DIR__ . "/../views/errors/500.php";
    exit;
}
set_exception_handler("handle_error");

start_session();
