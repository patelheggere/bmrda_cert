<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require 'config/db.php';
require 'vendor/autoload.php';
require 'certificate_template.php';

use chillerlan\QRCode\QRCode;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

date_default_timezone_set('Asia/Kolkata');

use TCPDF;

if (isset($_SESSION['certificate_data'])) {

    $_POST = $_SESSION['certificate_data'];

}


/*
  |--------------------------------------------------------------------------
  | Authentication
  |--------------------------------------------------------------------------
 */

if (!isset($_SESSION['user_id'])) {
    header("Location:index.php");
    exit;
}

$userId = $_SESSION['user_id'];

/*
  |--------------------------------------------------------------------------
  | Helper Functions
  |--------------------------------------------------------------------------
 */

function extentToAnnas($extent) {
    if (empty($extent))
        return 0;

    $extent = str_replace(".", ":", $extent);

    $arr = explode(":", $extent);

    $acre = intval($arr[0] ?? 0);
    $gunta = intval($arr[1] ?? 0);
    $anna = intval($arr[2] ?? 0);

    return
            ($acre * 640) +
            ($gunta * 16) +
            $anna;
}

function annasToExtent($annas) {

    $acre = floor($annas / 640);

    $annas = $annas % 640;

    $gunta = floor($annas / 16);

    $anna = $annas % 16;

    return
            $acre . ":" .
            str_pad($gunta, 2, "0", STR_PAD_LEFT) . ":" .
            str_pad($anna, 2, "0", STR_PAD_LEFT);
}

function developedSqft($extent) {
    $extent = str_replace(".", ":", $extent);
    $arr = explode(":", $extent);
    $acre = intval($arr[0] ?? 0);
    $gunta = intval($arr[1] ?? 0);
    $anna = intval($arr[2] ?? 0);

    $acres = $acre +
            ($gunta / 40) +
            ($anna / 640);
    
    return round($acres * 9693, 2);
}

$pdfDir = __DIR__ . '/uploads/pdf/';
$qrDir = __DIR__ . '/uploads/qr/';

if (!is_dir($pdfDir)) {
    mkdir($pdfDir, 0777, true);
}

if (!is_dir($qrDir)) {
    mkdir($qrDir, 0777, true);
}
$logoPath = __DIR__ .
        '/assets/images/bmrda_logo.jpg';

if (!file_exists($logoPath)) {
    $logoPath = '';
}
/*
  |--------------------------------------------------------------------------
  | Receive Form
  |--------------------------------------------------------------------------
 */
if (!isset($_SESSION['certificate_data'])) {
    die("Preview session expired.");
}

$data = $_SESSION['certificate_data'];

$ownerName = trim($data['owner_name']);
$ownerName  = explode('-', $ownerName)[0];
$aadhar = trim($data['aadhar']);
$villageName = trim($data['village_name']);
$taluk = trim($data['taluk']);
$district = trim($data['district']);
$hobli = trim($data['hobli']);

$notificationNo = trim($data['notification_no']);
$proceedingDate = $data['proceeding_date'];
$proceedingDate         = date("d-m-Y", strtotime(trim($data['proceeding_date'] ?? '')));
$awardFileNo = $data['award_file_no'];
$awardDate = $data['award_date'];
$awardDate         = date("d-m-Y", strtotime(trim($data['award_date'] ?? '')));
$ChooseanArea = $data['area_sqft'];
$site_type = $data['site_type'];
$selectedSurveyJson = $data['selectedSurveyJson'] ?? '[]';

$compensationJson = $data['compensation_json'] ?? '[]';

$selectedSurveys = json_decode($selectedSurveyJson, true);

$compensationData = json_decode($compensationJson, true);

if (!is_array($selectedSurveys))
    $selectedSurveys = [];

if (!is_array($compensationData))
    $compensationData = [];

/*
  |--------------------------------------------------------------------------
  | Upload Owner Photo
  |--------------------------------------------------------------------------
 */
$ownerPhoto = $_POST['owner_photo'] ?? "";
/*
  |--------------------------------------------------------------------------
  | Calculate Totals
  |--------------------------------------------------------------------------
 */

$totalExtentAnnas = 0;
$totalCashAnnas = 0;
$totalDevelopedAnnas = 0;

foreach ($compensationData as $row) {

    $totalExtentAnnas += extentToAnnas(
            $row['total_extent']
    );

    $totalCashAnnas += extentToAnnas(
            $row['cash_extent']
    );

    $totalDevelopedAnnas += extentToAnnas(
            $row['developed_extent']
    );
}

$totalExtent = annasToExtent($totalExtentAnnas);

$totalCashExtent = annasToExtent($totalCashAnnas);

$totalDevelopedExtent = annasToExtent($totalDevelopedAnnas);

$areaSqft = developedSqft($totalDevelopedExtent);

/*
  |--------------------------------------------------------------------------
  | Certificate Number
  |--------------------------------------------------------------------------
 */

$year = date("Y");

$result = mysqli_query(
        $conn,
        "SELECT MAX(certificate_id) id
 FROM certificates"
);

$row = mysqli_fetch_assoc($result);

$nextNo = intval($row['id']) + 1;

$certificateNo = "GBDA_" . $year . "_" . str_pad(
                $nextNo,
                6,
                "0",
                STR_PAD_LEFT
);

/*
  |--------------------------------------------------------------------------
  | Generate QR Code
  |--------------------------------------------------------------------------
 */

$verifyUrl = "http://" . $_SERVER['HTTP_HOST'] .
        dirname($_SERVER['PHP_SELF']) .
        "/verify.php?cert=" .
        urlencode($certificateNo);

$qrFile = $qrDir .
        $certificateNo .
        ".png";

(new QRCode)->render(
        $verifyUrl,
        $qrFile
);

$dbQrPath = "uploads/qr/" .
        $certificateNo .
        ".png";

/*
  |--------------------------------------------------------------------------
  | Begin Transaction
  |--------------------------------------------------------------------------
 */

mysqli_begin_transaction($conn);

try {

    /*
      |--------------------------------------------------------------------------
      | Insert Certificate
      |--------------------------------------------------------------------------
     */

    $stmt = $conn->prepare("

INSERT INTO certificates
(

certificate_no,

owner_name,

survey_no,

extent,

village_name,

hobli,

taluk,

district,

notification_no,

proceeding_date,

award_file_no,

award_date,

area_sqft,

owner_photo,

total_extent,

total_extent_annas,

total_cash_extent,

total_cash_annas,

total_developed_extent,

total_developed_annas,

created_by,

generated_on,

status, site_type, aadhar

)

VALUES
(

?,?,?,?,?,

?,?,?,?,?,

?,?,?,?,?,

?,?,?,?,?,

?,NOW(),

'ACTIVE',?,?

)

");
    $stmt->bind_param(
            "sssssssssssssssisisiiss",
            $certificateNo,
            $ownerName,
            $surveyNos,
            $totalExtent,
            $villageName,
            $hobli,
            $taluk,
            $district,
            $notificationNo,
            $proceedingDate,
            $awardFileNo,
            $awardDate,
            $ChooseanArea,
            $ownerPhoto,
            $totalExtent,
            $totalExtentAnnas,
            $totalCashExtent,
            $totalCashAnnas,
            $totalDevelopedExtent,
            $totalDevelopedAnnas,
            $userId, 
            $site_type, 
            $aadhar
    );


    if (!$stmt->execute()) {
        die($stmt->error);
    }
    $certificateId = $stmt->insert_id;
$photoStmt = $conn->prepare("

INSERT INTO certificate_photo_log
(

    certificate_id,

    photo_path,

    uploaded_by,

    action_type

)

VALUES
(

    ?,?,?,?

)

");

$actionType = "CREATE";

$photoStmt->bind_param(

    "isis",

    $certificateId,

    $ownerPhoto,

    $userId,

    $actionType

);
 if (!$photoStmt->execute())
    {

        die($photoStmt->error);

    }

    $photoStmt->close();
    /*
      |--------------------------------------------------------------------------
      | Insert Survey Details
      |--------------------------------------------------------------------------
     */

    $surveyStmt = $conn->prepare("

INSERT INTO certificate_surveys
(

certificate_id,

survey_no,

extent,

extent_annas,

cash_extent,

cash_annas,

developed_extent,

developed_annas,

compensation_type

)

VALUES

(

?,?,?,?,?,

?,?,?,?

)

");

    foreach ($compensationData as $row) {

        $extentAnnas = extentToAnnas(
                $row['total_extent']
        );

        $cashAnnas = extentToAnnas(
                $row['cash_extent']
        );

        $developedAnnas = extentToAnnas(
                $row['developed_extent']
        );

        if (
                $cashAnnas > 0 &&
                $developedAnnas > 0
        ) {

            $type = "MIXED";
        } elseif ($cashAnnas > 0) {

            $type = "CASH";
        } else {

            $type = "DEVELOPED";
        }

        $surveyStmt->bind_param(
                "ississsis",
                $certificateId,
                $row['survey_no'],
                $row['total_extent'],
                $extentAnnas,
                $row['cash_extent'],
                $cashAnnas,
                $row['developed_extent'],
                $developedAnnas,
                $type
        );

        // $surveyStmt->execute();

        if (!$surveyStmt->execute()) {
            die($surveyStmt->error);
        }
    }

   

    /*
      |--------------------------------------------------------------------------
      | Generate Both Certificate Copies
      |--------------------------------------------------------------------------
     */

    $certificateDate = date("d-m-Y");

    /*
      Load Survey Details
     */

    $surveyRows = [];

    $stmt = $conn->prepare("

SELECT

survey_no,

extent,

cash_extent,

developed_extent

FROM certificate_surveys

WHERE certificate_id=?

ORDER BY survey_id

");

    $stmt->bind_param(
            "i",
            $certificateId
    );

// $stmt->execute();
    if (!$stmt->execute()) {
        die($stmt->error);
    }

    $result = $stmt->get_result();

    while ($r = $result->fetch_assoc()) {
        $surveyRows[] = $r;
        //print_r($r);
    }

    $html = "";

    /*
      -------------------------------------------------------
      Owner Copy
      -------------------------------------------------------
     */
    $html .= buildCertificateCopy(
            "ಭೂಮಾಲೀಕರ ಪ್ರತಿ",
            $certificateNo,
            $certificateDate,
            $district,
            $taluk,
            $hobli,
            $villageName,
            $notificationNo,
            $awardFileNo,
            $awardDate,
            $proceedingDate,
            $ownerName,
            $ownerPhoto,
            $surveyRows,
            $totalExtent,
            $totalCashExtent,
            $totalDevelopedExtent,
            $ChooseanArea,
            $logoPath,
            $qrFile, $site_type
    );

    $html .= "<pagebreak />";

    /*
      -------------------------------------------------------
      GBDA Copy
      -------------------------------------------------------
     */

    $html .= buildCertificateCopy(
            "ಜಿಬಿಡಿಎ ಪ್ರತಿ",
            $certificateNo,
            $certificateDate,
            $district,
            $taluk,
            $hobli,
            $villageName,
            $notificationNo,
            $awardFileNo,
            $awardDate,
            $proceedingDate,
            $ownerName,
            $ownerPhoto,
            $surveyRows,
            $totalExtent,
            $totalCashExtent,
            $totalDevelopedExtent,
            $ChooseanArea,
            $logoPath,
            $qrFile, $site_type
    );
    /*
      |--------------------------------------------------------------------------
      | Generate PDF
      |--------------------------------------------------------------------------
     */

    $pdfFile = $pdfDir .
            $certificateNo .
            '.pdf';

    $mpdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
        'orientation' => 'P',
        'default_font' => 'freeserif'
    ]);

    $mpdf->autoScriptToLang = true;
    $mpdf->autoLangToFont = true;

    $mpdf->WriteHTML($html);

    $mpdf->Output(
            $pdfFile,
            'F'
    );

    $dbPdfPath = 'uploads/pdf/' .
            $certificateNo .
            '.pdf';

    /*
      |--------------------------------------------------------------------------
      | Calculate SHA256 Hash
      |--------------------------------------------------------------------------
     */

    $pdfHash = hash_file(
            'sha256',
            $pdfFile
    );

    /*
      |--------------------------------------------------------------------------
      | Register Certificate in Blockchain
      |--------------------------------------------------------------------------
     */

    $apiUrl = "http://localhost:8081/api/blockchain/register";

    $request = [
        "certificateNo" => $certificateNo,
        "ownerName" => $ownerName,
        "pdfHash" => $pdfHash
    ];

    $ch = curl_init($apiUrl);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    curl_setopt($ch, CURLOPT_POST, true);

    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json"
    ]);

    curl_setopt($ch, CURLOPT_POSTFIELDS,
            json_encode($request)
    );

    $response = curl_exec($ch);

    curl_close($ch);

    $responseArray = json_decode($response, true);

    $txnId = "";
    $blockNo = 0;
    $blockStatus = "REGISTERED";

    if (
            isset($responseArray["success"]) &&
            $responseArray["success"] == true
    ) {

        $txnId = $responseArray["transactionId"];

        $blockNo = $responseArray["blockNumber"];

        $blockStatus = "REGISTERED";
    }
    /*
      |--------------------------------------------------------------------------
      | Update Certificate Master
      |--------------------------------------------------------------------------
     */

    $stmt = $conn->prepare("

UPDATE certificates

SET

pdf_file=?,

qr_code=?,

certificate_html=?,

pdf_hash=?,

blockchain_txn_id=?,

blockchain_block_no=?,

blockchain_status=?,

last_modified_by=?,

updated_at=NOW()

WHERE certificate_id=?

");

    $stmt->bind_param(
            "sssssisii",
            $dbPdfPath,
            $dbQrPath,
            $html,
            $pdfHash,
            $txnId,
            $blockNo,
            $blockStatus,
            $userId,
            $certificateId
    );

    $stmt->execute();

    /*
      |--------------------------------------------------------------------------
      | Blockchain Log
      |--------------------------------------------------------------------------
     */

    $stmt = $conn->prepare("

INSERT INTO blockchain_logs
(

certificate_id,

certificate_no,

action_type,

pdf_hash,

transaction_id,

block_number,

blockchain_status,

request_json,

response_json

)

VALUES
(

?,

?,

'REGISTER',

?,

?,

?,

?,

?,

?

)

");

    $requestJson = json_encode(
            $request,
            JSON_UNESCAPED_UNICODE
    );

    $responseJson = json_encode(
            $responseArray,
            JSON_UNESCAPED_UNICODE
    );

    $stmt->bind_param(
            "isssisss",
            $certificateId,
            $certificateNo,
            $pdfHash,
            $txnId,
            $blockNo,
            $blockStatus,
            $requestJson,
            $responseJson
    );

// $stmt->execute();

    if (!$stmt->execute()) {
        die($stmt->error);
    }

    /*
      |--------------------------------------------------------------------------
      | Certificate History
      |--------------------------------------------------------------------------
     */

    $stmt = $conn->prepare("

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

'CREATE',

'Certificate Generated',

?

)

");

    $surveyNumbers = [];

    foreach ($surveyRows as $row) {

        $surveyNumbers[] = $row['survey_no'];
    }

    $surveyNoString = implode(", ", $surveyNumbers);

    $stmt->bind_param(
            "issssssi",
            $certificateId,
            $certificateNo,
            $ownerName,
            $surveyNoString,
            $totalExtent,
            $villageName,
            $html,
            $userId
    );

// $stmt->execute();
    if (!$stmt->execute()) {
        die($stmt->error);
    }
    /*
      |--------------------------------------------------------------------------
      | Commit Transaction
      |--------------------------------------------------------------------------
     */

    mysqli_commit($conn);

    /*
      |--------------------------------------------------------------------------
      | Open Generated PDF
      |--------------------------------------------------------------------------
     */

    header(
            "Location: " . $dbPdfPath
    );
    

    exit;
} catch (Exception $e) {

    mysqli_rollback($conn);

    echo "<h2>Certificate Generation Failed</h2>";

    echo "<pre>";

    echo $e->getMessage();

    echo "</pre>";

    exit;
}
?>
