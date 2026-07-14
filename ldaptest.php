<?php

// Define RDN and password for LDAP bind
$ldaprdn  = 'cn=Library Feed, ou=applications, dc=nau, dc=edu';
$ldappass = 'nrGf63{,v+p5hi>?4aZ,J&few';  

// TESTING
// Get user id from URL parameter. Define user id below this block if you want to hardcode the user id
if(isset($_GET['uid'])) {
	$login_uid = $_GET['uid'];
}
// $login_uid = 'jeh474';

// Sample students from Margot:
// $login_uid = 'reh94'; 	// (Rhianna Elysse Hernandez), Hispanic, FirstGen, DISLN	enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'amh2522';	// (Abigail M Hall), FirstGen, FLGMT				enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'kvc59';	// (Khaterina Castigliata), AmerInd, Black, Pacific, FirstGen, PERSL			enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'erj6';		// (Elmer Ray Jackson), AmerInd, Hispanic, FirstGen		enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'yd39';		// (Mandy Dang), International, Asian				enrollment status not defined, edupersonaffiliation is defined

// Other students to test locations and campuses with
// $login_uid = 'brj4'; 	// (Brent Robert Jarles), NVLLY student				enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'saf7';		// (Sommer Anne Dunn), YAVAP   NAU-Yavapai student	enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'aa2692';	// CHGIL  Chandler-Gilbert Cmty Coll student		enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'pa583';	// (Pablo Abion Buil), CIE/International, FLGMT		enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'aa5737';	// (Pablo Abion Buil), CIE/International, FLGMT		enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'mrd99';	// (Megan R Contreras), PHBIO campus				enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'na827';	// (Noor Abdallah), PHBIO campus					enrollment status not defined, edupersonaffiliation is defined
// $login_uid = 'fcl3';		// YUMA student

// $login_uid = 'kp2355'; 		// (Krishna Dev Palem), FLGMT, NOT ENROLLED, DEGREE COMPLETED


$ldapconn = ldap_connect("ldaps://ldap.nau.edu")
    or die("Could not connect to LDAP server.");

    // Bind to ldap server
    $ldapbind = ldap_bind($ldapconn, $ldaprdn, $ldappass);

    // Verify binding
    if ($ldapbind) {
    	// echo "LDAP bind successful for user " . $login_uid . "<br>";
		
		$result = ldap_search($ldapconn, "ou=people,dc=nau,dc=edu", "uid=" . $login_uid);
		$data = ldap_get_entries($ldapconn, $result);

		// Assume just one match, since user ids are unique
		$x = $data[0];
		echo '<pre>'; print_r($x); echo '</pre>' . "<br>";


	} else {
		echo "Could not LDAP bind\n";
	}


?>