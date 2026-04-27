<?php
/*
 |  code/createblog_hidden.php
 |  Registered users create a blog entry. Guests are redirected.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_login('../Account/login.php');

$utils    = new myfunctions();
$subjects = $utils->get_active_subjects();

$subjectid = 0;
$title     = '';
$body      = '';
$msg       = '';
$errors    = [];

if (isset($_POST['clear'])) {
    header('Location: ./landing.php');
    exit;
}

if (isset($_POST['create'])) {
    $subjectid = (int)($_POST['subject'] ?? 0);
    $title     = trim($_POST['title'] ?? '');
    $body      = trim($_POST['body']  ?? '');

    if ($subjectid <= 0)                    { $errors['subject'] = '*'; }
    if (!$utils->validate_input($title))    { $errors['title']   = '*'; }
    if (!$utils->validate_input($body))     { $errors['body']    = '*'; }

    if (empty($errors)) {
        $newId = $utils->create_blog($subjectid, $title, $body, myfunctions::current_user_id());
        if ($newId) {
            header('Location: ../viewblog.php');
            exit;
        } else {
            $msg = 'Could not create blog entry.';
        }
    } else {
        $msg = 'Please correct the highlighted fields.';
    }
}
?>
