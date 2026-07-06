<?php

require 'includes/auth.php';
require 'config/db.php';

mysqli_set_charset($conn,'utf8mb4');

$id=(int)($_GET['id'] ?? 0);

if($id<=0)
{
    die("Invalid Certificate ID");
}

$stmt=$conn->prepare("
SELECT *
FROM certificates
WHERE certificate_id=?
");

$stmt->bind_param(
"i",
$id
);

$stmt->execute();

$result=$stmt->get_result();

if($result->num_rows==0)
{
    die("Certificate Not Found");
}

$row=$result->fetch_assoc();

?>

<!DOCTYPE html>
<html>

<head>

<title>Edit Certificate</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

</head>

<body>

<nav class="navbar navbar-dark bg-primary">

<div class="container-fluid">

<span class="navbar-brand">

GBDA Certificate System

</span>

<div class="text-white">

<?= $_SESSION['full_name'] ?>

<a
href="search_certificates.php"
class="btn btn-warning btn-sm ms-2">

Back

</a>

<a
href="logout.php"
class="btn btn-danger btn-sm">

Logout

</a>

</div>

</div>

</nav>

<div class="container mt-4">

<div class="card">

<div class="card-header bg-primary text-white">

Edit Certificate

</div>

<div class="card-body">

<form
method="post"
action="update_certificate.php">

<input
type="hidden"
name="certificate_id"
value="<?= $row['certificate_id'] ?>">

<div class="row">

<div class="col-md-4">
<label class="form-label">Certificate No</label>
<input
type="text"
class="form-control"
value="<?= htmlspecialchars($row['certificate_no']) ?>"
readonly>
</div>

<div class="col-md-4">
<label class="form-label">Version</label>
<input
type="text"
class="form-control"
value="<?= $row['version_no'] ?>"
readonly>
</div>

<div class="col-md-4">
<label class="form-label">Generated Date</label>
<input
type="text"
class="form-control"
value="<?= $row['generated_on'] ?>"
readonly>
</div>

</div>

<hr>

<div class="row">

<div class="col-md-6">
<label class="form-label">Owner Name</label>
<input
type="text"
name="owner_name"
class="form-control"
value="<?= htmlspecialchars($row['owner_name']) ?>"
required>
</div>

<div class="col-md-3">
<label class="form-label">Survey No</label>
<input
type="text"
name="survey_no"
class="form-control"
value="<?= htmlspecialchars($row['survey_no']) ?>"
required>
</div>

<div class="col-md-3">
<label class="form-label">Extent</label>
<input
type="text"
name="extent"
class="form-control"
value="<?= htmlspecialchars($row['extent']) ?>"
required>
</div>

</div>

<br>

<div class="row">

<div class="col-md-4">
<label class="form-label">Village Name</label>
<input
type="text"
name="village_name"
class="form-control"
value="<?= htmlspecialchars($row['village_name']) ?>"
required>
</div>

<div class="col-md-4">
<label class="form-label">Hobli</label>
<input
type="text"
name="hobli"
class="form-control"
value="<?= htmlspecialchars($row['hobli']) ?>">
</div>

<div class="col-md-4">
<label class="form-label">Taluk</label>
<input
type="text"
name="taluk"
class="form-control"
value="<?= htmlspecialchars($row['taluk']) ?>">
</div>

</div>

<br>

<div class="row">

<div class="col-md-4">
<label class="form-label">District</label>
<input
type="text"
name="district"
class="form-control"
value="<?= htmlspecialchars($row['district']) ?>">
</div>

<div class="col-md-4">
<label class="form-label">Certificate Ref No</label>
<input
type="text"
name="certificate_ref_no"
class="form-control"
value="<?= htmlspecialchars($row['certificate_ref_no']) ?>">
</div>

<div class="col-md-4">
<label class="form-label">Proceeding Date</label>
<input
type="text"
name="proceeding_date"
class="form-control"
value="<?= !empty($row['proceeding_date']) ? date('d-m-Y',strtotime($row['proceeding_date'])) : '' ?>"
placeholder="dd-mm-yyyy">
</div>

</div>

<br>
<div class="row">

<div class="col-md-6">

<label class="form-label">
Award File No
</label>

<input
type="text"
name="award_file_no"
class="form-control"
value="<?= htmlspecialchars($row['award_file_no']) ?>">

</div>

<div class="col-md-6">

<label class="form-label">
Award Date
</label>

<input
type="text"
name="award_date"
class="form-control"
value="<?= !empty($row['award_date']) ? date('d-m-Y',strtotime($row['award_date'])) : '' ?>"
placeholder="dd-mm-yyyy">

</div>

</div>

<br>

<div class="row">

<div class="col-md-4">

<label class="form-label">
Area (Sq Ft)
</label>

<input
type="number"
step="0.01"
name="area_sqft"
class="form-control"
value="<?= htmlspecialchars($row['area_sqft']) ?>">

</div>

<div class="col-md-4">

<label class="form-label">
Site Type
</label>

<select
name="site_type"
class="form-control">

<option value="">
Select Site Type
</option>

<option
value="Residential"
<?= ($row['site_type']=='Residential') ? 'selected' : '' ?>>
Residential
</option>

<option
value="Commercial"
<?= ($row['site_type']=='Commercial') ? 'selected' : '' ?>>
Commercial
</option>

</select>

</div>

<div class="col-md-4">

<label class="form-label">
Status
</label>

<input
type="text"
class="form-control"
value="<?= htmlspecialchars($row['status']) ?>"
readonly>

</div>

</div>

<br>

<div class="row">

<div class="col-md-12">

<label class="form-label">
Area In Words
</label>

<input
type="text"
name="area_in_words"
class="form-control"
value="<?= htmlspecialchars($row['area_in_words']) ?>">

</div>

</div>

<br>

<div class="row">

<div class="col-md-12">

<label class="form-label">
Owner Address
</label>

<textarea
name="owner_address"
class="form-control"
rows="4"><?= htmlspecialchars($row['owner_address']) ?></textarea>

</div>

</div>

<br>

<div class="row">

<div class="col-md-4">

<label class="form-label">
Created By
</label>

<input
type="text"
class="form-control"
value="<?= $row['created_by'] ?>"
readonly>

</div>

<div class="col-md-4">

<label class="form-label">
Last Modified By
</label>

<input
type="text"
class="form-control"
value="<?= $row['last_modified_by'] ?>"
readonly>

</div>

<div class="col-md-4">

<label class="form-label">
Current Version
</label>

<input
type="text"
class="form-control"
value="<?= $row['version_no'] ?>"
readonly>

</div>

</div>

<br>

<div class="row">

<div class="col-md-12 text-center">

<button
type="submit"
class="btn btn-success btn-lg">

Update Certificate

</button>

<a
href="search_certificates.php"
class="btn btn-secondary btn-lg">

Cancel

</a>

</div>

</div>


    
    
    
    
    
    
    


</div>

</div>

</form>

</div>

</div>

<div class="card mt-4">

<div class="card-header bg-info text-white">

Certificate Information

</div>

<div class="card-body">

<div class="row">

<div class="col-md-3">

<b>Certificate No</b>
<br>

<?= htmlspecialchars($row['certificate_no']) ?>

</div>

<div class="col-md-3">

<b>Current Version</b>
<br>

<?= $row['version_no'] ?>

</div>

<div class="col-md-3">

<b>Owner Name</b>
<br>

<?= htmlspecialchars($row['owner_name']) ?>

</div>

<div class="col-md-3">

<b>Survey No</b>
<br>

<?= htmlspecialchars($row['survey_no']) ?>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-3">

<b>Village</b>
<br>

<?= htmlspecialchars($row['village_name']) ?>

</div>

<div class="col-md-3">

<b>Hobli</b>
<br>

<?= htmlspecialchars($row['hobli']) ?>

</div>

<div class="col-md-3">

<b>Taluk</b>
<br>

<?= htmlspecialchars($row['taluk']) ?>

</div>

<div class="col-md-3">

<b>District</b>
<br>

<?= htmlspecialchars($row['district']) ?>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-3">

<b>Award File No</b>
<br>

<?= htmlspecialchars($row['award_file_no']) ?>

</div>

<div class="col-md-3">

<b>Award Date</b>
<br>

<?= !empty($row['award_date']) ? date('d-m-Y',strtotime($row['award_date'])) : '' ?>

</div>

<div class="col-md-3">

<b>Proceeding Date</b>
<br>

<?= !empty($row['proceeding_date']) ? date('d-m-Y',strtotime($row['proceeding_date'])) : '' ?>

</div>

<div class="col-md-3">

<b>Area Sq Ft</b>
<br>

<?= htmlspecialchars($row['area_sqft']) ?>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-4">

<b>Site Type</b>
<br>

<?= htmlspecialchars($row['site_type']) ?>

</div>

<div class="col-md-4">

<b>Reprint Count</b>
<br>

<?= (int)$row['reprint_count'] ?>

</div>

<div class="col-md-4">

<b>Status</b>
<br>

<?= htmlspecialchars($row['status']) ?>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-6">

<b>PDF File</b>
<br><br>

<?php if(!empty($row['pdf_file'])){ ?>

<a
href="<?= htmlspecialchars($row['pdf_file']) ?>"
target="_blank"
class="btn btn-success btn-sm">

View PDF

</a>

<?php } ?>

</div>

<div class="col-md-6">

<b>QR Code</b>
<br><br>

<?php if(!empty($row['qr_code'])){ ?>

<img
src="<?= htmlspecialchars($row['qr_code']) ?>"
width="100">

<?php } ?>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-6">

<b>Owner Address</b>

<div class="border p-2 mt-2">

<?= nl2br(htmlspecialchars($row['owner_address'])) ?>

</div>

</div>

<div class="col-md-6">

<b>Area In Words</b>

<div class="border p-2 mt-2">

<?= htmlspecialchars($row['area_in_words']) ?>

</div>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-3">

<b>Created By</b>
<br>

<?= $row['created_by'] ?>

</div>

<div class="col-md-3">

<b>Last Modified By</b>
<br>

<?= $row['last_modified_by'] ?>

</div>

<div class="col-md-3">

<b>Generated On</b>
<br>

<?= $row['generated_on'] ?>

</div>

<div class="col-md-3">

<b>Updated On</b>
<br>

<?= $row['updated_at'] ?>

</div>

</div>

<hr>

<div class="text-center">

<a
href="reprint_certificate.php?id=<?= $row['certificate_id'] ?>"
class="btn btn-primary">

Reprint Certificate

</a>

<a
href="history.php?id=<?= $row['certificate_id'] ?>"
class="btn btn-dark">

View History

</a>

</div>

</div>

</div>



</div>

</body>

</html>