<?php
/*
 |  code/login_hidden.php
 |  Processes the Login form. All DB activity is delegated to the
 |  Utility class.
 */
require_once __DIR__ . '/../utility.php';
myfunctions::start_session();

$username = '';
$msg      = '';
$errors   = [];

$utils = new myfunctions();

if (isset($_POST['login'])) {
    // Accept either username OR email in the "username" field.
    $username = trim($_POST['username'] ?? '');
    $pswd     = $_POST['pswd'] ?? '';

    if (!$utils->validate_input($username)) { $errors['username'] = '*'; }
    if (!$utils->validate_input($pswd))     { $errors['pswd']     = '*'; }

    if (empty($errors)) {
        $row = $utils->find_user_for_login($username);
        if (!$row) {
            $msg = 'Invalid username or password.';
        } elseif ((int)$row['status'] === 0) {
            $msg = 'Your account has been blocked. Please contact the administrator.';
        } elseif (!password_verify($pswd, $row['password'])) {
            $msg = 'Invalid username or password.';
        } else {
            $_SESSION['user_id']       = (int)$row['userid'];
            $_SESSION['username']      = $row['username'];
            $_SESSION['firstname']     = $row['firstname'];
            $_SESSION['lastname']      = $row['lastname'];
            $_SESSION['email']         = $row['emailaddress'];
            $_SESSION['is_admin']      = ((int)$row['role'] === 1);
            $_SESSION['is_super_user'] = ((int)$row['superuser'] === 1);

            if ($_SESSION['is_admin']) {
                header('Location: ../administration/landingpage.php');
            } else {
                header('Location: ../Customer/landing.php');
            }
            exit;
        }
    } else {
        $msg = 'Please fill in both fields.';
    }
}
?>
