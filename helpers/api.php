<?php
/* ==========================================================================
   api.php - functions for the files in api/. They print JSON, never HTML.
   An error always looks like {"error": "..."} with a fitting status code.
   ========================================================================== */

function send_json($data, $status = 200)
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data);
    exit;
}

// 405 when the request uses another method, for example POST instead of GET.
function api_method($method)
{
    if ($_SERVER["REQUEST_METHOD"] !== $method) {
        header("Allow: " . $method);
        send_json(["error" => "Only " . $method . " is allowed here."], 405);
    }
}

// 401: we do not know who you are. 403: we know, but your role may not.
// api_role("admin") or, for several roles, api_role("admin", "patient")
function api_role(...$roles)
{
    if (!has_active_account()) {
        send_json(["error" => "Please sign in."], 401);
    }
    if (!in_array($_SESSION["role"], $roles)) {
        send_json(["error" => "Your account may not do this."], 403);
    }
}
