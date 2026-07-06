<?php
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
(ಚ.ಅ)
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
    if ($siteType == 'Residential') {
    $siteText = $sqft.' ವಸತಿ ನಿವೇಶನ';
} elseif ($siteType == 'Commercial') {
    $siteText = $sqft.' ಅಳತೆಗೆ ಸರ್ಕಾರ ನಿರ್ಧರಿಸಿದ ಪ್ರಮಾಣದಲ್ಲಿ ತತ್ಸಮಾನ ವಾಣಿಜ್ಯ ನಿವೇಶನ';
} elseif ($siteType == 'Residential & Commercial') {
    $siteText = $sqft. ' ವಸತಿ ನಿವೇಶನ ಅಥವಾ ಸರ್ಕಾರ ನಿರ್ಧರಿಸಿದ ಪ್ರಮಾಣದಲ್ಲಿ ತತ್ಸಮಾನ ವಾಣಿಜ್ಯ ನಿವೇಶನ';
} else {
    $siteText = '';
}


    $html .= '

    <tr>

        <td align="center">'.$sl.'</td>

        <td align="center">'.$village.'</td>

        <td align="center">'.$surveyNo.'</td>

        <td align="center">'.$extent.'</td>

<td align="center">'.$developedExtent.'</td>

       <td align="right">
    ' . ($sqft <= 0 ? '.-.' : $siteText) . ' 
</td>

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

       
            '.$totalSqft.' ಚ.ಅ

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
