//TODO: Convert all the directory names to the one we want to use and move the files there
//
// Main JavaScript file that interfaces with Remote Circulation Utility and initiates actions, e.g., hold, loan, return, repair laptop
//
function holdItem(userid, barcode, locationCode) {
	console.log("userid: " + userid);
	console.log("barcode: " + barcode);
	var myurl = 'https://library.nau.edu/ltl/circulation/remote-hold.php?action=placeHold&studentId=' + userid;
	myurl += '&barcode=' + barcode;
	myurl += '&locn=' + locationCode;
	console.log("myurl: " + myurl);

	$.ajax({ url : myurl 
		})
		.done(function(data) {
			console.log("data from holdItem(): " + data);

			// Clean up return data of white space and line feeds
			data = data.trim().replace(/[\r\n]/g, "");

			// Data is returned as:
			// SUCCESS|FAIL,data or message
			var holdArr = data.split(',');

			console.log("holdArr[0]: " + holdArr[0]);

			// Set up text for modal before displaying the modal. Text will depend on whether
			// we had any errors or not.
			if(holdArr[0] == "FAIL") {
				$('#holdModalHeader').text('Unable to Place Hold!');
				$("#holdModal1").text(holdArr[1]);
				$("#holdModal2").text("Please contact the Cline Library Ask Us desk if you need additional assistance at (928) 523-2173.");	
			} else {
				// Fill in the text and new due date before displaying the modal
				$('#holdModalHeader').text('Hold Placed Successfully!');
				console.log("holdArr[1]: " + holdArr[1]);
				$('#holdModal1').text(holdArr[1]);
				$('#holdModal2').text("");	// Make sure this field is cleared 

				let username = holdArr[1].replace("Hold placed for", "").trim();

				// Display on form, making sure to erase the cancel hold info
				$("#holdInfo").text("Hold placed for " + username);
				$("#cancelInfo").text("");

				if(locationCode == "CLINE") {
					// Only display print message and invoke Windows print function for CLINE laptops
					$('#holdModal2').text("Once you print the request slip or write it on a piece of paper, please attach it to laptop. Thanks!");	

					// Define HTML to display for print slip
					//TODO: Add a margin?
					let htmlStr = 
					`<html>
					<head>
					<title>Print Slip for Long-term Laptop Request</title>
					<style>
					html { font-size: 36px;}
					body { margin: 2in; }
					</style>
					</head>
					<h3>Hold Request for Long-term Laptop</h3>
					<p>Name: ${username}</p>
					<p>User ID: ${userid}</p>
					</body>
					</html>
					`;

					var w = window.open();
					if(!w) {
						console.log("This browser does not support window.open() or window.print()");
						$('#holdModal2').text("Please be sure to print a request slip OR write user's name on paper and attach to laptop. Thanks!");	
					} else {
						w.document.write(htmlStr);
						w.print();
						w.close();
					}
				}

				//TODO: Is this necessary? Put in failure mode too.
				$('#holdModal').on('hidden.bs.modal', function(e) {
					// Make sure it doesn't interfere with other functions
					$('#holdModal').modal('dispose');		
				});
			}

			// Clear the background message before we display the modal.
			$('.processingMsg').hide();

			// Display the modal
			$('#holdModal').modal('show');
		})
		.fail(function(jqXHR, textStatus) {
			$("#holdModal1").text('There was an error placing hold on item: ' + textStatus);
	}); // END AJAX call
} //END holdItem



// Process cancel hold request
function cancelHold(userid, locationCode) {
	console.log("userid: " + userid);
	var myurl = 'https://library.nau.edu/ltl/circulation/remote-hold.php?action=cancelHold&studentId=' + userid;
	myurl += '&locn=' + locationCode;
	console.log("myurl: " + myurl);

	$.ajax({ url : myurl
		})
		.done(function(data) {
			console.log("data from cancelHold: " + data);

			// Get status first, then data
			var holdArr = data.split(',');
			console.log("holdArr[0]: " + holdArr[0]);

			// Set up text for modal before displaying the modal. Text will depend on whether
			// we had any errors or not.
			if(holdArr[0] == "FAIL") {
				$('#holdModalHeader').text('Unable to Cancel Hold!');
				$("#holdModal1").text(holdArr[1]);
				$("#holdModal2").text("");	// Make sure this field is cleared
			} else {
				// Fill in the text before displaying the modal
				$('#holdModalHeader').text('Hold Canceled Successfully!');
				console.log("holdArr[1]: " + holdArr[1]);
				$('#holdModal1').text(holdArr[1]);


				$('#holdModal2').text("");	// Make sure this field is cleared
				// $('#holdModal2').text("Once you print the request slip or write on a piece of paper, please attach it to laptop. Thanks!");	

				// let username = holdArr[1].replace("Hold placed for", "").trim();

				// Try writing to main page too
				$("#cancelInfo").text("Hold canceled for " + userid);
				$("#holdInfo").text("");


				//TODO: Is this necessary? Put in failure mode too.
				$('#holdModal').on('hidden.bs.modal', function(e) {
					// Make sure it doesn't interfere with other functions
					$('#holdModal').modal('dispose');		
				});
			}

			// Clear the background message before we display the modal.
			$('.processingMsg').hide();

			// Display the modal
			$('#holdModal').modal('show');
		})
		.fail(function(jqXHR, textStatus, error) {
			$("#loanModal1").text(`There was an error loaning item: ${textStatus} , ${error}`);
	}); //END AJAX call

} // END cancelHold


function loanItem(userid, barcode, locationCode) {
	console.log("userid: " + userid);
	console.log("barcode: " + barcode);
	var myurl = 'https://library.nau.edu/ltl/circulation/remote-loan.php?studentId=' + userid;
	myurl += '&barcode=' + barcode;
	myurl += '&locn=' + locationCode;
	console.log("loanItem url: " + myurl);

	$.ajax({ url : myurl
		})
		.done(function(data) {
			console.log("data from loanItem(): " + data);

			// Get status first, then data
			var loanArr = data.split(',');
			console.log("loanArr[0]: " + loanArr[0]);

			// Set up text for modal before displaying the modal. Text will depend on whether
			// we had any errors or not.
			if(loanArr[0] == "FAIL") {
				$('#loanModalHeader').text('Unable to Loan Item!');
				$("#loanModal1").text(loanArr[1]);
				$("#loanModal2").text("");	// Make sure this field is cleared
			} else {
				// Fill in the text and new due date before displaying the modal
				$('#loanModalHeader').text('Item Loaned Successfully!');
				$('#loanModal1').text('Your item will now be due on:');
				console.log("loanArr[1]: " + loanArr[1]);
				var newDateStr = convertDateString(loanArr[1]);
				$('#loanModal2').text(newDateStr);

				// Leave message on main screen
				$("#loanInfo").text("Loan Success. Due date: " + newDateStr);

				//TODO: Is this necessary?
				$('#loanModal').on('hidden.bs.modal', function(e) {
					// Make sure it doesn't interfere with other functions
					$('#loanModal').modal('dispose');		
				});
			}

			// Clear the background message before we display the modal.
			$('.processingMsg').hide();

			// Display the modal
			$('#loanModal').modal('show');
		})
		.fail(function(jqXHR, textStatus, error) {
			$("#loanModal1").text(`There was an error loaning item: ${textStatus} , ${error}`);
	}); //END AJAX call

} //END loanItem


//JACK TODO: Make sure it overrides due date to end of academic year
function loanCharger(userid, barcode, locationCode) {
	console.log("userid: " + userid);
	console.log("barcode: " + barcode);
	var myurl = 'https://library.nau.edu/ltl/circulation/remote-loan.php?studentId=' + userid;
	myurl += '&barcode=' + barcode;
	myurl += '&locn=' + locationCode;
	myurl += '&type=charger';
	console.log("loanCharger url: " + myurl);

	$.ajax({ url : myurl
		})
		.done(function(data) {
			console.log("data from loanCharger(): " + data);

			// Get status first, then data
			var loanArr = data.split(',');
			console.log("loanArr[0]: " + loanArr[0]);

			// Set up text for modal before displaying the modal. Text will depend on whether
			// we had any errors or not.
			if(loanArr[0] == "FAIL") {
				$('#loanModalHeader').text('Unable to Loan Charger!');
				$("#loanModal1").text(loanArr[1]);
				$("#loanModal2").text("");	// Make sure this field is cleared
			} else {
				// Fill in the text and new due date before displaying the modal
				$('#loanModalHeader').text('Charger Loaned Successfully!');
				$('#loanModal1').text('Your charger will now be due on:');
				console.log("loanArr[1]: " + loanArr[1]);
				var newDateStr = convertDateString(loanArr[1]);
				$('#loanModal2').text(newDateStr);

				// Leave message on main screen
				$("#loanChargerInfo").text("Charger Loan Success. Due date: " + newDateStr);

				//TODO: Is this necessary?
				$('#loanModal').on('hidden.bs.modal', function(e) {
					// Make sure it doesn't interfere with other functions
					$('#loanModal').modal('dispose');		
				});
			}

			// Clear the background message before we display the modal.
			$('.processingMsg').hide();

			// Display the modal
			$('#loanModal').modal('show');
		})
		.fail(function(jqXHR, textStatus, error) {
			$("#loanModal1").text(`There was an error loaning charger: ${textStatus} , ${error}`);
	}); //END AJAX call

} //END loanCharger


function returnItem(barcode, locationCode) {
	console.log("barcode: " + barcode);
	var myurl = 'https://library.nau.edu/ltl/circulation/remote-return.php?barcode=' + barcode;
	myurl += '&locn=' + locationCode;
	console.log("myurl: " + myurl);

	$.ajax({ url : myurl
		})
		.done(function(data) {
			console.log("data from returnItem(): " + data);

			// Get status first, then data
			var returnArr = data.split(',');
			console.log("returnArr[0]: " + returnArr[0]);
			console.log("returnArr[1]: " + returnArr[1]);
			console.log("returnArr[2]: " + returnArr[2]);

			// Set up text for modal before displaying the modal. 
			// Text will depend on whether we had any errors or not.
			if(returnArr[0] == "FAIL") {
				$('#returnModalHeader').text('Unable to Return Item!');
				$("#returnModal1").text(returnArr[1]);
				$("#returnModal2").text("");	// Make sure this field is cleared
			} else {
				$('#returnModalHeader').text(returnArr[1]);
				$("#returnModal1").text(returnArr[2]);	
				$('#returnModal2').text('Please prepare the item for next user or return it to shelf.');

				// Leave message on main screen
				$("#returnInfo").text("Return Success");


				// Make sure it doesn't interfere with other functions
				$('#returnModal').on('hidden.bs.modal', function(e) {
					$('#returnModal1').text('');
					$('#returnModal2').text('');
					$('#returnModal').modal('dispose');		
				});
			}

			// Clear the processing message before we display the modal.
			$('.processingMsg').hide();

			// Display the modal
			$('#returnModal').modal('show');
		})
		.fail(function(jqXHR, textStatus, error) {
			// $("#returnModal1").text('There was an error loaning item: ' + data);
			$("#returnModal1").text(`There was an error returning item: ${textStatus} , ${error}`);
	}); // END AJAX call

} //END returnItem



// Use the same PHP file to process both the repair and repair done commands
function repairItem(barcode, locationCode) {
	console.log("barcode: " + barcode);
	var myurl = 'https://library.nau.edu/ltl/circulation/remote-repair.php?barcode=' + barcode;
	myurl += '&locn=' + locationCode;
	myurl += '&command=' + 'REPAIR';
	console.log("repairItem, myurl: " + myurl);

	$.ajax({ url : myurl
		})
		.done(function(data) {
			console.log("data from repairItem(): " + data);

			// Get status first, then data
			var returnArr = data.split(',');
			console.log("returnArr[0]: " + returnArr[0]);
			console.log("returnArr[1]: " + returnArr[1]);
			console.log("returnArr[2]: " + returnArr[2]);

			// Set up text for modal before displaying the modal. 
			// Text will depend on whether we had any errors or not.
			if(returnArr[0] == "FAIL") {
				$('#repairModalHeader').text('Unable to Repair Item!');
				$("#repairModal1").text(returnArr[1]);
				$("#repairModal2").text("");	// Make sure this field is cleared
			} else {
				$('#repairModalHeader').text(returnArr[1]);
				$("#repairModal1").text(returnArr[2]);	
				// PHP file is returning the value already, so we no longer need this
				$('#repairModal2').text('This item is no longer available for holds or checkouts');
				// $('#repairModal2').text('');

				// Leave message on main screen
				$("#repairInfo").text("Item placed into Equipment Repair status");


				// Make sure it doesn't interfere with other functions
				$('#repairModal').on('hidden.bs.modal', function(e) {
					$('#repairModal1').text('');
					$('#repairModal2').text('');
					$('#repairModal').modal('dispose');		
				});
			}

			// Clear the processing message before we display the modal.
			$('.processingMsg').hide();

			// Display the modal
			$('#repairModal').modal('show');
		})
		.fail(function(jqXHR, textStatus, error) {
			$("#repairModal1").text(`There was an error repairing item: ${textStatus} , ${error}`);
	}); //END AJAX call
	
} // END repairItem

// Use the same PHP file to process both the repair and repair done commands
function repairItemDone(barcode, locationCode) {
	console.log("barcode: " + barcode);
	var myurl = 'https://library.nau.edu/ltl/circulation/remote-repair.php?barcode=' + barcode;
	myurl += '&locn=' + locationCode;
	myurl += '&command=' + 'REPAIR-DONE';
	console.log("repairItemDone, myurl: " + myurl);

	$.ajax({ url : myurl
		})
		.done(function(data) {
			console.log("data from repairItemDone(): " + data);

			// Get status first, then data
			var returnArr = data.split(',');
			console.log("returnArr[0]: " + returnArr[0]);
			console.log("returnArr[1]: " + returnArr[1]);
			console.log("returnArr[2]: " + returnArr[2]);

			// Set up text for modal before displaying the modal. 
			// Text will depend on whether we had any errors or not.
			if(returnArr[0] == "FAIL") {
				$('#repairModalHeader').text('Unable to take item out of Repair status!');
				$("#repairModal1").text(returnArr[1]);
				$("#repairModal2").text("");	// Make sure this field is cleared
			} else {
				$('#repairModalHeader').text(returnArr[1]);
				$("#repairModal1").text(returnArr[2]);	
				$('#repairModal2').text('This item should now be available once again to lend to users');

				// Leave message on main screen
				$("#repairDoneInfo").text("Item taken out of Equipment Repair");


				// Make sure it doesn't interfere with other functions
				$('#repairModal').on('hidden.bs.modal', function(e) {
					$('#repairModal1').text('');
					$('#repairModal2').text('');
					$('#repairModal').modal('dispose');		
				});
			}

			// Clear the processing message before we display the modal.
			$('.processingMsg').hide();

			// Display the modal
			$('#repairModal').modal('show');
		})
		.fail(function(jqXHR, textStatus, error) {
			$("#repairModal1").text(`There was an error repairing item: ${textStatus} , ${error}`);
	}); //END AJAX call

} // END repairItemDone



// Convert ISO date string to a human-readable, printable string
// Lucky us! Ex Libris uses the same ISO format that JavaScript does,
//  e.g., 2019-31-10T06:59:00Z (23:59 on 10/30/2019 at NAU)
// The only problem is that it sometimes comes back with newlines at the end.
// Strip those out, or else Date constructor won't recognize date string.
function convertDateString(dateStr, dateOnly=false) {
	console.log("original dateStr: " + dateStr);
	dateStr = dateStr.replace(/(\r\n|\n|\r)/m, "");
	console.log("dateStr after newlines removed: " + dateStr);
	var d = new Date(dateStr);
	console.log("d: " + d);
	var dateOptions = {weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'};
	var timeOptions = {hour: 'numeric', minute: '2-digit'};
	var newDateStr = d.toLocaleDateString('en-US', dateOptions);
	console.log("newDateStr after toLocaleDateString called: " + newDateStr);

	if(!dateOnly) {
		newDateStr += " at " + d.toLocaleTimeString('en-US', timeOptions);
	}
	console.log("newDateStr: ", newDateStr);
	return newDateStr;
}


// Disable input fields and buttons on the form
function disableForm() {
	$("form input, form button[type=submit]").prop("disabled", true);
	$("#locationSelect").prop('disabled','disabled');
}

// Enable input fields and buttons on the form
function enableForm() {
	// $("form input, form button[type=submit]").prop("disabled", false);
	$("form input, form button").prop("disabled", false);
}

var locationCodes = {
	// Plain text:	Location code in Alma
	"Cline Library":"CLINE",
	"North Valley": "NORTH_VALLEY",
	"Yuma":			"YUMA"
};

$(document).ready(function() {
	var location = "Unknown Location";
	var locationCode = "UNKNOWN";

	// Assume location select is disabled
	$("#locationSelect").prop('disabled','disabled');
	
	// Get user info to know whether they should have access to this program
	$.get("ldap2.php")
		.done(function(data) {
			console.log("data from ldap2.php: " + data);
			data = data.trim();
			var values = data.split(",");
			console.log("values[0]: " + values[0]);
			console.log("values[1]: " + values[1]);
			console.log("values[2]: " + values[2]);
			if(values[0] == "SUCCESS") {
				location = values[1];
				locationCode = locationCodes[location];
				$("#remoteCircForm select").val(locationCode).change(); 
				$("#circLocation").text(location);
				enableForm();

				// Enable location select for superusers
				if(values[2] == "superuser") {
					$("#locationSelect").prop('disabled', false);
				}
			} else {
				var error = 'ERROR: ' + values[1];
				locationCode = "1";
				$("#remoteCircForm select").val(locationCode).change(); 
				$("#circLocation").text(location);
				$("#circLocation").text(error);
				disableForm();
			}
			
			console.log("location: " + location);
			console.log("locationCode: " + locationCode);
		})
		.fail(function() {
			disableForm();
		})
		.always(function() {
			$("#locationSelect").on("change", function() {
				console.log("Location select on change fired");
				// You must use option:selected to get text
				location = $("#remoteCircForm select option:selected").text();
				$("#circLocation").text(location);
				if($("#remoteCircForm select").val() == "1") {
					disableForm();
				} else {
					locationCode = $("#remoteCircForm select").val();
					// $("#locationInfo").addClass("invisible");
					$("#locationInfo").text("Your location changed");
					console.log("locationCode in change function: " + locationCode);
					console.log("location in change function: " + location);
					enableForm();
				}
			});

		});



	// Clear form fields when user presses a "Clear all fields" button
	$("#clearCircForm, #clearBtn2").on("click", function() {
		clearForm(locationCode);
	});

	// Place hold button
	$("#holdBtn").on("click", function(event) {
		$("div#hold .processingMsg").show();
		console.log("Hold button pressed");
		event.preventDefault();
		// Convert userid to lowercase because Alma API expects it that way
		let userid = $("div#hold .inputStudentId").val().toLowerCase();
		let barcode = $("div#hold .inputBarcode").val();
		holdItem(userid, barcode, locationCode);
	});

	// Cancel a hold request
	$("#cancelHoldBtn").on("click", function(event) {
		$("div#cancelHold .processingMsg").show();
		console.log("Cancel hold button pressed");
		event.preventDefault();
		// Convert userid to lowercase because Alma API expects it that way
		let userid = $("div#cancelHold .inputStudentId").val().toLowerCase();
		cancelHold(userid, locationCode);
	});


	// Loan a Laptop
	$("#loanBtn").on("click", function(event) {
		$("div#loan .processingMsg").show();
		console.log("Loan button pressed");
		event.preventDefault();
		// Convert userid to lowercase because Alma API expects it that way
		let userid = $("div#loan .inputStudentId").val().toLowerCase();
		let barcode = $("div#loan .inputBarcode").val();
		loanItem(userid, barcode, locationCode);
	});

	// Loan a Charger & ensure its due date is the end of semester
	$("#loanChargerBtn").on("click", function(event) {
		$("div#loanCharger .processingMsg").show();
		console.log("Loan Charger button pressed");
		event.preventDefault();
		// Convert userid to lowercase because Alma API expects it that way
		let userid = $("div#loanCharger .inputStudentId").val().toLowerCase();
		let barcode = $("div#loanCharger .inputBarcode").val();
		loanCharger(userid, barcode, locationCode);
	});
	
	
	// Process return form submits
	$("#returnBtn").on("click", function(event) {
		$("div#return .processingMsg").show();
		console.log("Return button pressed");
		event.preventDefault();
		let barcode = $("div#return .inputBarcode").val();
		returnItem(barcode, locationCode);
	});

	// Place laptop in equipment repair status
	$("#repairBtn").on("click", function(event) {
		$("div#repair .processingMsg").show();
		console.log("Repair button pressed");
		event.preventDefault();
		let barcode = $("div#repair .inputBarcode").val();
		repairItem(barcode, locationCode);
	});

	// Take laptop out of equipment repair status (mark as Done)
	$("#repairDoneBtn").on("click", function(event) {
		$("div#repairDone .processingMsg").show();
		console.log("Repair Done button pressed");
		event.preventDefault();
		let barcode = $("div#repairDone .inputBarcode").val();
		repairItemDone(barcode, locationCode);
	});

	function clearForm(locationCode) {
		console.log("user pressed button to clear form values");

		// Clear input values
		$("#remoteCircForm")[0].reset();

		// Restore location to value from before the reset:
		$("#remoteCircForm select").val(locationCode).change(); 

		// Clear message info fields
		$("#locationInfo").text("");
		$("#holdInfo").text("");
		$("#cancelInfo").text("");
		$("#loanInfo").text("");
		$("#returnInfo").text("");
		$("#repairInfo").text("");
		$("#repairDoneInfo").text("");
	}
	 
});
