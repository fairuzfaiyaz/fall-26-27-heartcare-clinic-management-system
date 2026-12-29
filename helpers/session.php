<?php
/* ==========================================================================
   session.php - who is signed in, page protection, CSRF token, messages
   and the "remember my email" cookie.
   In $_SESSION: user_id, full_name, role, csrf_token, flash
   ========================================================================== */

function start_session()
{
    session_name("HEARTCARE");
    session_set_cookie_params([
        "path" => "/",
        "httponly" => true,                    // JavaScript cannot read the cookie
        "samesite" => "Lax",                   // not sent with forms of other websites
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    ]);
    session_start();
}

/* ---------- Signing in and out ---------- */

// Called once the password is correct. The new session id makes an id
// that somebody knew before the login useless.
function sign_in($user)
{
    session_regenerate_id(true);
    $_SESSION["user_id"] = $user["user_id"];
    $_SESSION["full_name"] = $user["full_name"];
    $_SESSION["role"] = $user["role"];
    unset($_SESSION["csrf_token"]);            // the next form gets a new token
}

function sign_out()
{
    session_unset();
    session_destroy();
    start_session();                           // empty, only for the next message
    session_regenerate_id(true);
}

function is_signed_in()
{
    return isset($_SESSION["user_id"]);
}

function current_user_id()
{
    return $_SESSION["user_id"] ?? 0;
}

/* ---------- Page protection ---------- */

// Reads the status from MySQL on every request, so an account that the
// admin deactivates is signed out with its next click.
function has_active_account()
{
    if (!is_signed_in()) {
        return false;
    }
    if (find_user_status(current_user_id()) !== "Active") {
        sign_out();
        return false;
    }
    return true;
}

// The first line of every protected page.
function require_role($role)
{
    if (!has_active_account()) {
        set_flash("error", "Please sign in to continue.");
        redirect("login");
    }
    if ($_SESSION["role"] !== $role) {
        show_error_page(403, "Not your page", "This page belongs to another type of account.");
    }
}

/* ---------- CSRF token ----------
   A secret random text in the session and in every POST form. Another
   website can send a form to us, but it cannot know this text. */

function csrf_token()
{
    if (!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

// Printed inside every POST form.
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . esc(csrf_token()) . '">';
}

function csrf_is_valid($token)
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/* ---------- One-time message for the next page ---------- */

function set_flash($type, $message)
{
    $_SESSION["flash"] = ["type" => $type, "message" => $message];
}

function take_flash()
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $flash;
}

/* ---------- Cookie: remember the email for 30 days ----------
   Only the email. A visitor can change a cookie, so it never decides
   who is signed in. */

function remember_email($email)
{
    setcookie("remember_email", $email, [
        "expires" => time() + 30 * 24 * 3600, "path" => "/", "httponly" => true, "samesite" => "Lax",
    ]);
}

function forget_email()
{
    setcookie("remember_email", "", ["expires" => time() - 3600, "path" => "/"]);
}

function remembered_email()
{
    $email = $_COOKIE["remember_email"] ?? "";
    return is_string($email) ? $email : "";
}
