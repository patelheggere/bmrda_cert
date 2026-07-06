<?php

function generateCertificateNo(
    $conn
)
{
    $sql="
    SELECT
    IFNULL(
    MAX(certificate_id),
    0
    )+1 nextid
    FROM certificates
    ";

    $result=mysqli_query(
        $conn,
        $sql
    );

    $row=mysqli_fetch_assoc(
        $result
    );

    return
    "BMRDA-".
    date('Y').
    "-".
    str_pad(
        $row['nextid'],
        6,
        "0",
        STR_PAD_LEFT
    );
}