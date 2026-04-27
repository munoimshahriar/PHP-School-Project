<?php
/*
 |  code/changeprofile_hidden.php
 |  Update the logged-in user's profile (name/username/email).
 |  Password changes are handled separately on resetpassword.php.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_login('../Account/login.php');

$utils  = new myfunctions();
$errors = [];
$msg    = '';

$current  = $utils->get_user_by_id(myfunctions::current_user_id());
$fname    = $current['firstname']    ?? '';
$lname    = $current['lastname']     ?? '';
$username = $current['username']     ?? '';
$email    = $current['emailaddress'] ?? '';

if (isset($_POST['clear'])) {
    header('Location: ../Customer/landing.php');
    exit;
}

if (isset($_POST['change'])) {
    $fname    = trim($_POST['first']    ?? '');
    $lname    = trim($_POST['last']     ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');

    if (!$utils->validate_input($fname))    { $errors['first']    = '*'; }
    if (!$utils->validate_input($lname))    { $errors['last']     = '*'; }
    if (!$utils->validate_input($username)) { $errors['username'] = '*'; }
    if (!$utils->validate_email($email))    { $errors['email']    = '*'; }

    if (empty($errors)) {
        $uid = myfunctions::current_user_id();

        if ($email !== $current['emailaddress'] && $utils->user_email_exists($email)) {
            $errors['email'] = '*';
            $msg = 'That email is already taken.';
        } elseif ($username !== $current['username'] && $utils->user_username_exists($username)) {
            $errors['username'] = '*';
            $msg = 'That username is already taken.';
        } elseif ($utils->update_user_profile($uid, $fname, $lname, $username, $email)) {
            $_SESSION['firstname'] = $fname;
            $_SESSION['lastname']  = $lname;
            $_SESSION['username']  = $username;
            $_SESSION['email']     = $email;
            $msg = 'Profile updated.';
        } else {
            $msg = 'Could not update profile.';
        }
    } else {
        $msg = 'Please correct the highlighted fields.';
    }
}
?>
