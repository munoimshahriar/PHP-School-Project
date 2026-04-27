<?php
/*
 |  code/adminlanding_hidden.php
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_admin('../Account/login.php');

$utils      = new myfunctions();
$users      = $utils->get_all_users();
$blogs      = $utils->get_all_blogs_for_admin();
$countUsers = count($users);
$countBlogs = count($blogs);
?>
