<?php
/* PasswordController.php - the "Change password" card of all four profile
   pages (views/partials/password-panel.php sends action=password). */

// Saves the new password and reloads the page, or returns the errors.
function change_own_password($page)
{
    $user_id = current_user_id();
    $new = post_password("new_password");
    $errors = validate_password_change($user_id, post_password("current_password"), $new, post_password("confirm_password"));

    if (count($errors) === 0) {
        set_user_password($user_id, $new);
        audit_log("Update", "Changed own password");
        set_flash("success", "Your password was changed.");
        redirect($page);
    }
    return $errors;
}
