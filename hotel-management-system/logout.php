<?php require 'config.php'; if(!empty($_SESSION['user'])) log_activity($pdo,'Logout','User logged out'); $_SESSION=[]; session_destroy(); redirect('login.php');
