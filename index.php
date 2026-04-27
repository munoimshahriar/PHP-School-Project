<?php
    require_once __DIR__ . '/utility.php';
    myfunctions::start_session();

    // If a logged-in user lands here, send them to the proper landing page.
    if (myfunctions::is_logged_in()) {
        if (myfunctions::is_admin()) {
            header('Location: ./administration/landingpage.php');
        } else {
            header('Location: ./Customer/landing.php');
        }
        exit;
    }

    include('./Include/header.html');
    include('./Include/index.html');
    include('./Include/footer.html');
?>
