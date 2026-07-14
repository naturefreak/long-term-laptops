<?php
//TODO: Be sure to turn these two off before going live
error_reporting(E_ALL);
ini_set("display_startup_errors", 1);
ini_set("display_errors", 1);	// to screen

require("remote-utils.php");

// Place laptop in equipment repair status
// $studentId = $_GET['studentId'];
$barcode = $_GET['barcode'];
$locn = $_GET['locn'];
$cmd = $_GET['command'];

// command can be 'REPAIR' or 'REPAIR-DONE'
repairLaptop($barcode, $locn, $cmd);

?>