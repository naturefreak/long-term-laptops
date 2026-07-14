<?php
    include 'db/database-authentication.php';
    
	// This file writes to Database with user's request

	// For debugging and creating a table, use SQLPLUS
	// Connect to DEV database using:
	//	username: LTSADMIN
	//  password: eta2892a2@itsdev
	//
	// Set some parameters for easier viewing of all columns:
	// SET WRAP OFF;
	// SET LINESIZE 500;
	//
	// Create table:
	// CREATE TABLE LTL (
	// UNIQUE_ID NUMBER(11) CONSTRAINT pk_id PRIMARY KEY,
	// USER_ID VARCHAR2(15) NOT NULL,
	// USER_NAME VARCHAR2(50) NOT NULL,
	// OFFICE VARCHAR2(10) NOT NULL,
	// DATE_APPLIED DATE,
	// DATE_APPROVED DATE,
	// DATE_DENIED DATE,
	// ALL_OFFICES VARCHAR2(30),
	// UNAVAILABLE VARCHAR2(30)
	// );
	// Be sure to commit after command:
	// COMMIT;
	//
	// Add auto increment to UNIQUE_ID field (give it a name of seq_laptops):
	// CREATE SEQUENCE seq_laptops START WITH 1 INCREMENT BY 1 NOMAXVALUE;
	// COMMIT;
	//
	// Add some data (or use current_timestamp to insert current date/time):
	// INSERT INTO LTL VALUES(seq_laptops.nextval, 'jeh474', 'Jack Hallin', 'other', TO_DATE('2023-07-19','yyyy-mm-dd'), '' );
	//
	// If you try to create the same table again, be sure to change the primary key constraint (pk_id) to another name
	//

    // Display all rows in table using SELECT statement in SQLPLUS:
    // select unique_id,first_name,stotal,to_char(request_date,'MM-DD-YY HH:MI') as req_date,to_char(charged_date,'MM-DD-YY HH:MI') as charge_date from ebiz_fines order by unique_id;

	// To view a Production database's data in SQL Developer, go to itsprd > Other Users > LTSADMIN > Tables > USX_EBIZ_FINES

    // Select Production or Development database
	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
        $m = oci_error();
        $err = "db.php" . $m['message'] . "<br>";
		echo $err;
        exit;
    } 
        
	// Use a unique ID column in table in case a user submits more than 1 request (DB auto increments it for us)

    // Need to create sequence once and then it should be good to go, OR you can do this in SQL Plus as described above
    // $sqlAutoInc = oci_parse($conn, "CREATE SEQUENCE seq_unique_id MINVALUE 1 START WITH 1 INCREMENT BY 1 CACHE 10");
    // oci_execute($sqlAutoInc);
	//
	// You can also do this in SQL Developer when you do a Create Table. it's part of the "trigger".

    $userId = (!empty($_POST['userid'])) ? $_POST['userid'] : '';
    $name = (!empty($_POST['name'])) ? $_POST['name'] : '';
    $email = (!empty($_POST['email'])) ? $_POST['email'] : '';
    $office = (!empty($_POST['office'])) ? $_POST['office'] : '';
    $campus = (!empty($_POST['campus'])) ? $_POST['campus'] : '';
    $justification = (!empty($_POST['justification'])) ? $_POST['justification'] : '';

	// Use comma separated string for simplicity of accessing in the database
	$allOffices = (!empty($_POST['alloffices'])) ? $_POST['alloffices'] : '';
	$unavailable = (!empty($_POST['unavailable'])) ? $_POST['unavailable'] : '';

	// We don't need to explicitly use a database sequence for generating the UNIQUE_ID, because we defined it when we created the table
	$query = "INSERT INTO LTSADMIN.LTL (USER_ID,USER_NAME,USER_EMAIL,OFFICE,JUSTIFICATION,ALL_OFFICES,DATE_APPLIED,UNAVAILABLE,CAMPUS) 
	VALUES(:userid,:username,:email,:office,:justification,:alloffices,current_timestamp,:unavailable,:campus) RETURNING UNIQUE_ID INTO :record_id";
	$sqlAddRow = oci_parse($conn, $query);
	
	// If we bind these, the INSERT VALUES should use the bind variables instead of PHP variables, e.g., :userid instead of $userId
	oci_bind_by_name($sqlAddRow, ':userid', $userId);
	oci_bind_by_name($sqlAddRow, ':username', $name);
	oci_bind_by_name($sqlAddRow, ':email', $email);
	oci_bind_by_name($sqlAddRow, ':office', $office);
	oci_bind_by_name($sqlAddRow, ':campus', $campus);
	oci_bind_by_name($sqlAddRow, ':justification', $justification);
	oci_bind_by_name($sqlAddRow, ':alloffices', $allOffices);
	oci_bind_by_name($sqlAddRow, ':unavailable', $unavailable);
	oci_bind_by_name($sqlAddRow, ':record_id',$uniqueId, -1, SQLT_INT);
	if(oci_execute($sqlAddRow, OCI_COMMIT_ON_SUCCESS)) {
		$num = oci_num_rows($sqlAddRow);
		if($num == 0) {
			$result = "FAIL, Unable to save request into database for user " . $userId;
		} else {
			$result = "SUCCESS, Request entered into database for user " . $userId;
		}
	} else {
		$result = "FAIL, Error inserting row into database for user " . $userId;
	}

	// echo $result;
	//TODO: Change return values to JSON encoded values, then JSON parse them in the Javascript. That avoids the \r\n values 
	echo json_encode($result);

	oci_close($conn);


?>