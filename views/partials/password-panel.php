<?php
/* password-panel.php - the "Change Password" card shown on every profile
   page. The controller handles the POST with change_own_password(). */
$password_errors = $password_errors ?? [];
?>
<section class="panel" id="password">
    <div class="panel__head">
        <div>
            <h2>Change Password</h2>
            <p>At least 8 characters with a letter and a number.</p>
        </div>
    </div>
    <div class="panel__body">
        <form method="post" action="<?php echo esc(page_url(current_page())); ?>#password" class="js-validate" novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="password">
            <div class="form-grid form-grid--1">
                <div class="form-group">
                    <label for="current_password" class="required">Current Password</label>
                    <?php echo password_input("current_password", "current_password", $password_errors, 'required autocomplete="current-password"'); ?>
                    <?php echo field_error($password_errors, "current_password"); ?>
                </div>
                <div class="form-group">
                    <label for="new_password" class="required">New Password</label>
                    <?php echo password_input("new_password", "new_password", $password_errors, 'required data-rules="password" autocomplete="new-password"'); ?>
                    <?php echo field_error($password_errors, "new_password"); ?>
                </div>
                <div class="form-group">
                    <label for="confirm_password" class="required">Confirm New Password</label>
                    <?php echo password_input("confirm_password", "confirm_password", $password_errors, 'required data-rules="match:new_password" autocomplete="new-password"'); ?>
                    <?php echo field_error($password_errors, "confirm_password"); ?>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="button button--secondary"><?php echo icon("lock"); ?> Update Password</button>
            </div>
        </form>
    </div>
</section>
