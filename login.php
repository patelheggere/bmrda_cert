<?php

session_start();

require 'config/db.php';

$error='';

if(isset($_POST['login']))
{
    $username=trim($_POST['username']);
    $password=trim($_POST['password']);

    $stmt=$conn->prepare(
    "SELECT *
     FROM users
     WHERE username=?
     AND status=1"
    );

    $stmt->bind_param(
        "s",
        $username
    );

    $stmt->execute();

    $result=$stmt->get_result();

    if($result->num_rows>0)
    {
        $user=$result->fetch_assoc();

        if(
            password_verify(
                $password,
                $user['password']
            )
        )
        {
            $_SESSION['user_id']
            =$user['user_id'];

            $_SESSION['full_name']
            =$user['full_name'];

            $_SESSION['role']
            =$user['role'];

            header(
            "Location: dashboard.php"
            );

            exit;
        }
    }

    $error="Invalid Login";
}

?>

<!DOCTYPE html>

<html>

<head>

<title>Login</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

</head>

<body>

<div class="container">

<div class="row justify-content-center mt-5">

<div class="col-md-4">

<div class="card">

<div class="card-header bg-primary text-white">

Certificate Management Login

</div>

<div class="card-body">

<?php if($error!=''){ ?>

<div class="alert alert-danger">

<?php echo $error; ?>

</div>

<?php } ?>

<form method="post">

<div class="mb-3">

<label>Username</label>

<input
type="text"
name="username"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Password</label>

<input
type="password"
name="password"
class="form-control"
required>

</div>

<button
type="submit"
name="login"
class="btn btn-primary w-100">

Login

</button>

</form>

</div>

</div>

</div>

</div>

</div>

</body>

</html>