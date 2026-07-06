<?php

require 'includes/auth.php';
require 'config/db.php';
require 'vendor/autoload.php';

use Mpdf\Mpdf;
use chillerlan\QRCode\QRCode;

mysqli_set_charset($conn,"utf8mb4");

/*
|--------------------------------------------------------------------------
| Create Upload Directories
|--------------------------------------------------------------------------
*/

$pdfDir = __DIR__.'/uploads/pdf/';
$qrDir  = __DIR__.'/uploads/qr/';

if(!is_dir($pdfDir)){
    mkdir($pdfDir,0777,true);
}

if(!is_dir($qrDir)){
    mkdir($qrDir,0777,true);
}

/*
|--------------------------------------------------------------------------
| Receive Form Data
|--------------------------------------------------------------------------
*/
function convertNumberToWords($number)
{
    $words = array(
        0 => '',
        1 => 'One',
        2 => 'Two',
        3 => 'Three',
        4 => 'Four',
        5 => 'Five',
        6 => 'Six',
        7 => 'Seven',
        8 => 'Eight',
        9 => 'Nine',
        10 => 'Ten',
        11 => 'Eleven',
        12 => 'Twelve',
        13 => 'Thirteen',
        14 => 'Fourteen',
        15 => 'Fifteen',
        16 => 'Sixteen',
        17 => 'Seventeen',
        18 => 'Eighteen',
        19 => 'Nineteen',
        20 => 'Twenty',
        30 => 'Thirty',
        40 => 'Forty',
        50 => 'Fifty',
        60 => 'Sixty',
        70 => 'Seventy',
        80 => 'Eighty',
        90 => 'Ninety'
    );

    if ($number == 0)
        return 'Zero';

    $result = '';

    if ($number >= 100000)
    {
        $result .= convertNumberToWords(floor($number / 100000))
                 . ' Lakh ';
        $number %= 100000;
    }

    if ($number >= 1000)
    {
        $result .= convertNumberToWords(floor($number / 1000))
                 . ' Thousand ';
        $number %= 1000;
    }

    if ($number >= 100)
    {
        $result .= convertNumberToWords(floor($number / 100))
                 . ' Hundred ';
        $number %= 100;
    }

    if ($number > 0)
    {
        if ($number < 21)
        {
            $result .= $words[$number];
        }
        else
        {
            $result .= $words[floor($number / 10) * 10];

            if ($number % 10)
            {
                $result .= ' '.$words[$number % 10];
            }
        }
    }

    echo $result;
    return trim($result);
}

$ownerName         = trim($_POST['owner_name'] ?? '');
$surveyNo          = trim($_POST['survey_no'] ?? '');
$extent            = trim($_POST['extent'] ?? '');
$village           = trim($_POST['village_name'] ?? '');
$hobli             = trim($_POST['hobli'] ?? '');
$taluk             = trim($_POST['taluk'] ?? '');
$district          = trim($_POST['district'] ?? '');
$proceedingDate  = date("d-m-Y", strtotime(trim($_POST['proceeding_date'] ?? '')));
$areaSqft          = trim($_POST['area_sqft'] ?? '');
$awardFileNo       = trim($_POST['award_file_no'] ?? '');
$awardDate         = date("d-m-Y", strtotime(trim($_POST['award_date'] ?? '')));

$certificateRefNo  = trim($_POST['certificate_ref_no'] ?? '');
$ownerAddress      = trim($_POST['owner_address'] ?? '');
$siteType          = trim($_POST['site_type'] ?? '');
$areaInWords       = trim($_POST['area_in_words'] ?? ''); 
$areaInWords = convertNumberToWords($areaSqft);
$notification_no =  trim($_POST['notification_no'] ?? ''); 

if($ownerName == ''){
    die("Owner Name Missing");
}

/*
|--------------------------------------------------------------------------
| Generate Certificate Number
|--------------------------------------------------------------------------
*/

$sql="
SELECT
IFNULL(MAX(certificate_id),0)+1 nextid
FROM certificates
";

$result=mysqli_query($conn,$sql);
$row=mysqli_fetch_assoc($result);

$nextId=$row['nextid'];

$certificateNo=
'GBDA/'.
date('Y').
'/'.
str_pad(
$nextId,
6,
'0',
STR_PAD_LEFT
);

/*
|--------------------------------------------------------------------------
| Safe Filename
|--------------------------------------------------------------------------
*/

$fileCertificateNo=
str_replace(
['/','\\'],
'-',
$certificateNo
);

/*
|--------------------------------------------------------------------------
| Insert Master Record
|--------------------------------------------------------------------------
*/

$stmt=$conn->prepare("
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
proceeding_date,
area_sqft,
award_file_no,
award_date,
created_by,
generated_on, 
notification_no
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
?,
?,
?,
?,
?,
?,
NOW(), 
?
)
");

$stmt->bind_param(
"sssssssssissis",
$certificateNo,
$ownerName,
$surveyNo,
$extent,
$village,
$hobli,
$taluk,
$district,
$proceedingDate,
$areaSqft,
$awardFileNo,
$awardDate,
$_SESSION['user_id'], 
 $notification_no,
);

$stmt->execute();

$certificateId=$stmt->insert_id;

/*
|--------------------------------------------------------------------------
| Generate QR Code
|--------------------------------------------------------------------------
*/

$verifyUrl=
"http://".$_SERVER['HTTP_HOST'].
dirname($_SERVER['PHP_SELF']).
"/verify.php?cert=".
urlencode($certificateNo);

$qrFile=
$qrDir.
$fileCertificateNo.
".png";

(new QRCode)->render(
$verifyUrl,
$qrFile
);

$dbQrPath=
"uploads/qr/".
$fileCertificateNo.
".png";

/*
|--------------------------------------------------------------------------
| Logo
|--------------------------------------------------------------------------
*/

$logoPath=
__DIR__.
'/assets/images/bmrda_logo.jpg';

if(!file_exists($logoPath))
{
    $logoPath='';
}

/*
|--------------------------------------------------------------------------
| Certificate Date
|--------------------------------------------------------------------------
*/

$certificateDate=
date('d-m-Y');

/*
|--------------------------------------------------------------------------
| Copy Generator Function
|--------------------------------------------------------------------------
*/

function buildCertificateCopy(
$copyTitle,
$certificateNo,
$certificateRefNo,
$certificateDate,
$district,
$taluk,
$hobli,
$village,
$awardFileNo,
$awardDate,
$proceedingDate,
$surveyNo,
$extent,
$areaSqft,
$areaInWords,
$ownerName,
$ownerAddress,
$siteType,
$logoPath,
$qrFile,  $notification_no
)
{

$html='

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
font-size:11px;
}

</style>

<div class="center bold">
'.$copyTitle.'
</div>
<div class="center bold">
<img src="assets/images/kataka_logo.png" width="80">
</div>

<br>

<table>

<tr>

<td width="15%">';

if($logoPath!=''){
$html.='<img src="'.$logoPath.'" width="80">';
}

$html.='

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

<img src="'.$qrFile.'" width="80">

</td>

</tr>

</table>


<table>

<tr>

<td>

ಸಂಖ್ಯೆ :
'.$certificateNo.'

</td>

<td class="right">

ದಿನಾಂಕ :
'.$certificateDate.'

</td>

</tr>

</table>

<br>

<div class="center bold" style="font-size:18px;"><b><u>
ದೃಢೀಕರಣ ಪತ್ರ</u></b>
</div>

<br>
';
$html.='

<p>

ಗ್ರೇಟರ್ ಬೆಂಗಳೂರು ಸಮಗ್ರ ಉಪನಗರ ಯೋಜನೆಗಾಗಿ <b>

'.$district.' ಜಿಲ್ಲೆ ,

'.$taluk.' ತಾಲ್ಲೂಕು,

'.$hobli.' ಹೋಬಳಿ,

'.$village.' </b> ಗ್ರಾಮದ

ಈ ಕೆಳಕಂಡ ಜಮೀನಿಗೆ ಸರ್ಕಾರದ ಅಧಿಸೂಚನೆ ಸಂಖ್ಯೆ: <u><b>'.$notification_no.'</b></u> ದಿನಾಂಕ <u><b>'.$proceedingDate.'</b></u> ರಂತೆ ಭೂಸ್ವಾಧೀನ 
ಅಂತಿಮ ಅಧಿಸೂಚನೆ ಹೊರಡಿಸಿದೆ. 


<p>

ಸರ್ಕಾರದ ಆದೇಶ ಸಂಖ್ಯೆ: ನಅಇ 63 ಬಿಎಂಆರ್‌ 2026 (ಇ) ದಿನಾಂಕ:07.05.2026 ರನ್ವಯ ಭೂಸ್ವಾಧೀನಗೊಂಡ ಜಮೀನಿಗೆ ಪ್ರತಿ
ಎಕರೆಗೆ ನಗದು ಪರಿಹಾರ ಅಥವಾ 9693 ಚದರ ಅಡಿ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ವಸತಿ ನಿವೇಶನ 
ಅಥವಾ ತತ್ಸಮಾನ ಸರ್ಕಾರದಿಂದ ಅನುಮೋದಿಸಲ್ಪಡುವಷ್ಟು ವಿಸ್ತೀರ್ಣದ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ವಾಣಿಜ್ಯ 
ನಿವೇಶನಗಳನ್ನು ಭೂಸ್ವಾಧೀನಕ್ಕೆ ಪರಿಹಾರವಾಗಿ ಆಯ್ಕೆ ಮಾಡಿಕೊಳ್ಳಲು ಅವಕಾಶ ಕಲ್ಪಿಸಲಾಗಿರುತ್ತದೆ.

</p>

<p>

ಸರ್ಕಾರದ ಆದೇಶಗಳನುಸಾರ, ತಮ್ಮ ಆಯ್ಕೆಯ ಮೇರೆಗೆ ಒಪ್ಪಂದದ 
ಐತೀರ್ಪು ಸಂಖ್ಯೆ: <b><u>'.$awardFileNo.'</u></b> ದಿನಾಂಕ: <b><u>'.$awardDate.'</u></b> ರನ್ವಯ 
ಕೋಷ್ಟಕದಲ್ಲಿ ನಮೂದಿಸಿರುವ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ನಿವೇಶನಗಳನ್ನು ಭೂಪರಿಹಾರವಾಗಿ 
ಹಂಚಿಕೆ ಮಾಡಲಾಗುವುದು ಎಂದು ದೃಢೀಕರಿಸಿದೆ

</p>
<table class="border-table">

<tr>

<th >
ಕ್ರ.ಸಂ
</th>

<th >
ಗ್ರಾಮ
</th>

<th >
ಸರ್ವೆ ನಂ
</th>

<th >
ಭೂಸ್ವಾಧೀನ ವಿಸ್ತೀರ್ಣ
</th>

<th>
ಕಾಲಂ 4ರ ಪೈಕಿ ನಿವೇಶನದ ಪರಿಹಾರಕ್ಕಾಗಿ ಪರಿಗಣಿಸಿದ ವಿಸ್ತೀರ್ಣ
</th>

<th>
ನಿಗದಿಪಡಿಸಿರುವ ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ ನಿವೇಶನದ ವಿಸ್ತೀರ್ಣ
</th>

</tr>

<tr>
<td> 1</td>
<td> 2</td> 
<td> 3</td>
<td> 4</td> 
<td> 5</td>
<td> 6</td>
</tr>
<tr>

<td align="center">
1
</td>

<td>
'.$village.'
</td>

<td>
'.$surveyNo.'
</td>

<td>
'.$extent.'
</td>

<td>
'.$extent.'
</td>

<td>

'.$areaSqft.' ('.$areaInWords.')  


'.$siteType.'


</td>

</tr>

</table>

<br><br><br>

<table width="100%">

<tr>

<td width="60%">

ಇವರಿಗೆ,

<br><br>

ಭೂಮಾಲೀಕರ ಹೆಸರು ಮತ್ತು ವಿಳಾಸ

<br><br>

<b>'.$ownerName.'</b>

<br>

'.nl2br($ownerAddress).'

</td>

<td align="right">

<br><br><br><br>

ವಿಶೇಷ ಭೂಸ್ವಾಧೀನಾಧಿಕಾರಿಗಳು

<br>

ಗ್ರೇಟರ್ ಬೆಂಗಳೂರು ಸಮಗ್ರ

ಉಪನಗರ ಯೋಜನೆ

<br>

ರಾಮನಗರ,

ಬೆಂಗಳೂರು ದಕ್ಷಿಣ ಜಿಲ್ಲೆ

</td>

</tr>

</table>

<br><br>

<div class="small">

ವಿ.ಸೂ :

ಪ್ರಾಧಿಕಾರದಿಂದ ಅಭಿವೃದ್ಧಿಪಡಿಸಿರುವ

ನಿವೇಶನಗಳನ್ನು ಹಂಚಿಕೆ ಮಾಡುವ ಸಂದರ್ಭದಲ್ಲಿ

ಭೂಮಾಲೀಕರು ಈ ದೃಢೀಕರಣ ಪತ್ರವನ್ನು

ಕಡ್ಡಾಯವಾಗಿ ಹಾಜರುಪಡಿಸಲು ಸೂಚಿಸಿದೆ.

</div>

';

return $html;

}

/*
|--------------------------------------------------------------------------
| Generate Both Copies
|--------------------------------------------------------------------------
*/

$html='';

$html .= buildCertificateCopy(
'ಭೂಮಾಲೀಕರ ಪ್ರತಿ',
$certificateNo,
$certificateRefNo,
$certificateDate,
$district,
$taluk,
$hobli,
$village,
$awardFileNo,
$awardDate,
$proceedingDate,
$surveyNo,
$extent,
$areaSqft,
$areaInWords,
$ownerName,
$ownerAddress,
$siteType,
$logoPath,
$qrFile, $notification_no
);

$html .= '<pagebreak />';

$html .= buildCertificateCopy(
'ಜಿಬಿಡಿಎ ಪ್ರತಿ',
$certificateNo,
$certificateRefNo,
$certificateDate,
$district,
$taluk,
$hobli,
$village,
$awardFileNo,
$awardDate,
$proceedingDate,
$surveyNo,
$extent,
$areaSqft,
$areaInWords,
$ownerName,
$ownerAddress,
$siteType,
$logoPath,
$qrFile, $notification_no
);

/*
|--------------------------------------------------------------------------
| PDF Generate
|--------------------------------------------------------------------------
*/

$pdfFile=
$pdfDir.
$fileCertificateNo.
'.pdf';

$mpdf=new Mpdf([
'mode'=>'utf-8',
'format'=>'A4',
'orientation'=>'P',
'default_font'=>'freeserif'
]);

$mpdf->autoScriptToLang=true;
$mpdf->autoLangToFont=true;

$mpdf->WriteHTML($html);

$mpdf->Output(
$pdfFile,
'F'
);

$dbPdfPath=
'uploads/pdf/'.
$fileCertificateNo.
'.pdf';

/*
|--------------------------------------------------------------------------
| Update Master Certificate
|--------------------------------------------------------------------------
*/

$stmt=$conn->prepare("
UPDATE certificates
SET
pdf_file=?,
qr_code=?,
certificate_html=?,
last_modified_by=?,
updated_at=NOW()
WHERE certificate_id=?
");

$stmt->bind_param(
"sssii",
$dbPdfPath,
$dbQrPath,
$html,
$_SESSION['user_id'],
$certificateId
);

$stmt->execute();

/*
|--------------------------------------------------------------------------
| History Entry
|--------------------------------------------------------------------------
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
'CREATE',
'Certificate Created',
?
)
");

$stmt->bind_param(
"issssssi",
$certificateId,
$certificateNo,
$ownerName,
$surveyNo,
$extent,
$village,
$html,
$_SESSION['user_id']
);

$stmt->execute();

/*
|--------------------------------------------------------------------------
| Open Generated PDF
|--------------------------------------------------------------------------
*/
//
  header(
  'Location: '.$dbPdfPath
 );
 

exit;

?>