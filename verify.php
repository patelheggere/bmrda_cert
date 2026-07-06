<?php

require 'config/db.php';

mysqli_set_charset($conn,'utf8mb4');

$certificateNo =
trim($_GET['cert'] ?? '');

if($certificateNo=='')
{
    die("Certificate Number Missing");
}

$stmt=$conn->prepare("
SELECT
c.*,
u.full_name created_by_name
FROM certificates c
LEFT JOIN users u
ON c.created_by=u.user_id
WHERE c.certificate_no=?
");

$stmt->bind_param(
"s",
$certificateNo
);

$stmt->execute();

$result =
$stmt->get_result();

$certificate =
$result->fetch_assoc();


$surveyStmt=$conn->prepare("

SELECT

survey_no,

extent,

cash_extent,

developed_extent,

compensation_type

FROM certificate_surveys

WHERE certificate_id=?

ORDER BY survey_id

");

$surveyStmt->bind_param(

"i",

$certificate['certificate_id']

);

$surveyStmt->execute();

$surveyRows=$surveyStmt->get_result();

?>

<!DOCTYPE html>

<html>

<head>

<title>Certificate Verification</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>

.valid{
color:green;
font-size:22px;
font-weight:bold;
}

.invalid{
color:red;
font-size:22px;
font-weight:bold;
}

.hash-box{
word-break:break-all;
font-size:12px;
background:#f8f9fa;
padding:8px;
border-radius:5px;
}

</style>

</head>

<body>

<div class="container mt-5">

<div class="card shadow">

<div class="card-header bg-primary text-white">

<h4 class="mb-0">
Certificate Verification Portal
</h4>

</div>

<div class="card-body">

<?php if($certificate){ ?>

<?php
$maskedAadhaar='';
$siteType = $certificate['site_type'];
if(!empty($certificate['aadhar']))
{

    $aadhaar=preg_replace('/\D/','',$certificate['aadhar']);

    if(strlen($aadhaar)==12)
    {

        $maskedAadhaar='XXXXXXXX'.substr($aadhaar,-4);

    }

} 
$isBlockchainVerified =
(
!empty($certificate['blockchain_status']) &&
$certificate['blockchain_status']=='REGISTERED'
);

?>

<div class="alert <?= $isBlockchainVerified ? 'alert-success' : 'alert-warning' ?>">

<span class="<?= $isBlockchainVerified ? 'valid' : 'invalid' ?>">

<?= $isBlockchainVerified
? '✓ BLOCKCHAIN VERIFIED CERTIFICATE'
: '⚠ CERTIFICATE FOUND BUT NOT BLOCKCHAIN VERIFIED'
?>

</span>

</div>

<div class="row">

<div class="col-md-4">

<b>Certificate Number</b>

<br>

<?= htmlspecialchars(
$certificate['certificate_no']
) ?>

</div>

<div class="col-md-4">

<b>Status</b>

<br>

<?= htmlspecialchars(
$certificate['status']
) ?>

</div>

<div class="col-md-4">

<b>Version</b>

<br>

<?= htmlspecialchars(
$certificate['version_no']
) ?>

</div>

</div>

<hr>
<div class="row">

<div class="col-md-3 text-center">

<?php

if(!empty($certificate['owner_photo']))
{

?>

<img

src="<?= htmlspecialchars($certificate['owner_photo']) ?>"

class="img-thumbnail"

style="width:170px;height:200px;object-fit:cover;">

<?php

}

?>

</div>

<div class="col-md-9">

<div class="row">

<div class="col-md-6">

<b>Owner Name</b>

<br>

<?= htmlspecialchars($certificate['owner_name']) ?>

</div>

<div class="col-md-6">

<b>Aadhaar Number</b>

<br>

<?= htmlspecialchars($maskedAadhaar) ?>

</div>

</div>

<br>

<div class="row">

<div class="col-md-6">

<b>Certificate Number</b>

<br>

<?= htmlspecialchars($certificate['certificate_no']) ?>

</div>

<div class="col-md-6">

<b>Status</b>

<br>

<?= htmlspecialchars($certificate['status']) ?>

</div>

</div>

</div>

</div>


<hr>

<div class="row">

<div class="col-md-3">

<b>Village</b>

<br>

<?= htmlspecialchars(
$certificate['village_name']
) ?>

</div>

<div class="col-md-3">

<b>Hobli</b>

<br>

<?= htmlspecialchars(
$certificate['hobli'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>Taluk</b>

<br>

<?= htmlspecialchars(
$certificate['taluk'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>District</b>

<br>

<?= htmlspecialchars(
$certificate['district'] ?? ''
) ?>

</div>

</div>

<hr>
<h5 class="text-primary">

Land Details

</h5>

<table class="table table-bordered table-striped">

<thead>

<tr>

<th>Sl</th>

<th>Survey No</th>

<th>Total Extent(A:G:A)</th>

<th>Area for Cash Compensation(A:G:A)</th>

<th>Area for Developed site(A:G:A)</th>

<th>Compensation Type</th>

</tr>

</thead>

<tbody>

<?php

$sl=1;

while($row=$surveyRows->fetch_assoc())
{

?>

<tr>

<td><?= $sl++ ?></td>

<td><?= htmlspecialchars($row['survey_no']) ?></td>

<td><?= htmlspecialchars($row['extent']) ?></td>

<td><?= htmlspecialchars($row['cash_extent']) ?></td>

<td><?= htmlspecialchars($row['developed_extent']) ?></td>

<td><?= htmlspecialchars($siteType) ?></td>

</tr>

<?php

}

?>

</tbody>

</table>

<hr>

<div class="row">

<div class="col-md-3">

<b>Eligible site area (Sq Ft)</b>

<br>

<?= htmlspecialchars(
$certificate['area_sqft'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>Proceeding Date</b>

<br>

<?= htmlspecialchars(
$certificate['proceeding_date'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>Award File No</b>

<br>

<?= htmlspecialchars(
$certificate['award_file_no'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>Award Date</b>

<br>

<?= htmlspecialchars(
$certificate['award_date'] ?? ''
) ?>

</div>

</div>

<hr>

<h5 class="text-primary">
Blockchain Information
</h5>

<div class="row">

<div class="col-md-3">

<b>Blockchain Status</b>

<br>

<?= htmlspecialchars(
$certificate['blockchain_status'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>Transaction ID</b>

<br>

<?= htmlspecialchars(
$certificate['blockchain_txn_id'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>Block Number</b>

<br>

<?= htmlspecialchars(
$certificate['blockchain_block_no'] ?? ''
) ?>

</div>

<div class="col-md-3">

<b>Generated On</b>

<br>

<?= htmlspecialchars(
$certificate['generated_on']
) ?>

</div>

</div>

<br>

<div class="row">

<div class="col-md-12">

<b>PDF SHA256 Hash</b>

<div class="hash-box">

<?= htmlspecialchars(
$certificate['pdf_hash'] ?? ''
) ?>

</div>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-6">

<b>Created By</b>

<br>

<?= htmlspecialchars(
$certificate['created_by_name'] ?? ''
) ?>

</div>

<div class="col-md-6">

<b>Reprint Count</b>

<br>

<?= htmlspecialchars(
$certificate['reprint_count'] ?? '0'
) ?>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-12">

<?php if(!empty($certificate['pdf_file'])){ ?>

<a
href="<?= htmlspecialchars($certificate['pdf_file']) ?>"
target="_blank"
class="btn btn-success">

View Certificate PDF

</a>

<?php } ?>

</div>

</div>

<?php } else { ?>

<div class="alert alert-danger">

<span class="invalid">

✗ INVALID CERTIFICATE

</span>

<br><br>

Certificate Number:

<b>

<?= htmlspecialchars($certificateNo) ?>

</b>

was not found in the system.

</div>

<?php } ?>

</div>

</div>

</div>

</body>

</html>
