<?php
    error_reporting(E_ALL);
    // include 'db/database-authentication.php';
    include '../db/database-authentication.php';
    
	// For debugging, use SQLPLUS
	// Connect to DEV database using:
	//	username: LTSADMIN
	//  password: eta2892a2@itsdev
	//
	// Create table:
	// CREATE TABLE UX_COMMENTS(
	// UNIQUE_ID NUMBER(11),
	// GOAL VARCHAR2(128),
	// CONSTRAINT pk_emp PRIMARY KEY (UNIQUE_ID)
	// );
	// Be sure to commit after command:
	// COMMIT;
	//
	// Add auto increment to UNIQUE_ID field (give it a name of comments_seq):
	// CREATE SEQUENCE comments_seq START WITH 1 INCREMENT BY 1 NOMAXVALUE;
	// COMMIT;
	//
	// List table:
	//	DESCRIBE UX_COMMENTS
	//
	// Add some data
	// INSERT INTO UX_COMMENTS VALUES(comments_seq.nextval, 'I love the library');
	// COMMIT;
	//
	// View data:
	// SELECT * FROM UX_COMMENTS;
	//
    // Display all rows in table using SELECT statement in SQLPLUS:
    // select unique_id,first_name,stotal,to_char(request_date,'MM-DD-YY HH:MI') as req_date,to_char(charged_date,'MM-DD-YY HH:MI') as charge_date from ebiz_fines order by unique_id;

	// To view Production database table data in SQL Developer, go to itsprd > Other Users > LTSADMIN > Tables > USX_EBIZ_FINES

    // Select Production or Development database
	$conn = oci_connect($dbUsername, $dbPassword, $dbDatabase);
	if (!$conn) {
        $m = oci_error();
        error_log("db.php" . $m['message'] . "<br>");
        exit;
    } 
    else {
        error_log("db.php: Connected to database!" . "<br>");
    }
        
    // Need to create sequence once and then it should be good to go
    // $sqlAutoInc = oci_parse($conn, "CREATE SEQUENCE seq_unique_id MINVALUE 1 START WITH 1 INCREMENT BY 1 CACHE 10");
    // oci_execute($sqlAutoInc);
    
    // $uniqueId = (!empty($_POST['uniqueid'])) ? $_POST['uniqueid'] : '';
    // $firstName = (!empty($_POST['firstname'])) ? $_POST['firstname'] : '';
    // $lastName = (!empty($_POST['lastname'])) ? $_POST['lastname'] : '';
    // $email = (!empty($_POST['email'])) ? $_POST['email'] : '';
    // $total = (!empty($_POST['stotal'])) ? $_POST['stotal'] : '';
    $userId = (!empty($_POST['userid'])) ? $_POST['userid'] : '';
    $office = (!empty($_POST['office'])) ? $_POST['office'] : '';
    
    // Query will add a row with transaction information and return transaction's unique ID

    // Production table = LTSADMIN.USX_EBIZ_FINES
	// Dev table = LTSADMIN.EBIZ_FINES
    // $query = "INSERT INTO LTSADMIN.USX_LTL 
    // $query = "INSERT INTO LTSADMIN.LTL 
    //         (USER_ID,OFFICE,DATE_APPLIED,DATE_APPROVED) 
    //         VALUES (seq_unique_id.nextval,'$firstName','$lastName','$userId','$email',current_timestamp,'$merchantId','$total')
    //         RETURNING UNIQUE_ID INTO :record_id";

	// Which column are we inserting into?
	// Let's try DATE_APPLIED first, which is what's sent with student form
	// How to only write to specific columns?
	// $dateSent = current_timestamp;

	// Current date/time in the specified time zone.
	$date = new DateTimeImmutable('now', new DateTimeZone('America/Phoenix'));
	// Just save the date in table
	$dateSent = $date->format('Y-m-d');
	echo "dateSesnt: " . $dateSent . "\n";

    $query = "INSERT INTO LTSADMIN.LTL 
            (USER_ID,OFFICE,DATE_APPLIED) 
            VALUES ('$userId','$office','$dateSent')";
    $sqlAddRow = oci_parse($conn, $query);
    
    error_log("query: " . $query);

    oci_bind_by_name($sqlAddRow, ':userid', $userId);
    oci_bind_by_name($sqlAddRow, ':office', $office);
    oci_bind_by_name($sqlAddRow, ':datesent', $dateSent);
    // oci_bind_by_name($sqlAddRow,':record_id',$uniqueId, -1, SQLT_INT);

    if(oci_execute($sqlAddRow, OCI_COMMIT_ON_SUCCESS)) {
        $num = oci_num_rows($sqlAddRow);
        if($num == 0) {
            error_log("db.php: Warning: 0 rows inserted into database");
        } else {
            error_log("db.php: " . $num . " rows inserted into database<br>");
            echo $userId;
        }
    } else {
        error_log("Error inserting row into database");
    }

    oci_close($conn);

?>