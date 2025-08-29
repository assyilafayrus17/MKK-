<?php
session_start();
session_destroy(); // Menghancurkan sesi
header("Location: index.php"); // Mengarahkan kembali ke halaman login
exit;
?>