<?php
require 'get-user-office.php';

$userId = $_GET['uid'];
// $userId = 'jeh474';
echo "$userId<br>";

$result = get_approval_office($userId);
echo '<pre>'; print_r($result); echo '</pre>';
// echo '<pre>'; print_r($result['offices']); echo '</pre>';
// echo "office: {$result['offices'][0]}<br>";


?>