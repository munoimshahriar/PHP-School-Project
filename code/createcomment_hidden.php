<?php
/*
 |  code/createcomment_hidden.php
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_login('../Account/login.php');

$utils  = new myfunctions();
$msg    = '';
$errors = [];

$blogid = (int)($_GET['blog'] ?? $_POST['blogid'] ?? 0);
$blog   = $blogid > 0 ? $utils->get_blog_by_id($blogid) : null;

if (!$blog) {
    header('Location: ../viewblog.php');
    exit;
}

$comment = '';

if (isset($_POST['clear'])) {
    header('Location: ../viewblog.php');
    exit;
}

if (isset($_POST['create'])) {
    $comment = trim($_POST['comment'] ?? '');
    if (!$utils->validate_input($comment)) {
        $errors['comment'] = '*';
        $msg = 'Comment cannot be empty.';
    } else {
        if ($utils->create_comment($blogid, myfunctions::current_user_id(), $comment)) {
            header('Location: ../viewblog.php');
            exit;
        } else {
            $msg = 'Could not save comment.';
        }
    }
}
?>
