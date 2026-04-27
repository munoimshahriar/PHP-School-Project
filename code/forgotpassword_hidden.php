<?php
/*
 |  code/forgotpassword_hidden.php
 |  Step 1: verify user's secret question / answer.
 |  Step 2: set a new password (if verified).
 */
require_once __DIR__ . '/../utility.php';
myfunctions::start_session();

$utils    = new myfunctions();
$questions = $utils->get_secret_questions();

$email      = '';
$answer     = '';
$questionid = 0;
$password   = '';
$confirm    = '';
$msg        = '';
$errors     = [];

if (isset($_POST['clear'])) {
    unset($_SESSION['pwreset_uid']);
    header('Location: ../index.php');
    exit;
}

// --- Step 1: verify -----------------------------------------------------
if (isset($_POST['verifyemail'])) {
    $email      = trim($_POST['email']    ?? '');
    $answer     = trim($_POST['answer']   ?? '');
    $questionid = (int)($_POST['question'] ?? 0);

    if (!$utils->validate_email($email)) { $errors['email']    = '*'; }
    if ($questionid <= 0)                { $errors['question'] = '*'; }
    if (!$utils->validate_input($answer)){ $errors['answer']   = '*'; }

    if (empty($errors)) {
        $uid = $utils->verify_secret_answer($email, $questionid, $answer);
        if ($uid > 0) {
            $_SESSION['pwreset_uid'] = $uid;
            $msg = 'Identity verified. Please choose a new password below.';
        } else {
            $msg = 'Could not verify answer.';
        }
    } else {
        $msg = 'Please complete every field.';
    }
}

// --- Step 2: change -----------------------------------------------------
if (isset($_POST['change'])) {
    if (empty($_SESSION['pwreset_uid'])) {
        $msg = 'Please verify your secret question first.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm']  ?? '';

        if (!$utils->validate_password_strength($password)) { $errors['password'] = '*'; }
        if (!$utils->validate_match($password, $confirm))   { $errors['confirm']  = '*'; }

        if (empty($errors)) {
            if ($utils->update_user_password((int)$_SESSION['pwreset_uid'], $password)) {
                unset($_SESSION['pwreset_uid']);
                $msg = 'Password updated. You may now log in.';
                header('Location: ../Account/login.php');
                exit;
            } else {
                $msg = 'Could not update password.';
            }
        } else {
            $msg = 'Please fix the highlighted fields.';
        }
    }
}

$verified = !empty($_SESSION['pwreset_uid']);
?>
