<?php

require 'includes/auth.php';

?>

<!DOCTYPE html>

<html>

<head>

<title>Dashboard</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

</head>

<body>

<nav
class="navbar navbar-dark bg-primary">

<div class="container-fluid">

<span class="navbar-brand">

GBDA Certificate System

</span>

<div class="text-white">

Welcome :

<?=
$_SESSION['full_name']
?>

|

Role :

<?=
$_SESSION['role']
?>

<a
href="logout.php"
class="btn btn-danger btn-sm ms-3">

Logout

</a>

</div>

</div>

</nav>

<div class="container mt-4">

<div class="row">

<div class="col-md-3">

<div class="card">

<div class="card-body">

<h5>
Certificates
</h5>

<a
href="create_certificate.php"
class="btn btn-success">

Create Certificate

</a>

</div>

</div>

</div>

<div class="col-md-3">

<div class="card">

<div class="card-body">

<h5>
Search
</h5>

<a
href="search_certificates.php"
class="btn btn-primary">

Search Certificates

</a>

</div>

</div>

</div>

<div class="col-md-3">

<div class="card">

<div class="card-body">

<h5>
History
</h5>

<a
href="history.php"
class="btn btn-warning">

View History

</a>

</div>

</div>

</div>

<?php
if(
$_SESSION['role']=='Admin'
)
{
?>

<div class="col-md-3">

<div class="card">

<div class="card-body">

<h5>
Users
</h5>

<a
href="users.php"
class="btn btn-dark">

Manage Users

</a>

</div>

</div>

</div>

<?php } ?>

</div>

</div>

</body>

</html>