<?php
session_start();
session_destroy();
header('Location: /stock_system/login.php');
exit;