<?php
require_once 'config.php';
session_destroy();
setFlash('You have been logged out', 'info');
redirect('login.php');
?>