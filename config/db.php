<?php

$host="184.168.99.26";
$user="patelheggere";
$password="Ksv@321";
$database="gbda_certificate";

$conn=mysqli_connect(
    $host,
    $user,
    $password,
    $database
);

if(!$conn)
{
    die(
        "Database Connection Failed : ".
        mysqli_connect_error()
    );
}

mysqli_set_charset(
    $conn,
    "utf8mb4"
);