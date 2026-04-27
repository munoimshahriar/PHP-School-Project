<?php
/*
 |  code/resetpassword_hidden.php
 |  Logged-in user changes their own password.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_login('../Account/login.php');

$utils  = new myfunctions();
$msg    = '';
$errors = [];

if (isset($_POST['clear'])) {
    header('Location: ../Customer/landing.php');
    exit;
}

if (isset($_POST['change'])) {
    $current  = $_POST['current']  ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (!$utils->validate_input($current))              { $errors['current']  = '*'; }
    if (!$utils->validate_password_strength($password)) { $errors['password'] = '*'; }
    if (!$utils->validate_match($password, $confirm))   { $errors['confirm']  = '*'; }

    if (empty($errors)) {
        $uid = myfunctions::current_user_id();
        $row = $utils->find_user_for_login($_SESSION['username']);
        if (!$row || !password_verify($current, $row['password'])) {
            $errors['current'] = '*';
            $msg = 'Current password is incorrect.';
        } elseif ($utils->update_user_password($uid, $password)) {
            $msg = 'Password updated.';
        } else {
            $msg = 'Could not update password.';
        }
    } else {
        $msg = 'Please fix the highlighted fields.';
    }
}
?>
