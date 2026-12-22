<?php
    require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";
    
    $cl = new Checklogin();

    header('Location: /app-index.php');
    exit;
?>