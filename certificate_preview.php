<?php ?>
 <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet">

        <script
            src="https://code.jquery.com/jquery-3.7.1.min.js">
        </script>
        
            <?php
require 'certificate_template.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require 'config/db.php';
require 'vendor/autoload.php';

use chillerlan\QRCode\QRCode;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

date_default_timezone_set('Asia/Kolkata');


/*
  |--------------------------------------------------------------------------
  | Authentication
  |--------------------------------------------------------------------------
 */

$_SESSION['certificate_data']=$_POST;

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
$logoPath = "";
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
    $certificateDate = date("d-m-Y");
    $html = "";
$ownerName = trim($_POST['owner_name']);
$ownerName  = explode('-', $ownerName)[0];
$aadhar = trim($_POST['aadhar']);
$villageName = trim($_POST['village_name']);
$taluk = trim($_POST['taluk']);
$district = trim($_POST['district']);
$hobli = trim($_POST['hobli']);

$notificationNo = trim($_POST['notification_no']);
$proceedingDate = $_POST['proceeding_date'];
$proceedingDate         = date("d-m-Y", strtotime(trim($_POST['proceeding_date'] ?? '')));
$awardFileNo = $_POST['award_file_no'];
$awardDate = $_POST['award_date'];
$awardDate         = date("d-m-Y", strtotime(trim($_POST['award_date'] ?? '')));
$ChooseanArea = $_POST['area_sqft'];
$site_type = $_POST['site_type'];
$selectedSurveyJson = $_POST['selectedSurveyJson'] ?? '[]';

$compensationJson = $_POST['compensation_json'] ?? '[]';

$selectedSurveys = json_decode($selectedSurveyJson, true);

$compensationData = json_decode($compensationJson, true);

if (!is_array($selectedSurveys))
    $selectedSurveys = [];
 // print_r($compensationData);
if (!is_array($compensationData))
    $compensationData = [];

foreach ($compensationData as &$item) {
    $item['extent'] = $item['total_extent'];
}
unset($item);
/*
  |--------------------------------------------------------------------------
  | Upload Owner Photo
  |--------------------------------------------------------------------------
 */


$ownerPhoto = "";

$photoDir = __DIR__ . "/uploads/photos/";

if (!is_dir($photoDir)) {
    mkdir($photoDir, 0777, true);
}

/*
|--------------------------------------------------------------------------
| File Upload
|--------------------------------------------------------------------------
*/

if (
    isset($_FILES['passport_photo']) &&
    $_FILES['passport_photo']['error'] == UPLOAD_ERR_OK
) {

    $ext = strtolower(pathinfo(
        $_FILES['passport_photo']['name'],
        PATHINFO_EXTENSION
    ));

    if ($ext == "") {
        $ext = "jpg";
    }

    $photoName = "PHOTO_" . time() . "_" . rand(1000,9999) . "." . $ext;

    $destination = $photoDir . $photoName;

    if (!move_uploaded_file(
            $_FILES['passport_photo']['tmp_name'],
            $destination
        )) {

        die("Unable to upload owner photo.");

    }

    $ownerPhoto = "uploads/photos/" . $photoName;

}

/*
|--------------------------------------------------------------------------
| Webcam Image
|--------------------------------------------------------------------------
*/

elseif (!empty($_POST['captured_image'])) {

    $photoName = "PHOTO_" . time() . "_" . rand(1000,9999) . ".png";

    $destination = $photoDir . $photoName;

    $image = str_replace(
        "data:image/png;base64,",
        "",
        $_POST['captured_image']
    );

    $image = str_replace(" ", "+", $image);

    file_put_contents(
        $destination,
        base64_decode($image)
    );

    $ownerPhoto = "uploads/photos/" . $photoName;

}

/*
|--------------------------------------------------------------------------
| Save Path in Session
|--------------------------------------------------------------------------
*/

$_SESSION['certificate_data'] = $_POST;

$_SESSION['certificate_data']['owner_photo'] = $ownerPhoto;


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
            $compensationData,
            $totalExtent,
            $totalCashExtent,
            $totalDevelopedExtent,
            $ChooseanArea,
            $logoPath,
            $qrFile, $site_type
    );


$html .= "<pagebreak />";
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
            $compensationData,
            $totalExtent,
            $totalCashExtent,
            $totalDevelopedExtent,
            $ChooseanArea,
            $logoPath,
            $qrFile, $site_type
    );

echo $html . '

<div class="text-center mt-4 mb-4">

    <form method="post" action="generate_certificate_2.php">

        <button type="submit" class="btn btn-success btn-lg">
            Confirm & Generate PDF
        </button>

    </form>

</div>

';

?>