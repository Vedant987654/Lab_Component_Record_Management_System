<?php
session_start();
session_destroy();
header("Location: index.php");
header("Location: dashboard_student.php");
header("Location: dashboard_admin.php");
?>