<?php
/*
 |  code/usermaintenance_hidden.php
 |  Admin: block / unblock, promote super user, assign/remove expert,
 |  reset password, post message / warning.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::require_admin('../Account/login.php');

$utils = new myfunctions();
$msg   = '';

$uid = (int)($_POST['userid'] ?? 0);

if ($uid > 0) {
    if     (isset($_POST['block']))      { $utils->set_user_blocked($uid, true);  $msg = 'User blocked.'; }
    elseif (isset($_POST['unblock']))    { $utils->set_user_blocked($uid, false); $msg = 'User unblocked.'; }
    elseif (isset($_POST['makesuper']))  { $utils->set_super_user($uid, true);    $msg = 'Granted super user.'; }
    elseif (isset($_POST['revokesuper'])){ $utils->set_super_user($uid, false);   $msg = 'Revoked super user.'; }
    elseif (isset($_POST['resetpw'])) {
        $newPw = trim($_POST['newpw'] ?? '');
        if (strlen($newPw) < 6) {
            $msg = 'New password must be at least 6 characters.';
        } else {
            $utils->update_user_password($uid, $newPw);
            $msg = 'Password reset. New password: ' . htmlspecialchars($newPw, ENT_QUOTES, 'UTF-8');
        }
    }
    elseif (isset($_POST['sendmsg'])) {
        $text = trim($_POST['msgtext'] ?? '');
        if ($text !== '') { $utils->post_user_message($uid, $text); $msg = 'Message posted.'; }
        else              { $msg = 'Message cannot be empty.'; }
    }
    elseif (isset($_POST['add_expert'])) {
        $sid = (int)($_POST['subjectid'] ?? 0);
        if ($sid > 0) { $utils->assign_expert($uid, $sid); $msg = 'Expert assigned.'; }
    }
    elseif (isset($_POST['remove_expert'])) {
        $sid = (int)($_POST['subjectid'] ?? 0);
        if ($sid > 0) { $utils->remove_expert($uid, $sid); $msg = 'Expert removed.'; }
    }
}

$users    = $utils->get_all_users();
$subjects = $utils->get_active_subjects();
?>
