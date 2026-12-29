<?php
/* ==========================================================================
   AuthController.php - login, registration and logout.
   ========================================================================== */
require_once __DIR__ . "/../models/LoginAttempt.php";
require_once __DIR__ . "/../models/Patient.php";

function show_login()
{
    if (is_signed_in()) {
        redirect(role_home($_SESSION["role"]));
    }

    $email = remembered_email();
    $remember = $email !== "";
    $errors = [];
    $form_error = "";

    if (is_post()) {
        $email = post("email");
        $password = post_password("password");
        $remember = isset($_POST["remember_me"]);

        if ($email === "") {
            $errors["email"] = "Email address is required.";
        } elseif (!valid_email($email)) {
            $errors["email"] = "Enter a valid email address.";
        }
        if ($password === "") {
            $errors["password"] = "Password is required.";
        }
        if (count($errors) === 0) {
            $form_error = try_login($email, $password, $remember);
        }
    }

    $flash = take_flash();
    require __DIR__ . "/../views/auth/login.php";
}

// Opens the dashboard when the login is right, otherwise returns the message.
function try_login($email, $password, $remember)
{
    if (login_is_locked($email)) {
        return "Too many failed attempts. Please wait " . LOCK_MINUTES . " minutes and try again.";
    }

    // The same message for a wrong email and a wrong password, so nobody
    // can find out here which emails have an account.
    $user = find_user_by_email($email);
    if ($user === null || !password_verify($password, $user["password_hash"])) {
        add_failed_login($email);
        return "Incorrect email or password.";
    }
    if ($user["status"] !== "Active") {
        return "This account is inactive. Please contact the clinic administrator.";
    }

    clear_failed_logins($email);
    sign_in($user);
    save_last_login($user["user_id"]);
    audit_log("Login", "Signed in");
    if ($remember) {
        remember_email($email);
    } else {
        forget_email();
    }
    redirect(role_home($user["role"]));
}

function show_register()
{
    if (is_signed_in()) {
        redirect(role_home($_SESSION["role"]));
    }

    $form = ["full_name" => "", "email" => "", "phone" => "", "date_of_birth" => "", "gender" => ""];
    $terms = false;
    $errors = [];

    if (is_post()) {
        foreach ($form as $name => $value) {
            $form[$name] = post($name);
        }
        $password = post_password("password");
        $terms = isset($_POST["terms"]);
        $errors = validate_registration($form, $password, post_password("confirm_password"), $terms);

        if (count($errors) === 0) {
            $user_id = add_patient($form, $password);
            sign_in(["user_id" => $user_id, "full_name" => $form["full_name"], "role" => "patient"]);
            audit_log("Register", "New patient account " . $form["email"]);
            set_flash("success", "Welcome to HeartCare, " . $form["full_name"] . ". Your account is ready.");
            redirect(role_home("patient"));
        }
    }

    require __DIR__ . "/../views/auth/register.php";
}

// Only a POST form signs out, so a link on another website cannot do it.
function sign_out_user()
{
    if (is_post()) {
        if (is_signed_in()) {
            audit_log("Logout", "Signed out");
        }
        sign_out();
        set_flash("success", "You have signed out.");
    }
    redirect("login");
}
