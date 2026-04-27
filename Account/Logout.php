<?php
    require_once __DIR__ . '/../utility.php';
    myfunctions::start_session();
    $_SESSION = [];
    if (session_id() !== '') {
        session_destroy();
    }
    header('Location: ../index.php');
    exit;
?>
