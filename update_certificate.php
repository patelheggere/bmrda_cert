<?php

require 'includes/auth.php';
require 'config/db.php';
require 'vendor/autoload.php';

use Mpdf\Mpdf;
use chillerlan\QRCode\QRCode;

mysqli_set_charset($conn,'utf8mb4');

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

$certificateId=(int)($_POST['certificate_id'] ?? 0);

if($certificateId<=0)
{
    die("Invalid Certificate");
}

/*
|--------------------------------------------------------------------------
| Receive Form Values
|--------------------------------------------------------------------------
*/

$ownerName=trim($_POST['owner_name'] ?? '');
$surveyNo=trim($_POST['survey_no'] ?? '');
$extent=trim($_POST['extent'] ?? '');

$village=trim($_POST['village_name'] ?? '');
$hobli=trim($_POST['hobli'] ?? '');
$taluk=trim($_POST['taluk'] ?? '');
$district=trim($_POST['district'] ?? '');

$certificateRefNo=
trim($_POST['certificate_ref_no'] ?? '');

$awardFileNo=
trim($_POST['award_file_no'] ?? '');

$ownerAddress=
trim($_POST['owner_address'] ?? '');

$siteType=
trim($_POST['site_type'] ?? '');

$areaInWords=
trim($_POST['area_in_words'] ?? '');

$areaSqft=
(float)($_POST['area_sqft'] ?? 0);

/*
|--------------------------------------------------------------------------
| Convert Dates
|--------------------------------------------------------------------------
*/

$proceedingDate='';

if(!empty($_POST['proceeding_date']))
{
    $tmp=str_replace(
    '/',
    '-',
    trim($_POST['proceeding_date'])
    );

    $dt=DateTime::createFromFormat(
    'd-m-Y',
    $tmp
    );

    if($dt)
    {
        $proceedingDate=
        $dt->format('Y-m-d');
    }
}

$awardDate='';

if(!empty($_POST['award_date']))
{
    $tmp=str_replace(
    '/',
    '-',
    trim($_POST['award_date'])
    );

    $dt=DateTime::createFromFormat(
    'd-m-Y',
    $tmp
    );

    if($dt)
    {
        $awardDate=
        $dt->format('Y-m-d');
    }
}

/*
|--------------------------------------------------------------------------
| Get Existing Certificate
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

$old=$result->fetch_assoc();

/*
|--------------------------------------------------------------------------
| Save Current Version To History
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
'EDIT_BEFORE',
'Snapshot Before Edit',
?
)
");

$stmt->bind_param(
"issssssi",
$old['certificate_id'],
$old['certificate_no'],
$old['owner_name'],
$old['survey_no'],
$old['extent'],
$old['village_name'],
$old['certificate_html'],
$_SESSION['user_id']
);

$stmt->execute();

/*
|--------------------------------------------------------------------------
| Certificate Variables
|--------------------------------------------------------------------------
*/

$certificateNo=
$old['certificate_no'];

$versionNo=
$old['version_no']+1;

$certificateDate=
date('d-m-Y');

$fileCertificateNo=
str_replace(
'/',
'-',
$certificateNo
);

/*
|--------------------------------------------------------------------------
| Paths
|--------------------------------------------------------------------------
*/

$pdfDir=
__DIR__.'/uploads/pdf/';

$qrDir=
__DIR__.'/uploads/qr/';

if(!is_dir($pdfDir))
{
    mkdir(
    $pdfDir,
    0777,
    true
    );
}

if(!is_dir($qrDir))
{
    mkdir(
    $qrDir,
    0777,
    true
    );
}

/*
|--------------------------------------------------------------------------
| QR Code
|--------------------------------------------------------------------------
*/

$verifyUrl=
'http://206.189.129.40/gbda_certificate/verify.php?cert='.
urlencode($certificateNo);

$qrFile=
$qrDir.
$fileCertificateNo.
'.png';

(new QRCode)->render(
$verifyUrl,
$qrFile
);

$dbQrPath=
'uploads/qr/'.
$fileCertificateNo.
'.png';

/*
|--------------------------------------------------------------------------
| Logo
|--------------------------------------------------------------------------
*/

$logoPath=
__DIR__.
'/assets/images/bmrda_logo.jpg';

/*
|--------------------------------------------------------------------------
| Certificate Page Builder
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
$qrFile
)
{

$html='

<style>

body{
font-family: dejavusans;
font-size:11px;
line-height:1.5;
}

table{
border-collapse:collapse;
width:100%;
}

.border-table td,
.border-table th{
border:1px solid #000;
padding:5px;
}

.center{
text-align:center;
}

.bold{
font-weight:bold;
}

.small{
font-size:10px;
}

</style>

<div class="center bold">
'.$copyTitle.'
</div>

<br>

<table border="0">

<tr>

<td width="15%" style="border:none">

<img src="'.$logoPath.'" width="70">

</td>

<td style="border:none" align="center">

<b>ಕರ್ನಾಟಕ ಸರ್ಕಾರ</b><br>
GOVERNMENT OF KARNATAKA

<br><br>

<b>ಗ್ರೇಟರ್ ಬೆಂಗಳೂರು ಅಭಿವೃದ್ಧಿ ಪ್ರಾಧಿಕಾರ</b><br>

GREATER BENGALURU DEVELOPMENT AUTHORITY

<br>

3ನೇ ಮಹಡಿ, ಕಂದಾಯ ಭವನ,
ರಾಮನಗರ - 562159

</td>

<td width="15%" style="border:none" align="right">

<img src="'.$qrFile.'" width="70">

</td>

</tr>

</table>

<br>

<table border="0">

<tr>

<td style="border:none">

ಸಂಖ್ಯೆ :
'.$certificateRefNo.'

</td>

<td style="border:none" align="right">

ದಿನಾಂಕ :
'.$certificateDate.'

</td>

</tr>

</table>

<br>

<div class="center bold">

ದೃಢೀಕರಣ ಪತ್ರ

</div>

<br>

<p>

ಗ್ರೇಟರ್ ಬೆಂಗಳೂರು ಸಮಗ್ರ ಉಪನಗರ ಯೋಜನೆಗಾಗಿ

'.$district.' ಜಿಲ್ಲೆ,

'.$taluk.' ತಾಲ್ಲೂಕು,

'.$hobli.' ಹೋಬಳಿ,
    
'.$village.' ಗ್ರಾಮದ

ಈ ಕೆಳಕಂಡ ವಿಸ್ತೀರ್ಣದ ಜಮೀನಿಗೆ

"'.$awardFileNo.'"

ರಂತೆ ಐತೀರ್ಪು ಅನುಮೋದನೆಗೊಂಡಿದ್ದು,

ಭೂಸ್ವಾಧೀನಪಡಿಸಿಕೊಳ್ಳಲಾಗಿದೆ.

</p>

<p>

ಸರ್ಕಾರದ ಆದೇಶ ಸಂಖ್ಯೆ:
ನಅಇ 63 ಬಿಎಂಆರ್ 2026 (ಇ)

ದಿನಾಂಕ:07.05.2026 ರಂತೆ

ಕರ್ನಾಟಕ ನಗರಾಭಿವೃದ್ಧಿ
ಪ್ರಾಧಿಕಾರಗಳ
(ನಿವೇಶನಗಳ ಹಂಚಿಕೆ)
ನಿಯಮ-2009ರ ಅನುಸಾರ

ನೀವು ಅಭಿವೃದ್ಧಿಪಡಿಸಿದ
ವಸತಿ/ವಾಣಿಜ್ಯ ನಿವೇಶನಗಳನ್ನು
ಭೂಪರಿಹಾರವಾಗಿ
ಆಯ್ಕೆ ಮಾಡಿಕೊಂಡಿರುತ್ತೀರಿ.

</p>

<p>

ಅದರಂತೆ,
ಭೂಸ್ವಾಧೀನಕ್ಕೆ ಒಳಪಟ್ಟ
ಜಮೀನಿಗೆ ಐತೀರ್ಪು
ರಚಿಸಿರುವಂತೆ

ಈ ಕೆಳಕಂಡ ಕೋಷ್ಟಕದಲ್ಲಿ
ಕಾಣಿಸಿರುವಂತೆ ವಿಸ್ತೀರ್ಣದ
ನಿವೇಶನಗಳನ್ನು
ಹಂಚಿಕೆ ಮಾಡಲಾಗುವುದು.

</p>

<br>

<table width="100%">

<tr>

<td>

ಜಿಬಿಡಿಎ/
'.$awardFileNo.'
(ಭೂಸ್ವಾ)/ಐತೀರ್ಪು

</td>

<td>

ದಿನಾಂಕ :
'.$awardDate.'

</td>

</tr>

<tr>

<td>

ಜಿಬಿಡಿಎ /
'.$certificateNo.'

</td>

<td>

ದಿನಾಂಕ :
'.$awardDate.'

</td>

</tr>

<tr>

<td colspan="2">

ನಡವಳಿ ದಿನಾಂಕ :
'.$proceedingDate.'

</td>

</tr>

</table>

<br>

<div class="center bold">
ಕೋಷ್ಟಕ
</div>

<br>

<table class="border-table">

<tr>

<th width="8%">
ಕ್ರ.ಸಂ
</th>

<th width="20%">
ಗ್ರಾಮ
</th>

<th width="15%">
ಸರ್ವೆ ನಂ
</th>

<th width="15%">
ವಿಸ್ತೀರ್ಣ
</th>

<th>
ನಿಗದಿಪಡಿಸಿರುವ ಅಭಿವೃದ್ಧಿಪಡಿಸಿರುವ
ನಿವೇಶನದ ವಿಸ್ತೀರ್ಣ
</th>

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

'.$areaSqft.'
 ಚದರ ಅಡಿ

<br><br>

('.$areaInWords.')

<br><br>

'.$siteType.'

 ನಿವೇಶನ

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

<br><br><br>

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

ಪ್ರಾಧಿಕಾರದಿಂದ
ಅಭಿವೃದ್ಧಿಪಡಿಸಿರುವ
ನಿವೇಶನಗಳನ್ನು
ಹಂಚಿಕೆ ಮಾಡುವ ಸಂದರ್ಭದಲ್ಲಿ

ಭೂಮಾಲೀಕರು ಈ
ದೃಢೀಕರಣ ಪತ್ರವನ್ನು

ಕಡ್ಡಾಯವಾಗಿ
ಹಾಜರುಪಡಿಸಲು ಸೂಚಿಸಿದೆ.

</div>

';

return $html;

}

/*
|--------------------------------------------------------------------------
| Generate Both Pages
|--------------------------------------------------------------------------
*/

$html='';

$html.=buildCertificateCopy(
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
$qrFile
);

$html.='<pagebreak />';

$html.=buildCertificateCopy(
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
$qrFile
);
/*
|--------------------------------------------------------------------------
| Generate PDF
|--------------------------------------------------------------------------
*/

$pdfFile=
$pdfDir.
$fileCertificateNo.
'_V'.
$versionNo.
'.pdf';

$mpdf=new Mpdf([
'mode'=>'utf-8',
'format'=>'A4',
'orientation'=>'P',
'default_font'=>'dejavusans'
]);

$mpdf->autoScriptToLang=true;
$mpdf->autoLangToFont=true;

$mpdf->SetTitle(
$certificateNo
);

$mpdf->WriteHTML(
$html
);

$mpdf->Output(
$pdfFile,
'F'
);

$dbPdfPath=
'uploads/pdf/'.
$fileCertificateNo.
'_V'.
$versionNo.
'.pdf';

/*
|--------------------------------------------------------------------------
| Update Master Certificate
|--------------------------------------------------------------------------
*/

$stmt=$conn->prepare("
UPDATE certificates
SET

owner_name=?,
survey_no=?,
extent=?,

village_name=?,
hobli=?,
taluk=?,
district=?,

certificate_ref_no=?,

award_file_no=?,
award_date=?,

proceeding_date=?,

area_sqft=?,
area_in_words=?,

owner_address=?,
site_type=?,

certificate_html=?,

pdf_file=?,
qr_code=?,

version_no=?,

last_modified_by=?,

updated_at=NOW()

WHERE certificate_id=?

");

$stmt->bind_param(

"sssssssssssdsssssssii",

$ownerName,
$surveyNo,
$extent,

$village,
$hobli,
$taluk,
$district,

$certificateRefNo,

$awardFileNo,
$awardDate,

$proceedingDate,

$areaSqft,
$areaInWords,

$ownerAddress,
$siteType,

$html,

$dbPdfPath,
$dbQrPath,

$versionNo,

$_SESSION['user_id'],

$certificateId

);

$stmt->execute();

/*
|--------------------------------------------------------------------------
| History Entry After Update
|--------------------------------------------------------------------------
*/

$remarks=
'Certificate Updated Version '.
$versionNo;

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
'EDIT_AFTER',
?,
?
)
");

$stmt->bind_param(

"isssssssi",

$certificateId,
$certificateNo,
$ownerName,
$surveyNo,
$extent,
$village,
$html,
$remarks,
$_SESSION['user_id']

);

$stmt->execute();

/*
|--------------------------------------------------------------------------
| Success Message
|--------------------------------------------------------------------------
*/

$_SESSION['success']=
'Certificate Updated Successfully';

/*
|--------------------------------------------------------------------------
| Redirect To Search Page
|--------------------------------------------------------------------------
*/

header(
"Location: search_certificates.php?updated=1"
);

exit;

?>

