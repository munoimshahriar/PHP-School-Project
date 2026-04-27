<?php
/*
 |  code/createprofile_hidden.php
 |  Handles the "Create Profile" form submission.
 |  All DB work is delegated to the Utility class.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::start_session();

$fname = $lname = $username = $email = '';
$pswd = $confirm = '';
$questionid = 0;
$answer = '';
$msg = '';
$errors = [];

$utils = new myfunctions();
$questions = $utils->get_secret_questions();   // for the dropdown

if (isset($_POST['clear'])) {
    header('Location: ../index.php');
    exit;
}

if (isset($_POST['create'])) {
    $fname      = trim($_POST['first']    ?? '');
    $lname      = trim($_POST['last']     ?? '');
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email']    ?? '');
    $pswd       = $_POST['pswd']          ?? '';
    $confirm    = $_POST['confirm']       ?? '';
    $questionid = (int)($_POST['question'] ?? 0);
    $answer     = trim($_POST['answer']   ?? '');

    if (!$utils->validate_input($fname))    { $errors['first']    = '*'; }
    if (!$utils->validate_input($lname))    { $errors['last']     = '*'; }
    if (!$utils->validate_input($username)) { $errors['username'] = '*'; }
    if (!$utils->validate_email($email))    { $errors['email']    = '*'; }
    if (!$utils->validate_password_strength($pswd)) { $errors['pswd'] = '*'; }
    if (!$utils->validate_match($pswd, $confirm))   { $errors['confirm'] = '*'; }
    if ($questionid <= 0)                           { $errors['question'] = '*'; }
    if (!$utils->validate_input($answer))           { $errors['answer']   = '*'; }

    if (empty($errors)) {
        if ($utils->user_email_exists($email)) {
            $errors['email'] = '*';
            $msg = 'That email is already registered.';
        } elseif ($utils->user_username_exists($username)) {
            $errors['username'] = '*';
            $msg = 'That username is already taken.';
        } else {
            $newId = $utils->create_user($fname, $lname, $username, $email, $pswd, $questionid, $answer);
            if ($newId) {
                $msg = 'Profile created. You can now log in.';
                // Clear form values after success
                $fname = $lname = $username = $email = $pswd = $confirm = $answer = '';
                $questionid = 0;
                header('Location: ../Account/login.php');
                exit;
            } else {
                $msg = 'Could not create profile. Please try again.';
            }
        }
    } else {
        if ($msg === '') $msg = 'Please correct the highlighted fields.';
    }
}
?>
