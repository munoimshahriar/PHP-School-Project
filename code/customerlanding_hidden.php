<?php
/*
 |  code/customerlanding_hidden.php
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_login('../Account/login.php');

$utils          = new myfunctions();
$me             = $utils->get_user_by_id(myfunctions::current_user_id());
$messages       = $utils->get_user_messages(myfunctions::current_user_id());
$expertSubjects = $utils->get_expert_subjects_for_user(myfunctions::current_user_id());
?>
