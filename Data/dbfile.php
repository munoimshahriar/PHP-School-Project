<?php
/*
 |  Data/dbfile.php
 |  --------------------------------------------------------------------
 |  Creates the one shared mysqli connection used by the Utility class.
 */

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'wikiblog';

$connection = new mysqli($host, $user, $pass, $db);

if ($connection->connect_errno) {
    die('Database connection failed: ' . htmlspecialchars($connection->connect_error));
}

$connection->set_charset('utf8mb4');
?>
