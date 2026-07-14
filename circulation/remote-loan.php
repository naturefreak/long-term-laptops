<?php
//TODO: Be sure to turn these two off before going live
// error_reporting(E_ALL);
// ini_set("display_startup_errors", 1);
// ini_set("display_errors", 1);	// to screen

require("remote-utils.php");

// Loan a laptop or charger
$studentId = $_GET['studentId'];
$barcode = $_GET['barcode'];
$locn = $_GET['locn'];

// Get type of loan if it's set; else use the default after the null coalescing operator ??
//WARNING! Null coalescing operator won't work on Alex!
// $type = $_GET['type'] ?? '';
$type = '';
if(isset($_GET['type'])) {
	$type = $_GET['type'];
} 

if($type == 'charger') {
	loanCharger($studentId, $barcode, $locn);
} else {
	loanLaptop($studentId, $barcode, $locn);
}
?>