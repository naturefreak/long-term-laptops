import { APPN_START_DATE, APPN_END_DATE, OPEN_START_DATE } from '../defines.js'

// Pad single digit months and days with leading zeros if necessary
function padZeros(num) {
	let str = "0" + num;
	return str.slice(-2);
}

// Convert date to a US-style date.
// Add leading zero to single digit numbers, so that column sorting works properly with DataTables
function convertDate(str) {
	let result = str;
	if(str != null) {
		// If you don't specify a time, it creates a date based on 00:00 midnight UTC time, which is the previous day in Arizona,
		// so set the UTC time to 8pm, which allows for plenty of timezone difference to keep the same date
		const dtTmStr = str + "T20:00:00Z";
		const d = new Date(dtTmStr);
		result = padZeros(d.getMonth()+1) + "/" + padZeros(d.getDate()) + "/" + d.getFullYear(); 
	}
	return result;
}

// Helper function to build DataTable for each table
function buildDT(tableId, dataTbl, columns) {
	const arr = [];
	// Built-in date rendering doesn't work, so do it myself, converting ISO to US format for appropriate columns
	for(const column of columns) {
		arr.push({data: column, render: function(data) {
				if(['applied','approved','denied','onhold','loaned'].includes(column)) {
					let convertedDate = convertDate(data);
					return convertedDate;
				} else {
					return data;
				}
			}
		});
	}

	// This would display in default ISO format:
	// for(const column of columns) {
	// 	arr.push({data: column});
	// }

	$(tableId).DataTable( {
		data: dataTbl,
		columns: arr,
	});

	// Remove the blank option for column ordering, as it confuses users
	DataTable.defaults.column.orderSequence = ['asc', 'desc'];

}

$(document).ready(function() {
	console.log("document.ready fired");

	// Display loading icons while we wait for AJAX calls to complete
	$("#loadingData").css("visibility", "visible");

	// Get all data at once and save it in a variable, then display the data where it belongs
	var numLaptops;

	$.get("get-num-laptops.php")
		.done(function(data) {
			numLaptops = data;
			console.log("num laptops: " + numLaptops);

			// Get database info for long-term laptops. This gets an array of objects. Each array entry represents one user.
			// Get all the rows from DB, then decide here what info to put in what table.
			$.get("get-db-this-year.php")
			// Dates will be returned in a user-friendly format, not the Oracle default format
				.done(function(data) {
					const users = JSON.parse(data);
					console.log("users.length: " + users.length);

					//TODO: Can I remove these declarations, since I"m filling them up later???
					var dataUnapproved = [];
					var dataNoHold = [];
					var dataNotLoaned = [];
					var dataDenied = [];
					var dataLoaned = [];

					// Filter is used to include only those objects in the array that meet the conditions provided
					// This includes all columns returned by the php function. 
					// DataTables allows us to specify which columns we want to display, so we can remove irrelevant columns at that time
					dataUnapproved = users.filter((obj) => (obj.approved === null && obj.denied === null));
					dataNoHold = users.filter((obj) => (obj.approved !== null && obj.onhold === null && obj.loaned === null && obj.denied === null));
					dataNotLoaned = users.filter((obj) => (obj.approved !== null && obj.loaned === null && obj.denied === null));
					dataDenied = users.filter((obj) => (obj.denied !== null));
					dataLoaned = users.filter((obj) => (obj.approved !== null && obj.loaned !== null && obj.denied === null));

					// Initialize tables using DataTable library 
					buildDT('#unapprovedTable', dataUnapproved, ['id', 'name', 'office', 'campus', 'applied']);
					buildDT('#noHoldTable', dataNoHold, ['id', 'name', 'office', 'campus', 'approved']);

					// Determine how to add row numbers if I decide to do that for these potentially longer tables
					buildDT('#notLoanedTable', dataNotLoaned, ['id', 'name', 'office', 'campus', 'applied', 'approved', 'onhold']);
					buildDT('#deniedTable', dataDenied, ['id', 'name', 'office', 'campus', 'applied', 'denied', 'denyreason']);
					buildDT('#loanedTable', dataLoaned, ['id', 'name', 'office', 'campus', 'applied', 'approved', 'onhold', 'loaned']);

				});
				//TODO: Add check for errors


			// Determine number of iterations to perform assuming 100 records max to be returned per iteration
			let iterations = Math.ceil(numLaptops/100);

			// Set up arrays to hold function calls and return values
			var myArr = [];
			var resultArr = [];

			// Base string for each function call
			var str = "get100.php?i=";

			// Append iteration and set up array of function calls
			// This allows us to get all item records, 100 at a time, which is max API supports
			for(let i = 0; i < iterations; i++) {
				myArr.push($.get(str + i));
			}

			// Use spread operator to have a variable number of calls, depending on number of longterm laptops
			$.when(...myArr).done(function(...resultArr) {
				// console.log(...resultArr);

				for (let result of resultArr) {
					var jData;
					jData = JSON.parse(result[0]);
					console.log(jData);

					// Keep a running tab of values for each location and status, using HTML elements
					jData.forEach(function(value, i) {

						// Is there a way to do this in one operation instead of 2?
						let currentVal = parseInt( $(`#data${i} td.available`).text() );
						$(`#data${i} td.available`).text( currentVal + value.available);

						currentVal = parseInt( $(`#data${i} td.checkedOut`).text() );
						$(`#data${i} td.checkedOut`).text( currentVal + value.loans);

						currentVal = parseInt( $(`#data${i} td.onHold`).text() );
						$(`#data${i} td.onHold`).text( currentVal + value.holds);

						currentVal = parseInt( $(`#data${i} td.inRepair`).text() );
						$(`#data${i} td.inRepair`).text(currentVal + value.repairs);

						currentVal = parseInt( $(`#data${i} td.lostMissing`).text() );
						$(`#data${i} td.lostMissing`).text(currentVal + value.lost);


						// Now do offices
						currentVal = parseInt( $(`#officeData${i} td.oiss`).text() );
						$(`#officeData${i} td.oiss`).text( currentVal + value.chronology_j.oiss);
						currentVal = parseInt( $(`#officeData${i} td.imq`).text() );
						$(`#officeData${i} td.imq`).text( currentVal + value.chronology_j.imq);
						currentVal = parseInt( $(`#officeData${i} td.fgen`).text() );
						$(`#officeData${i} td.fgen`).text( currentVal + value.chronology_j.fgen);
						currentVal = parseInt( $(`#officeData${i} td.cie`).text() );
						$(`#officeData${i} td.cie`).text( currentVal + value.chronology_j.cie);
						currentVal = parseInt( $(`#officeData${i} td.dos`).text() );
						$(`#officeData${i} td.dos`).text( currentVal + value.chronology_j.dos);
					});

				}

				// Hide loading message, since we're done with the calls
				// This still occupies space:
				$("#loadingData").css("visibility", "hidden");
				// This does not occupy space:
				// $("#loadingData").hide();

			});
	});

	// Set status of Application Period (open or closed based on defines, APPN_START_DATE and APPN_END_DATE
	// Get today's date and compare to application start and end dates
	var today = new Date();
	var appnStart = new Date(APPN_START_DATE + '/' + today.getFullYear() + ' 07:00:00');
	var appnEnd = new Date(APPN_END_DATE + '/' + today.getFullYear() + ' 23:00:00');
	console.log("today: " + today);
	console.log("appn start: " + appnStart);
	console.log("appn end: " + appnEnd);

	if(today < appnStart || today > appnEnd) {
		console.log("Outside application window");
		$("#appnPeriod").text("Closed").addClass("text-danger");
	} else {
		$("#appnPeriod").text("Open").addClass("text-success");
	}

	// Enable tooltip for application period
	var exampleEl = document.getElementById('appnPeriodLabel');
	var tooltip = new bootstrap.Tooltip(exampleEl, {
		title: setTitle
	});

	// Set up navigation, including highlighting the active nav choice
	$(".nav-link").on("click", function() {
		$(".nav-link.active").removeClass("active");
		$(this).addClass("active");
	});

});

// Set title dynamically for tooltip using constants
function setTitle(node) {
	return `Application required only between ${APPN_START_DATE} and ${APPN_END_DATE}`
}

