<?php
session_start();
session_unset();
session_destroy();
header("Location: pro-signin.html");
exit();
?>
