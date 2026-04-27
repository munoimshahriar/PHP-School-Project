<?php
/*
 |  code/createsubject_hidden.php
 |  Admin OR super user can create a subject.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_login('../Account/login.php');

if (!myfunctions::is_admin() && !myfunctions::is_super_user()) {
    header('Location: ../Customer/landing.php');
    exit;
}

$utils    = new myfunctions();
$subjects = $utils->get_active_subjects();
$title    = '';
$msg      = '';
$errors   = [];

if (isset($_POST['clear'])) {
    header('Location: ' . (myfunctions::is_admin() ? './landingpage.php' : '../Customer/landing.php'));
    exit;
}

if (isset($_POST['create'])) {
    $title = trim($_POST['title'] ?? '');
    if (!$utils->validate_input($title)) {
        $errors['title'] = '*';
        $msg = 'Please enter a subject title.';
    } elseif ($utils->subject_exists($title)) {
        $errors['title'] = '*';
        $msg = 'That subject already exists.';
    } else {
        $id = $utils->create_subject($title);
        if ($id) {
            $msg      = 'Subject created.';
            $title    = '';
            $subjects = $utils->get_active_subjects();
        } else {
            $msg = 'Could not create subject.';
        }
    }
}
?>
