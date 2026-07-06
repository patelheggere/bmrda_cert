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
| Get Certificate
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

$result=$stmt->get_result();

if($result->num_rows==0)
{
    die("Certificate Not Found");
}

$certificate=$result->fetch_assoc();

/*
|--------------------------------------------------------------------------
| Reprint Action
|--------------------------------------------------------------------------
*/

if(isset($_POST['reprint']))
{

    $reason=trim($_POST['reason']);

    if($reason=='')
    {
        $reason='Reprint Requested';
    }

    mysqli_begin_transaction($conn);

    try
    {

        /*
        ------------------------------------------------------------
        Reprint Log
        ------------------------------------------------------------
        */

        $stmt=$conn->prepare("
        INSERT INTO certificate_reprint_log
        (
        certificate_id,
        certificate_no,
        reprinted_by,
        reason
        )
        VALUES
        (
        ?,
        ?,
        ?,
        ?
        )
        ");

        $stmt->bind_param(
        "isis",
        $certificate['certificate_id'],
        $certificate['certificate_no'],
        $_SESSION['user_id'],
        $reason
        );

        $stmt->execute();

        /*
        ------------------------------------------------------------
        Increase Reprint Count
        ------------------------------------------------------------
        */

        $stmt=$conn->prepare("
        UPDATE certificates
        SET reprint_count=
        IFNULL(reprint_count,0)+1
        WHERE certificate_id=?
        ");

        $stmt->bind_param(
        "i",
        $certificate['certificate_id']
        );

        $stmt->execute();

        /*
        ------------------------------------------------------------
        History Entry
        ------------------------------------------------------------
        */

        $stmt=$conn->prepare("
        INSERT INTO certificate_history
        (
        certificate_id,
        certificate_no,
        owner_name,
        survey_no,
        extent,
        village_name,
        certificate_html,
        action_type,
        remarks,
        changed_by
        )
        VALUES
        (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        'REPRINT',
        ?,
        ?
        )
        ");

        $remarks=
        'Certificate Reprinted. Reason : '.$reason;

        $stmt->bind_param(
        "isssssssi",
        $certificate['certificate_id'],
        $certificate['certificate_no'],
        $certificate['owner_name'],
        $certificate['survey_no'],
        $certificate['extent'],
        $certificate['village_name'],
        $certificate['certificate_html'],
        $remarks,
        $_SESSION['user_id']
        );

        $stmt->execute();

        mysqli_commit($conn);

        /*
        ------------------------------------------------------------
        Open PDF
        ------------------------------------------------------------
        */

        if(
            !empty($certificate['pdf_file']) &&
            file_exists($certificate['pdf_file'])
        )
        {
            header(
            "Location: ".$certificate['pdf_file']
            );
            exit;
        }
        else
        {
            die("PDF File Not Found");
        }

    }
    catch(Exception $e)
    {

        mysqli_rollback($conn);

        die(
        "Error : ".
        $e->getMessage()
        );

    }

}

?>

<!DOCTYPE html>

<html>

<head>

<title>Reprint Certificate</title>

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

<div class="card">

<div class="card-header bg-warning">

Reprint Certificate

</div>

<div class="card-body">

<div class="row">

<div class="col-md-4">

<b>Certificate No</b><br>

<?= htmlspecialchars($certificate['certificate_no']) ?>

</div>

<div class="col-md-4">

<b>Owner Name</b><br>

<?= htmlspecialchars($certificate['owner_name']) ?>

</div>

<div class="col-md-4">

<b>Survey No</b><br>

<?= htmlspecialchars($certificate['survey_no']) ?>

</div>

</div>

<hr>

<div class="row">

<div class="col-md-4">

<b>Village</b><br>

<?= htmlspecialchars($certificate['village_name']) ?>

</div>

<div class="col-md-4">

<b>Extent</b><br>

<?= htmlspecialchars($certificate['extent']) ?>

</div>

<div class="col-md-4">

<b>Current Version</b><br>

<?= $certificate['version_no'] ?>

</div>

</div>

<hr>

<form method="post">

<div class="mb-3">

<label class="form-label">

Reason For Reprint

</label>

<textarea
name="reason"
class="form-control"
rows="4"
required></textarea>

</div>

<button
type="submit"
name="reprint"
class="btn btn-warning">

Reprint Certificate

</button>

<a
href="search_certificates.php"
class="btn btn-secondary">

Cancel

</a>

</form>

</div>

</div>

</div>

</body>

</html>