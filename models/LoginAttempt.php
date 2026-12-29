<?php
/* LoginAttempt.php - model for "login_attempts".
   Wrong passwords are counted per email in MySQL. Counting them in the
   session would not help: a new browser window starts a new session. */

const MAX_LOGIN_ATTEMPTS = 5;
const LOCK_MINUTES = 5;

function failed_logins($email)
{
    return db_value(
        "SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > NOW() - INTERVAL ? MINUTE",
        "si",
        [$email, LOCK_MINUTES]
    );
}

function login_is_locked($email)
{
    return failed_logins($email) >= MAX_LOGIN_ATTEMPTS;
}

function add_failed_login($email)
{
    db_exec("INSERT INTO login_attempts (email) VALUES (?)", "s", [$email]);
}

function clear_failed_logins($email)
{
    db_exec("DELETE FROM login_attempts WHERE email = ?", "s", [$email]);
}
