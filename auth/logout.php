<?php
session_start();
session_unset();
session_destroy();
header("Location: /E-agenda/auth/login.php");
exit();
?>
