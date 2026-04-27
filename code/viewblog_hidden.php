<?php
/*
 |  code/viewblog_hidden.php
 |  Public blog listing. Guests may read but not post.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::start_session();

$utils  = new myfunctions();
$blogs  = $utils->get_visible_blogs();
$isLoggedIn = myfunctions::is_logged_in();
?>
