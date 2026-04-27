<?php
    include('../code/createsubject_hidden.php');
    include('../Include/headerfolder.html');
    if (myfunctions::is_admin()) {
        include('../Include/navigation.html');
    } else {
        include('../Include/customernav.html');
    }
    include('../Include/createsubject.html');
    include('../Include/footer.html');
?>
