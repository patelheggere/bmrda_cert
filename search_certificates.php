<?php

require 'includes/auth.php';
require 'config/db.php';

mysqli_set_charset($conn,'utf8mb4');

$certificate_no = trim($_GET['certificate_no'] ?? '');
$owner_name     = trim($_GET['owner_name'] ?? '');
$survey_no      = trim($_GET['survey_no'] ?? '');
$village_name   = trim($_GET['village_name'] ?? '');

$sql = "
SELECT
c.*,
u.full_name created_user
FROM certificates c
LEFT JOIN users u
ON c.created_by=u.user_id
WHERE 1=1
";

$params = [];
$types  = '';

if($certificate_no!='')
{
    $sql .= " AND c.certificate_no LIKE ?";
    $params[]='%'.$certificate_no.'%';
    $types.='s';
}

if($owner_name!='')
{
    $sql .= " AND c.owner_name LIKE ?";
    $params[]='%'.$owner_name.'%';
    $types.='s';
}

if($survey_no!='')
{
    $sql .= " AND c.survey_no LIKE ?";
    $params[]='%'.$survey_no.'%';
    $types.='s';
}

if($village_name!='')
{
    $sql .= " AND c.village_name LIKE ?";
    $params[]='%'.$village_name.'%';
    $types.='s';
}

$sql .= " ORDER BY c.certificate_id DESC";

$stmt = $conn->prepare($sql);

if(count($params)>0)
{
    $stmt->bind_param($types,...$params);
}

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>
<head>

<title>Search Certificates</title>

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

<a href="dashboard.php"
class="btn btn-warning btn-sm ms-2">

Dashboard

</a>

<a href="logout.php"
class="btn btn-danger btn-sm">

Logout

</a>

</div>

</div>

</nav>

<div class="container mt-4">

<div class="card">

<div class="card-header bg-success text-white">

Search Certificates

</div>

<div class="card-body">

<form method="get">

<div class="row">

<div class="col-md-3">

<label>Certificate No</label>

<input
type="text"
name="certificate_no"
value="<?= htmlspecialchars($certificate_no) ?>"
class="form-control">

</div>

<div class="col-md-3">

<label>Owner Name</label>

<input
type="text"
name="owner_name"
value="<?= htmlspecialchars($owner_name) ?>"
class="form-control">

</div>

<div class="col-md-3">

<label>Survey No</label>

<input
type="text"
name="survey_no"
value="<?= htmlspecialchars($survey_no) ?>"
class="form-control">

</div>

<div class="col-md-3">

<label>Village</label>

<input
type="text"
name="village_name"
value="<?= htmlspecialchars($village_name) ?>"
class="form-control">

</div>

</div>

<br>

<button
type="submit"
class="btn btn-primary">

Search

</button>

<a href="search_certificates.php"
class="btn btn-secondary">

Clear

</a>

</form>

</div>

</div>

<br>

<div class="card">

<div class="card-header">

Search Result

</div>

<div class="card-body">

<div class="table-responsive">

<table class="table table-bordered table-striped">

<thead>

<tr>

<th>ID</th>

<th>Certificate No</th>

<th>Owner Name</th>

<th>Survey No</th>

<th>Extent</th>

<th>Village</th>

<th>Version</th>


<th>Created By</th>

<th>Date</th>

<th>Version No</th>


<th>Reprint Count</th>

<th>Status</th>

<th width="280">

Action

</th>

</tr>

</thead>

<tbody>

<?php

if($result->num_rows>0)
{
    while($row=$result->fetch_assoc())
    {

?>

<tr>

<td>

<?= $row['certificate_id'] ?>

</td>

<td>

<?= htmlspecialchars($row['certificate_no']) ?>

</td>

<td>

<?= htmlspecialchars($row['owner_name']) ?>

</td>

<td>

<?= htmlspecialchars($row['survey_no']) ?>

</td>

<td>

<?= htmlspecialchars($row['extent']) ?>

</td>

<td>

<?= htmlspecialchars($row['village_name']) ?>

</td>

<td>

<?= $row['version_no'] ?>

</td>

<td>

<?= htmlspecialchars($row['created_user']) ?>

</td>

<td>

<?= $row['generated_on'] ?>

</td>

<td><?= $row['version_no'] ?></td>
<td><?= $row['reprint_count'] ?></td>
<td><?= $row['status'] ?></td>

<td>

<a
href="<?= $row['pdf_file'] ?>"
target="_blank"
class="btn btn-success btn-sm">

View PDF

</a>

<a
href="edit_certificate.php?id=<?= $row['certificate_id'] ?>"
class="btn btn-primary btn-sm">

Edit

</a>

<a
href="reprint_certificate.php?id=<?= $row['certificate_id'] ?>"
class="btn btn-warning btn-sm">

Reprint

</a>

<a
href="history.php?id=<?= $row['certificate_id'] ?>"
class="btn btn-info btn-sm">

History

</a>

</td>

</tr>

<?php

    }
}
else
{

?>

<tr>

<td colspan="10"
class="text-center">

No Records Found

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