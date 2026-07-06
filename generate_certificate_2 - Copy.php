<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require 'config/db.php';
require 'vendor/autoload.php';

use chillerlan\QRCode\QRCode;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

date_default_timezone_set('Asia/Kolkata');

use TCPDF;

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

$ownerName = trim($_POST['owner_name']);
$ownerName  = explode('-', $ownerName)[0];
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

if (!is_array($compensationData))
    $compensationData = [];

/*
  |--------------------------------------------------------------------------
  | Upload Owner Photo
  |--------------------------------------------------------------------------
 */

$ownerPhoto = "";

$photoDir = "uploads/photos/";

if (!file_exists($photoDir)) {
    mkdir($photoDir, 0777, true);
}

if (
        isset($_FILES['passport_photo']) &&
        $_FILES['passport_photo']['error'] == 0
) {

    $ext = pathinfo(
            $_FILES['passport_photo']['name'],
            PATHINFO_EXTENSION
    );

    $photoName = uniqid() .
            "." .
            $ext;

    move_uploaded_file(
            $_FILES['passport_photo']['tmp_name'],
            $photoDir . $photoName
    );

    $ownerPhoto = $photoDir . $photoName;
}

/*
  |--------------------------------------------------------------------------
  | Webcam Captured Image
  |--------------------------------------------------------------------------
 */ elseif (!empty($_POST['captured_image'])) {

    $photoName = uniqid() . ".png";

    $image = str_replace(
            "data:image/png;base64,",
            "",
            $_POST['captured_image']
    );

    $image = str_replace(" ", "+", $image);

    file_put_contents(
            $photoDir . $photoName,
            base64_decode($image)
    );

    $ownerPhoto = $photoDir . $photoName;
}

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

status, site_type

)

VALUES
(

?,?,?,?,?,

?,?,?,?,?,

?,?,?,?,?,

?,?,?,?,?,

?,NOW(),

'ACTIVE',?

)

");
    $stmt->bind_param(
            "sssssssssssssssisisiis",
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
            $userId, $site_type
    );


    if (!$stmt->execute()) {
        die($stmt->error);
    }
    $certificateId = $stmt->insert_id;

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

    function buildCertificateCopy(
            $copyTitle,
            $certificateNo,
            $certificateDate,
            $district,
            $taluk,
            $hobli,
            $village,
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
            $areaSqft,
            $logoPath,
            $qrFile, $siteType
    ) {

        $html = '

<style>

body{
font-family:freeserif;
font-size:13px;
line-height:1.6;
}

table{
border-collapse:collapse;
width:100%;
}

td,th{
padding:6px;
}

.border-table td,
.border-table th{
border:1px solid #000;
}

.center{
text-align:center;
}

.right{
text-align:right;
}

.bold{
font-weight:bold;
}

.heading{
font-size:18px;
font-weight:bold;
text-align:center;
}

.small{
font-size:9px;
}

</style>

<div class="center bold">
' . $copyTitle . '
</div>
<div class="center bold">
<img src="assets/images/kataka_logo.png" width="80">
</div>

<br>

<table>

<tr>

<td width="15%">';

        if ($logoPath != '') {
            $html .= '<img src="' . $logoPath . '" width="80">';
        }

        $html .= ' 

</td>

<td class="center">

<div class="heading">
ಕರ್ನಾಟಕ ಸರ್ಕಾರ
</div>

<div class="bold">

ಗ್ರೇಟರ್ ಬೆಂಗಳೂರು ಅಭಿವೃದ್ಧಿ ಪ್ರಾಧಿಕಾರ

</div>

3ನೇ ಮಹಡಿ, "ಕಂದಾಯ ಭವನ", ರಾಮನಗರ - 562159

</td>

<td width="15%" class="right">

<img src="' . $qrFile . '" width="80">

</td>

</tr>

</table>


<table>

<tr>

<td>

ಸಂಖ್ಯೆ :
' . $certificateNo . '

</td>

<td class="right">

ದಿನಾಂಕ :
' . $certificateDate . '

</td>

</tr>

</table>

<br>

<div class="center bold" style="font-size:18px;"><b><u>
ದೃಢೀಕರಣ ಪತ್ರ</u></b>
</div>

<br>
';
       $html .= '

<p>

ಗ್ರೇಟರ್ ಬೆಂಗಳೂರು ಸಮಗ್ರ ಉಪನಗರ ಯೋಜನೆಗಾಗಿ <b>

'.$district.' ಜಿಲ್ಲೆ,

'.$taluk.' ತಾಲ್ಲೂಕು,

'.$hobli.' ಹೋಬಳಿ,

'.$village.'

</b> ಗ್ರಾಮದ

ಈ ಕೆಳಕಂಡ ಜಮೀನಿಗೆ ಸರ್ಕಾರದ ಅಧಿಸೂಚನೆ ಸಂಖ್ಯೆ:
<u><b>'.$notificationNo.'</b></u>

ದಿನಾಂಕ
<u><b>'.$proceedingDate.'</b></u>

ರಂತೆ ಭೂಸ್ವಾಧೀನ ಅಂತಿಮ ಅಧಿಸೂಚನೆ ಹೊರಡಿಸಿದೆ.

</p>

<p>

ಸರ್ಕಾರದ ಆದೇಶ ಸಂಖ್ಯೆ:
ನಅಇ 63 ಬಿಎಂಆರ್‌ 2026 (ಇ)
ದಿನಾಂಕ: 07.05.2026 ರನ್ವಯ
ಭೂಸ್ವಾಧೀನಗೊಂಡ ಜಮೀನಿಗೆ
ಪ್ರತಿ ಎಕರೆಗೆ ನಗದು ಪರಿಹಾರ
ಅಥವಾ 9693 ಚದರ ಅಡಿ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ
ವಸತಿ ನಿವೇಶನ ಅಥವಾ
ತತ್ಸಮಾನ ಸರ್ಕಾರದಿಂದ ಅನುಮೋದಿಸಲ್ಪಡುವಷ್ಟು
ವಿಸ್ತೀರ್ಣದ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ವಾಣಿಜ್ಯ
ನಿವೇಶನಗಳನ್ನು ಭೂಸ್ವಾಧೀನಕ್ಕೆ
ಪರಿಹಾರವಾಗಿ ಆಯ್ಕೆ ಮಾಡಿಕೊಳ್ಳಲು
ಅವಕಾಶ ಕಲ್ಪಿಸಲಾಗಿರುತ್ತದೆ.

</p>

<p>

ಸರ್ಕಾರದ ಆದೇಶಗಳನುಸಾರ,

ತಮ್ಮ ಆಯ್ಕೆಯ ಮೇರೆಗೆ

ಒಪ್ಪಂದದ ಐತೀರ್ಪು ಸಂಖ್ಯೆ

<b><u>'.$awardFileNo.'</u></b>

ದಿನಾಂಕ

<b><u>'.$awardDate.'</u></b>

ರನ್ವಯ

ಕೋಷ್ಟಕದಲ್ಲಿ ನಮೂದಿಸಿರುವ

ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ನಿವೇಶನಗಳನ್ನು

ಭೂಪರಿಹಾರವಾಗಿ

ಹಂಚಿಕೆ ಮಾಡಲಾಗುವುದು

ಎಂದು ದೃಢೀಕರಿಸಿದೆ.

</p>

<table class="border-table">

<tr>

<th width="5%">
ಕ್ರ.ಸಂ
</th>

<th width="15%">
ಗ್ರಾಮ
</th>

<th width="15%">
ಸರ್ವೆ ನಂ
</th>

<th width="18%">
ಭೂಸ್ವಾಧೀನ ವಿಸ್ತೀರ್ಣ
</th>


<th width="18%">
ಕಾಲಂ 4ರ ಪೈಕಿ ನಿವೇಶನದ ಪರಿಹಾರಕ್ಕಾಗಿ ಪರಿಗಣಿಸಿದ ವಿಸ್ತೀರ್ಣ
</th>

<th width="11%">
ನಿಗದಿಪಡಿಸಿರುವ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ನಿವೇಶನದ ವಿಸ್ತೀರ್ಣ
(Sq.Ft)
</th>

</tr>
<tr>
<td align="center"> 1</td>
<td align="center"> 2</td> 
<td align="center"> 3</td>
<td align="center"> 4</td> 
<td align="center"> 5</td>
<td align="center"> 6</td>
</tr>


';

$sl = 1;

$totalSqft = 0;

foreach($surveyRows as $row)
{

    $surveyNo = $row['survey_no'];

    $extent = $row['extent'];

    $cashExtent = $row['cash_extent'];

    $developedExtent = $row['developed_extent'];

    $sqft = developedSqft($developedExtent);

    $totalSqft += $sqft;

    $html .= '

    <tr>

        <td align="center">'.$sl.'</td>

        <td align="center">'.$village.'</td>

        <td align="center">'.$surveyNo.'</td>

        <td align="center">'.$extent.'</td>

<td align="center">'.$developedExtent.'</td>

        <td align="right">'.$areaSqft.' ( '.$siteType.')</td>

    </tr>

    ';

    $sl++;

}

$html .= '

<tr>

    <th colspan="5" align="right">

        ನಿಗದಿಪಡಿಸಿರುವ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ನಿವೇಶನದ ವಿಸ್ತೀರ್ಣ

    </th>

    <th align="right">

        '.number_format($totalSqft,2).'

    </th>

</tr>

</table>

<br><br>

<table width="100%">

<tr>

<td width="60%">

ಇವರಿಗೆ,

<br>

ಭೂಮಾಲೀಕರ ಹೆಸರು ಮತ್ತು ವಿಳಾಸ

<br>

<b>'.$ownerName.'</b>



</td>

<td align="right">

<br><br><br>

<b>ವಿಶೇಷ ಭೂಸ್ವಾಧೀನಾಧಿಕಾರಿಗಳು</b>

<br>

ಗ್ರೇಟರ್ ಬೆಂಗಳೂರು ಸಮಗ್ರ

ಉಪನಗರ ಯೋಜನೆ

<br>

ರಾಮನಗರ,

ಬೆಂಗಳೂರು ದಕ್ಷಿಣ ಜಿಲ್ಲೆ

</td>

</tr>

</table>

<br>

<div class="small">

<b>ವಿ.ಸೂ :</b>

<br>

ಪ್ರಾಧಿಕಾರದಿಂದ ಅಭಿವೃದ್ಧಿಪಡಿಸಿರುವ

ನಿವೇಶನಗಳನ್ನು ಹಂಚಿಕೆ ಮಾಡುವ ಸಂದರ್ಭದಲ್ಲಿ

ಭೂಮಾಲೀಕರು ಈ ದೃಢೀಕರಣ ಪತ್ರವನ್ನು

ಕಡ್ಡಾಯವಾಗಿ ಹಾಜರುಪಡಿಸಲು ಸೂಚಿಸಲಾಗಿದೆ.

</div>

';

        return $html;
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
    $blockStatus = "FAILED";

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
