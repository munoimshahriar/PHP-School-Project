<?php
    include('./code/viewblog_hidden.php');
    include('./Include/header.html');
    // Show correct nav for the visitor
    if (myfunctions::is_logged_in() && myfunctions::is_admin()) {
        include('./Include/navigation.html');
    } elseif (myfunctions::is_logged_in()) {
        include('./Include/customernav.html');
    }
    include('./Include/viewblog.html');
    include('./Include/footer.html');
?>
