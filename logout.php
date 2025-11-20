<?php
session_start();
session_destroy();
header('Location: /tracker/index.php');
exit;
?>
