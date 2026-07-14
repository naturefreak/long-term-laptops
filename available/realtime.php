<!DOCTYPE html>
<html lang="en">
<head>
<title>Long-term Laptops Availability @ Cline Library</title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

<!-- Force update by specifying metatags -->
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
<meta http-equiv="Pragma" content="no-cache" />
<meta http-equiv="Expires" content="0" />

<!-- Just say no to google -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"/>
<link rel="stylesheet" href="https://netdna.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.css" />

<link rel="shortcut icon" href="favicon.ico" type="image/x-icon">

<!-- Popper tooltip & popover support, must be loaded before bootstrap -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.9/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.5/css/dataTables.dataTables.css" />
<script src="https://cdn.datatables.net/2.1.5/js/dataTables.js"></script>

<!-- Custom code -->
<!-- <script src="realtime.js"></script> -->

</head>
<style>
.container-fluid {
    background-color: white;
}
.nau-bg {
	background-color: #00274d;
}
.nau-header {
    min-height: 40px;
}
.nau-header p {
    color: white;
    font-family: "acumin-pro", Arial, sans-serif;
}
.laptopData {
	font-weight: 600;
}
#loadingData {
	visibility: hidden;
}
#loadingData img {
	width: 32px;
	height: 32px;
}
.table {
	margin-bottom: .25rem;
}
.table th {
	padding: .25rem;
}
.table t {
	padding: .25rem 2rem;
}
.table-hover tbody tr:hover td {
	background-color: #a5c5f4;
}
.table thead tr {
	background-color: #263c60;
	color: white;
}
body {
	/* Bottom margin helps out with same-page anchors */
	margin-bottom: 5rem;
}
.nav-link:hover {
	/* .text-bg-primary is the blue background in tables = hsl(216, 98, 52) */
	color: hsl(216, 98%, 40%);
	background-color: hsl(216, 98%, 85%);
}
#appnPeriod {
	font-weight: 700;
}
</style>

<body>
	<!-- container-fluid will go to full width of all screens -->
	<div class="container-fluid" id="content">
		<div class="row justify-content-between px-2 pt-3 nau-bg">
			<div class="col nau-header">
				<a href="https://nau.edu/"><img src="naulogo-2715.png" width="320" class="img-fluid"></a>
			</div>
		</div>
		<div class="row nau-bg px-2">
			<div class="col nau-header">
				<a href="https://nau.edu/library"><p>Cline Library</p></a>
			</div>
		</div>
		
		<div class="row px-0 pt-3 justify-content-center">
			<div class="col-md-6 col-sm-8 text-center">
				<h4>Long-term Laptops</h4>
			</div>
		</div>

		<div class="row px-0 justify-content-center">
			<div class="col-md-6 col-sm-8 text-center">
				<!-- Hover on label is allowed and javascript will fill in the text -->
				<h6 id="appnPeriodLabel" data-bs-toggle="tooltip" data-bs-placement="bottom">Application Period: <span id="appnPeriod"></span></h6>
			</div>
		</div>

		<div class="text-center py-1">
			<div id="loadingData">
				Getting laptop data, please wait... <img src="hourglass.gif">
			</div>
		</div>


		<!-- Container for content -->
		<div class="container-fluid">
			<div class="row">

				<!-- Navigation Sidebar -->

				<!-- TODO: Remove background when done debugging -->
				<div class="col-4 bg-light sticky-top">
					<div class="d-flex flex-sm-column flex-row flex-nowrap sticky-top">
						<nav class="nav nav-pills flex-column">
							<a class="nav-link active" aria-current="page" href="#availableAnchor">Available by Campus</a>
							<a class="nav-link" href="#inUseAnchor">In use by Office</a>
							<hr class="my-1">
							<a class="nav-link" href="#unapprovedAnchor">Unapproved Applications</a>
							<a class="nav-link" href="#noHoldAnchor">Approved but not on Hold</a>
							<a class="nav-link" href="#notLoanedAchor">Approved but not Loaned</a>
							<a class="nav-link" href="#deniedAnchor">Denied Applications</a>
							<a class="nav-link" href="#loanedAnchor">Successfully Loaned</a>
						</nav>
					</div>
				</div>
				<!-- End of sticky top navbar -->

				<!-- Tables -->
				<div class="col-8">

					<!-- Start 1st Table -->
						
					<!-- First location starts here -->
					<div> 
						<h5 id="availableAnchor">Flagstaff Mountain Campus</h5>
					</div>
					<table class="table table-bordered">
						<thead>
							<tr>
								<th scope="col">Available</th>
								<th scope="col">Checked Out</th>
								<th scope="col">On Hold</th>
								<th scope="col">In Repair</th>
								<th scope="col">Lost/Billed</th>
							</tr>
						</thead>
						<tbody>
							<tr id="data0" class="laptopData text-bg-primary">
								<td class="available">0</td>
								<td class="checkedOut">0</td>
								<td class="onHold">0</td>
								<td class="inRepair">0</td>
								<td class="lostMissing">0</td>
							</tr>
						</tbody>
					</table>
					<!-- First location ends here  -->

					<!-- Next location starts here: -->
					<div>
						<h5 class="pt-2">Phoenix North Valley</h5>
					</div>
					<table class="table table-bordered">
						<thead>
							<tr>
								<th scope="col">Available</th>
								<th scope="col">Checked Out</th>
								<th scope="col">On Hold</th>
								<th scope="col">In Repair</th>
								<th scope="col">Lost/Billed</th>
							</tr>
						</thead>
						<tbody>
							<tr id="data1" class="laptopData text-bg-primary">
								<td class="available">0</td>
								<td class="checkedOut">0</td>
								<td class="onHold">0</td>
								<td class="inRepair">0</td>
								<td class="lostMissing">0</td>
							</tr>
						</tbody>
					</table>
					<!-- Next Location ends here  -->

					<!-- Next location starts here: -->
					<div>
						<h5 class="pt-2">Yuma</h5>
					</div>
					<table class="table table-bordered">
						<thead>
							<tr>
								<th scope="col">Available</th>
								<th scope="col">Checked Out</th>
								<th scope="col">On Hold</th>
								<th scope="col">In Repair</th>
								<th scope="col">Lost/Billed</th>
							</tr>
						</thead>
						<tbody>
							<tr id="data2" class="laptopData text-bg-primary">
								<td class="available">0</td>
								<td class="checkedOut">0</td>
								<td class="onHold">0</td>
								<td class="inRepair">0</td>
								<td class="lostMissing">0</td>
							</tr>
						</tbody>
					</table>
					<!-- Next Location ends here  -->

					<!-- End of 1st Table -->



					<!-- Header for Laptops in Use by Office Table -->
					<div class="row px-0 pt-5 justify-content-center">
						<h4 id="inUseAnchor">Laptops on hold or in use by students -- by Office</h4>
					</div>

					<!-- Start of 2nd Table -->
					<!-- First location starts here -->
					<div>
						<h5>Flagstaff Mountain Campus</h5>
					</div>
					<table class="table table-bordered">
						<thead>
							<tr>
								<th scope="col">OISS</th>
								<th scope="col">IMQ</th>
								<th scope="col">FGEN</th>
								<th scope="col">CIE</th>
								<th scope="col">DOS</th>
							</tr>
						</thead>
						<tbody>
							<tr id="officeData0" class="laptopOffices text-bg-primary">
								<td class="oiss">0</td>
								<td class="imq">0</td>
								<td class="fgen">0</td>
								<td class="cie">0</td>
								<td class="dos">0</td>
							</tr>
						</tbody>
					</table>
					<!-- First location ends here  -->

					<!-- Next location starts here: -->
					<div>
						<h5 class="pt-2">Phoenix North Valley</h5>
					</div>
					<table class="table table-bordered">
						<thead>
							<tr>
								<th scope="col">OISS</th>
								<th scope="col">IMQ</th>
								<th scope="col">FGEN</th>
								<th scope="col">CIE</th>
								<th scope="col">DOS</th>
							</tr>
						</thead>
						<tbody>
							<tr id="officeData1" class="laptopOffices text-bg-primary">
								<td class="oiss">0</td>
								<td class="imq">0</td>
								<td class="fgen">0</td>
								<td class="cie">0</td>
								<td class="dos">0</td>
							</tr>
						</tbody>
					</table>
					<!-- Next Location ends here  -->

					<!-- Next location starts here: -->
					<div>
						<h5 class="pt-2">Yuma</h5>
					</div>
					<table class="table table-bordered">
						<thead>
							<tr>
								<th scope="col">OISS</th>
								<th scope="col">IMQ</th>
								<th scope="col">FGEN</th>
								<th scope="col">CIE</th>
								<th scope="col">DOS</th>
							</tr>
						</thead>
						<tbody>
							<tr id="officeData2" class="laptopOffices text-bg-primary">
								<td class="oiss">0</td>
								<td class="imq">0</td>
								<td class="fgen">0</td>
								<td class="cie">0</td>
								<td class="dos">0</td>
							</tr>
						</tbody>
					</table>
					<!-- Next Location ends here  -->

					<!-- End of Laptops in Use by Office Table -->





					<!-- Start of Unapproved Table -->
					<div class="row px-0 pt-5 justify-content-center">
						<h4 id="unapprovedAnchor">Applications that have NOT been approved</h4>
					</div>
					<table id="unapprovedTable" class="table table-hover table-bordered">
						<thead>
							<tr>
								<!-- classes must be same in head as in body of table -->
								<th class="id" scope="col">User ID</th>
								<th class="name" scope="col">User Name</th>
								<th class="office" scope="col">Office</th>
								<th class="campus" scope="col">Campus</th>
								<th class="applied" scope="col">Application Date</th>
							</tr>
						</thead>
						<tbody class="text-bg-primary">
							<!-- Data goes here -->
						</tbody>
					</table>
					<!-- End of Unapproved Table -->




					<!-- Start of Approved but not on Hold Table -->
					<div class="row px-0 pt-5 justify-content-center">
						<h4 id="noHoldAnchor">Laptops Approved but NOT on Hold</h4>
						<h5>Use <a href='https://library.nau.edu/ltl/circulation/remote.html'>Remote Circ Utility</a> to place on Hold. If not, item record will need Chronology J field (oiss,cie,fgen,dos,imq)</h5>
					</div>

					<!-- <table id="missingChronJTable" class="table table-hover table-bordered table-dark"> -->
					<table id="noHoldTable" class="table table-hover table-bordered">
						<thead>
							<tr>
								<th class="id" scope="col">User ID</th>
								<th class="name" scope="col">User Name</th>
								<th class="office" scope="col">Office</th>
								<th class="campus" scope="col">Campus</th>
								<th class="approved" scope="col">Approval Date</th>
							</tr>
						</thead>
						<tbody class="text-bg-primary">
							<!-- Data goes here -->
						</tbody>
					</table>
					<!-- End of Approved but not on Hold table -->





					<!-- Start of Laptops Approved but not on Loan Table -->
					<div class="row px-0 pt-1 justify-content-center">
						<h4 id="notLoanedAchor">Users that have been APPROVED but have NOT received their laptops</h4>
					</div>
					<table id="notLoanedTable" class="table table-hover table-bordered">
						<thead>
							<tr>
								<!-- <th class="number" scope="col">Number</th> -->
								<th class="id" scope="col">User ID</th>
								<th class="name" scope="col">User Name</th>
								<th class="office" scope="col">Office</th>
								<th class="campus" scope="col">Campus</th>
								<th class="applied" scope="col">Application Date</th>
								<th class="approved" scope="col">Approved Date</th>
								<th class="onhold" scope="col">On Hold Date</th>
							</tr>
						</thead>
						<tbody class="text-bg-primary">
							<!-- Data goes here -->
						</tbody>
					</table>
					<!-- End of Laptops Approved but not on Loan table -->




					<!-- Start of Denied Table -->
					<div class="row px-0 pt-1 justify-content-center">
						<h4 id="deniedAnchor">Applications that have been DENIED</h4>
					</div>
					<table id="deniedTable" class="table table-hover table-bordered">
						<thead>
							<tr>
								<!-- <th class="number" scope="col">Number</th> -->
								<th class="id" scope="col">User ID</th>
								<th class="name" scope="col">User Name</th>
								<th class="office" scope="col">Office</th>
								<th class="campus" scope="col">Campus</th>
								<th class="applied" scope="col">Application Date</th>
								<th class="denied" scope="col">Denial Date</th>
								<th class="denyreason" scope="col">Denial Reason</th>
							</tr>
						</thead>
						<tbody class="text-bg-primary">
							<!-- Data goes here -->
						</tbody>
					</table>
					<!-- End of Denied table -->






					<!-- Start of Laptops on Loan Table -->
					<div class="row px-0 pt-1 justify-content-center">
						<h4 id="loanedAnchor">Users that have received their laptops</h4>
					</div>
					<table id="loanedTable" class="table table-hover table-bordered">
						<thead>
							<tr>
								<!-- <th class="number" scope="col">Number</th> -->
								<th class="id" scope="col">User ID</th>
								<th class="name" scope="col">User Name</th>
								<th class="office" scope="col">Office</th>
								<th class="campus" scope="col">Campus</th>
								<th class="applied" scope="col">Application Date</th>
								<th class="approved" scope="col">Approved Date</th>
								<th class="onhold" scope="col">On Hold Date</th>
								<th class="loaned" scope="col">Loaned Date</th>
							</tr>
						</thead>
						<tbody class="text-bg-primary">
							<!-- Data goes here -->
						</tbody>
					</table>
					<!-- End of Laptops on Loan table -->


				</div>
				<!-- End of Tables column -->

			</div>
		</div>
		<!-- End of container for content -->



   	</div>
	<!-- End of container for page (required?) -->

<!-- module is required to allow JS to import other JS files -->
<script type="module" src="realtime.js"></script>

</body>
</html>
