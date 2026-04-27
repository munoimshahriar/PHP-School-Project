<?php
/*
 |  code/blogmaintenance_hidden.php
 |  Admin removes / restores blogs and comments.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_admin('../Account/login.php');

$utils = new myfunctions();
$msg   = '';

if (isset($_POST['remove_blog']) && !empty($_POST['blogid'])) {
    $utils->remove_blog((int)$_POST['blogid']);
    $msg = 'Blog removed.';
} elseif (isset($_POST['restore_blog']) && !empty($_POST['blogid'])) {
    $utils->restore_blog((int)$_POST['blogid']);
    $msg = 'Blog restored.';
} elseif (isset($_POST['remove_comment']) && !empty($_POST['commentid'])) {
    $utils->remove_comment((int)$_POST['commentid']);
    $msg = 'Comment removed.';
}

$blogs    = $utils->get_all_blogs_for_admin();
$comments = $utils->get_all_comments_for_admin();
?>
