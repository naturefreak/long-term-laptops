<?php
// Move common code to a non-web-discoverable, to prevent exploits
// include 'data-utils.php';
include "/home/cline/include/laptops/utility.php";

// Return it as a JSON string
$laptops = getAllLaptopData($laptops);
// echo json_encode($laptops);
echo json_encode($laptops);

?>
