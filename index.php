<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: /stock_system/dashboard.php');
} else {
    header('Location: /stock_system/login.php');
}
exit;