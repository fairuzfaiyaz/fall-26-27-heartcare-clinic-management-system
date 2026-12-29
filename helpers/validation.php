<?php
/* ==========================================================================
   validation.php - reading, cleaning and checking what the user typed.
     clean     when a value arrives     test_input()
     validate  before it is used        the valid_...() functions
     escape    when it is printed       esc() in format.php
   JavaScript checks the same rules first, but only these protect the data.
   ========================================================================== */

// Clean one submitted value (Week 9: trim and stripslashes).
// htmlspecialchars() is NOT used here; it is used when a value is printed.
function test_input($data)
{
    $data = trim((string) $data);
    $data = stripslashes($data);
    return $data;
}

// Read and clean one field from $_POST (or $_GET).
function post($name)
{
    $value = $_POST[$name] ?? "";
    return is_string($value) ? test_input($value) : "";   // name[]=x is not a text
}

function get($name)
{
    $value = $_GET[$name] ?? "";
    return is_string($value) ? test_input($value) : "";
}

// Read a list such as medicine[] or result[12]. Anything else gives an empty list.
function post_list($name)
{
    $list = [];
    $values = $_POST[$name] ?? [];
    if (!is_array($values)) {
        return $list;
    }
    foreach ($values as $key => $value) {
        $list[$key] = is_string($value) ? test_input($value) : "";
    }
    return $list;
}

// A password is read exactly as typed, spaces included.
function post_password($name)
{
    $value = $_POST[$name] ?? "";
    return is_string($value) ? $value : "";
}

function is_post()
{
    return $_SERVER["REQUEST_METHOD"] === "POST";
}

// Letters, spaces, dots, hyphens and apostrophes; 2 to 100 characters.
function valid_name($name)
{
    return preg_match("/^[A-Za-z][A-Za-z .'-]{1,99}$/", $name) === 1;
}

function valid_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Bangladeshi mobile number: 11 digits starting with 013 to 019.
function valid_phone($phone)
{
    return preg_match("/^01[3-9][0-9]{8}$/", $phone) === 1;
}

// At least 8 characters with at least one letter and one number.
function valid_password($password)
{
    return strlen($password) >= 8
        && preg_match("/[A-Za-z]/", $password)
        && preg_match("/[0-9]/", $password);
}

// A real calendar date written as YYYY-MM-DD.
function valid_date($date)
{
    if (!preg_match("/^(\d{4})-(\d{2})-(\d{2})$/", $date, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

// A whole number or decimal, such as 12 or 12.5
function valid_number($value)
{
    return $value !== "" && is_numeric($value);
}
