<?php
  require realpath($_SERVER["DOCUMENT_ROOT"])."/vendor/autoload.php";

  $cl = new Checklogin;
  if($cl->isLoggedIn()){
    $cl->logout();
  }else{
    header("Location: index.php");
    exit();
  }
?>