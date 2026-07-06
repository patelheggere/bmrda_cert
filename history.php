<?php

require 'includes/auth.php';
require 'config/db.php';

mysqli_set_charset($conn,'utf8mb4');

$certificateId=(int)($_GET['id'] ?? 0);

if($certificateId<=0)
{
    die("Invalid Certificate ID");
}

/*
|--------------------------------------------------------------------------
| Certificate Details
|--------------------------------------------------------------------------
*/

$stmt=$conn->prepare("
SELECT *
FROM certificates
WHERE certificate_id=?
");

$stmt->bind_param(
"i",
$certificateId
);

$stmt->execute();

$certificate=
$stmt->get_result()->fetch_assoc();

if(!$certificate)
{
    die("Certificate Not Found");
}

/*
|--------------------------------------------------------------------------
| History Records
|--------------------------------------------------------------------------
*/

$stmt=$conn->prepare("
SELECT
h.*,
u.full_name
FROM certificate_history h
LEFT JOIN users u
ON h.changed_by=u.user_id
WHERE h.certificate_id=?
ORDER BY h.changed_on DESC
");

$stmt->bind_param(
"i",
$certificateId
);

$stmt->execute();

$historyResult=
$stmt->get_result();

/*
|--------------------------------------------------------------------------
| Reprint Records
|--------------------------------------------------------------------------
*/

$stmt=$conn->prepare("
SELECT
r.*,
u.full_name
FROM certificate_reprint_log r
LEFT JOIN users u
ON r.reprinted_by=u.user_id
WHERE r.certificate_id=?
ORDER BY r.reprint_date DESC
");

$stmt->bind_param(
"i",
$certificateId
);

$stmt->execute();

$reprintResult=
$stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

<title>Certificate History</title>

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

<div>

<a
href="search_certificates.php"
class="btn btn-warning btn-sm">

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

<!-- Certificate Info -->

<div class="card">

<div class="card-header bg-success text-white">

Certificate Information

</div>

<div class="card-body">

<div class="row">

<div class="col-md-3">

<b>Certificate No</b><br>

<?= htmlspecialchars($certificate['certificate_no']) ?>

</div>

<div class="col-md-3">

<b>Owner Name</b><br>

<?= htmlspecialchars($certificate['owner_name']) ?>

</div>

<div class="col-md-2">

<b>Survey No</b><br>

<?= htmlspecialchars($certificate['survey_no']) ?>

</div>

<div class="col-md-2">

<b>Version</b><br>

<?= $certificate['version_no'] ?>

</div>

<div class="col-md-2">

<b>Status</b><br>

<?= htmlspecialchars($certificate['status']) ?>

</div>

</div>

</div>

</div>

<br>

<!-- Edit History -->

<div class="card">

<div class="card-header bg-primary text-white">

Certificate Change History

</div>

<div class="card-body">

<div class="table-responsive">

<table
class="table table-bordered table-striped">

<thead>

<tr>

<th>ID</th>
<th>Action</th>
<th>User</th>
<th>Owner</th>
<th>Survey No</th>
<th>Village</th>
<th>Remarks</th>
<th>Date</th>

</tr>

</thead>

<tbody>

<?php

if($historyResult->num_rows>0)
{
    while($row=$historyResult->fetch_assoc())
    {

?>

<tr>

<td>

<?= $row['history_id'] ?>

</td>

<td>

<?php

if($row['action_type']=='CREATE')
{
    echo
    '<span class="badge bg-success">
    CREATE
    </span>';
}
elseif($row['action_type']=='UPDATE')
{
    echo
    '<span class="badge bg-warning">
    UPDATE
    </span>';
}
else
{
    echo
    '<span class="badge bg-info">
    '.$row['action_type'].'
    </span>';
}

?>

</td>

<td>

<?= htmlspecialchars($row['full_name']) ?>

</td>

<td>

<?= htmlspecialchars($row['owner_name']) ?>

</td>

<td>

<?= htmlspecialchars($row['survey_no']) ?>

</td>

<td>

<?= htmlspecialchars($row['village_name']) ?>

</td>

<td>

<?= htmlspecialchars($row['remarks']) ?>

</td>

<td>

<?= $row['changed_on'] ?>

</td>

</tr>

<?php

    }
}
else
{

?>

<tr>

<td colspan="8"
class="text-center">

No History Found

</td>

</tr>

<?php

}

?>

</tbody>

</table>

</div>

</div>

</div>

<br>

<!-- Reprint History -->

<div class="card">

<div class="card-header bg-danger text-white">

Reprint History

</div>

<div class="card-body">

<div class="table-responsive">

<table
class="table table-bordered table-striped">

<thead>

<tr>

<th>ID</th>
<th>User</th>
<th>Reason</th>
<th>Reprint Date</th>

</tr>

</thead>

<tbody>

<?php

if($reprintResult->num_rows>0)
{
    while($row=$reprintResult->fetch_assoc())
    {

?>

<tr>

<td>

<?= $row['reprint_id'] ?>

</td>

<td>

<?= htmlspecialchars($row['full_name']) ?>

</td>

<td>

<?= htmlspecialchars($row['reason']) ?>

</td>

<td>

<?= $row['reprint_date'] ?>

</td>

</tr>

<?php

    }
}
else
{

?>

<tr>

<td colspan="4"
class="text-center">

No Reprint History Found

</td>

</tr>

<?php

}

?>

</tbody>

</table>

</div>

</div>

</div>

</div>

</body>

</html>