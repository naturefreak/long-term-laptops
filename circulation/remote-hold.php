<?php

//TODO: Be sure to turn these two off before going live
// error_reporting(E_ALL);
// ini_set("display_startup_errors", 1);
// ini_set("display_errors", 1);	// to screen

require "remote-utils.php";

// Loan a laptop from a remote NAU location, e.g., North Valley
$action = isset($_GET['action']) ? $_GET['action'] : 'placeHold';
$studentId = $_GET['studentId'];
$locn = $_GET['locn'];
// Barcode isn't provided for cancel holds
$barcode = isset($_GET['barcode']) ? $_GET['barcode'] : '';
switch($action) {
	case 'placeHold':
		holdLaptop($studentId, $barcode, $locn);
		break;
	case 'cancelHold':
		cancelHoldLaptop($studentId, $locn);
		break;
}

?>