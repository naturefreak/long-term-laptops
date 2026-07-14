<?php
require("remote-utils.php");

// Return a laptop 
$barcode = $_GET['barcode'];
$locn = $_GET['locn'];
returnLaptop($barcode, $locn);

?>