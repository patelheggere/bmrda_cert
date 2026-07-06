<?php
require 'includes/auth.php';
?>
<!DOCTYPE html>
<html>

    <head>

        <meta charset="utf-8">

        <title>

            GBDA Certificate Generation

        </title>

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1">

        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet">

        <script
            src="https://code.jquery.com/jquery-3.7.1.min.js">
        </script>
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <style>

            body{

                background:#f5f7fb;

            }

            .card{

                border-radius:10px;

            }

            .step{

                display:none;

            }

            .step.active{

                display:block;

            }

            .progress{

                height:18px;

            }

            .progress-bar{

                font-weight:bold;

            }

            .table td{

                vertical-align:middle;

            }

            .required{

                color:red;

            }

            .previewPhoto{

                width:150px;

                height:180px;

                border:1px solid #ccc;

                object-fit:cover;

                display:none;

            }

        </style>

    </head>

    <body>

        <nav class="navbar navbar-dark bg-primary">

            <div class="container-fluid">

                <span class="navbar-brand">

                    GBDA Certificate Management System

                </span>

                <div>

                    <span class="text-white">

<?= htmlspecialchars($_SESSION['full_name']) ?>

                    </span>

                    <a
                        href="dashboard.php"
                        class="btn btn-warning btn-sm ms-3">

                        Dashboard

                    </a>

                    <a
                        href="logout.php"
                        class="btn btn-danger btn-sm">

                        Logout

                    </a>

                </div>

            </div>

        </nav>

        <div class="container mt-4">
            <div
                id="loadingOverlay"
                style="
                display:none;
                position:fixed;
                left:0;
                top:0;
                width:100%;
                height:100%;
                background:rgba(255,255,255,.8);
                z-index:9999;">

                <div
                    class="d-flex
                    justify-content-center
                    align-items-center
                    h-100">

                    <div class="text-center">

                        <div
                            class="spinner-border
                            text-primary"
                            style="width:5rem;height:5rem;">
                        </div>

                        <h3 class="mt-4">

                            Generating Certificate...

                        </h3>

                    </div>

                </div>

            </div>
            <div class="card shadow">

                <div class="card-header bg-success text-white">

                    <h4 class="mb-0">

                        Generate Certificate

                    </h4>

                </div>

                <div class="card-body">

                    <div class="progress mb-4">

                        <div
                            class="progress-bar"

                            id="wizardProgress"

                            style="width:25%">

                            Step 1 of 4

                        </div>

                    </div>

                    <form

                        id="certificateForm"

                        method="post"

                        action="certificate_preview.php"

                        enctype="multipart/form-data">
                        <!-- STEP 1 -->

                        <div class="step active" id="step1">

                            <div class="card">

                                <div class="card-header bg-primary text-white">

                                    <h5 class="mb-0">

                                        Step 1 : Owner & Survey Selection

                                    </h5>

                                </div>

                                <div class="card-body">

                                    <div class="row">

                                        <div class="col-md-6">

                                            <label class="form-label">

                                                Village
                                                <span class="required">*</span>

                                            </label>

                                            <select

                                                id="village"

                                                class="form-select"

                                                required>

                                                <option value="">

                                                    Select Village

                                                </option>

                                            </select>

                                        </div>

                                        <div class="col-md-6">

                                            <label class="form-label">

                                                Owner

                                                <span class="required">*</span>

                                            </label>

                                            <select

                                                id="owner"

                                                class="form-select"

                                                disabled

                                                required>

                                                <option value="">

                                                    Select Owner

                                                </option>

                                            </select>

                                        </div>
                                        <div class="form-check mt-2">
    <input
        class="form-check-input"
        type="checkbox"
        id="allowNameVariation">

    <label class="form-check-label" for="allowNameVariation">
        Include Similar Owner Names (Spelling Variation)
    </label>
</div>

                                    </div>

                                    <hr>

                                      <div class="col-md-6 mb-3">
    <label for="aadhar" class="form-label">
        Aadhaar Number <span class="text-danger">*</span>
    </label>

    <input
        type="text"
        id="aadhar"
        name="aadhar"
        class="form-control"
        placeholder="Enter 12-digit Aadhaar Number"
        maxlength="12"
        inputmode="numeric"
        oninput="this.value = this.value.replace(/\D/g, '').slice(0,12);"
        required>

    <small class="text-muted">
        Enter your 12-digit Aadhaar number.
    </small>
</div>
                                    
                                    <div class="row">

                                        <div class="col-md-12">

                                            <label>

                                                Search Survey No

                                            </label>

                                            <input

                                                type="text"

                                                id="surveySearch"

                                                class="form-control"

                                                placeholder="Type Survey Number">

                                        </div>

                                    </div>
                                    
                                  

                                    <br>

                                    <div class="table-responsive">

                                        <table

                                            class="table table-bordered table-striped"

                                            id="surveyTable">

                                            <thead class="table-success">

                                                <tr>

                                                    <th width="50">

                                                        <input

                                                            type="checkbox"

                                                            id="selectAllSurvey">

                                                    </th>

                                                    <th>

                                                        Survey No

                                                    </th>

                                                    <th>

                                                        Extent

                                                    </th>

                                                    <th>

                                                        Village

                                                    </th>

                                                    <th>

                                                        Khata No

                                                    </th>

                                                    <th>

                                                        Owner

                                                    </th>

                                                </tr>

                                            </thead>

                                            <tbody

                                                id="surveyTableBody">

                                                <tr>

                                                    <td

                                                        colspan="6"

                                                        class="text-center">

                                                        Select Owner

                                                    </td>

                                                </tr>

                                            </tbody>

                                        </table>

                                    </div>

                                    <hr>

                                    <div class="row">

                                        <div class="col-md-3">

                                            <label>

                                                Village

                                            </label>

                                            <input

                                                type="text"

                                                id="village_name"

                                                name="village_name"

                                                class="form-control"

                                                readonly>

                                        </div>

                                        <div class="col-md-3">

                                            <label>

                                                Hobli

                                            </label>

                                            <input

                                                type="text"

                                                id="hobli"

                                                name="hobli"

                                                class="form-control"

                                                readonly>

                                        </div>

                                        <div class="col-md-3">

                                            <label>

                                                Taluk

                                            </label>

                                            <input

                                                type="text"

                                                id="taluk"

                                                name="taluk"

                                                class="form-control"

                                                readonly>

                                        </div>

                                        <div class="col-md-3">

                                            <label>

                                                District

                                            </label>

                                            <input

                                                type="text"

                                                id="district"

                                                name="district"

                                                class="form-control"

                                                readonly>

                                        </div>

                                    </div>

                                    <hr>

                                    <div class="alert alert-info">

                                        <b>

                                            Selected Survey Count :

                                        </b>

                                        <span id="selectedSurveyCount">

                                            0

                                        </span>

                                        &nbsp;&nbsp;&nbsp;

                                        <b>

                                            Selected Total Extent :

                                        </b>

                                        <span id="selectedTotalExtent">

                                            0:00:00

                                        </span>

                                    </div>

                                    <input

                                        type="hidden"

                                        id="selectedSurveyJson"

                                        name="selectedSurveyJson">

                                </div>

                            </div>

                        </div>

                        <!-- STEP 2 -->

                        <div class="step" id="step2">

                            <div class="card">

                                <div class="card-header bg-success text-white">

                                    <h5>

                                        Step 2 : Compensation Details

                                    </h5>

                                </div>

                                <div class="card-body">

                                    <div class="alert alert-warning">

                                        <b>Instructions</b>

                                        <ul class="mb-0">

                                            <li>Land below <b>5 Guntas</b> is eligible only for Cash Compensation.</li>

                                            <li>Cash + Developed Area must always equal Total Extent.</li>

                                            <li>Developed Area is calculated automatically.</li>

                                        </ul>

                                    </div>

                                    <div class="table-responsive">

                                        <table class="table table-bordered" id="compensationTable">

                                            <thead class="table-success">

                                                <tr>

                                                    <th>Survey No</th>

                                                    <th>Total Extent</th>

                                                    <th width="320">

                                                        Cash Compensation

                                                    </th>

                                                    <th width="320">

                                                        Developed Area

                                                    </th>

                                                    <th>Status</th>

                                                </tr>

                                            </thead>

                                            <tbody>

                                                <tr>

                                                    <td colspan="5" class="text-center">

                                                        Please complete Step 1

                                                    </td>

                                                </tr>

                                            </tbody>

                                            <tfoot>

                                                <tr class="table-warning">

                                                    <th>

                                                        TOTAL

                                                    </th>

                                                    <th id="grandTotalExtent">

                                                        0:00:00

                                                    </th>

                                                    <th id="grandCashExtent">

                                                        0:00:00

                                                    </th>

                                                    <th id="grandDevelopedExtent">

                                                        0:00:00

                                                    </th>

                                                    <th></th>

                                                </tr>

                                            </tfoot>

                                        </table>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- STEP 3 -->

                        <div class="step" id="step3">

                            <div class="card">

                                <div class="card-header bg-primary text-white">

                                    <h5 class="mb-0">

                                        Step 3 : Certificate Details

                                    </h5>

                                </div>

                                <div class="card-body">

                                    <div class="row">

                                        <div class="col-md-3">

                                            <label class="form-label">

                                                Notification Date

                                                <span class="required">*</span>

                                            </label>

                                            <input
                                                type="date"
                                                name="proceeding_date"
                                                id="proceeding_date"
                                                class="form-control"
                                                required>

                                        </div>

                                        <div class="col-md-3">

                                            <label class="form-label">

                                                Notification No

                                                <span class="required">*</span>

                                            </label>

                                            <input
                                                type="text"
                                                name="notification_no"
                                                id="notification_no"
                                                class="form-control"
                                                required>

                                        </div>

                                        <div class="col-md-3">

                                            <label class="form-label">

                                                Award File No

                                                <span class="required">*</span>

                                            </label>

                                            <input
                                                type="text"
                                                name="award_file_no"
                                                id="award_file_no"
                                                class="form-control"
                                                required>

                                        </div>

                                        <div class="col-md-3">

                                            <label class="form-label">

                                                Award Date

                                                <span class="required">*</span>

                                            </label>

                                            <input
                                                type="date"
                                                name="award_date"
                                                id="award_date"
                                                class="form-control"
                                                required>

                                        </div>

                                    </div>

                                    <br>
                                    

                                    <div class="row">
                                        <div class="col-md-3">

    <label class="form-label">

        Site Type

        <span class="required">*</span>

    </label>

    <select
        name="site_type"
        id="site_type"
        class="form-control"
        required>

        <option value="Residential" selected>
            Residential
        </option>
<!--
        <option value="Commercial">
            Commercial
        </option>
-->
        
         <option value="Residential & Commercial">
             Residential + Commercial</option>

    </select>

</div>

                                        <div class="col-md-3">

                                            <label>

                                                Area (Sq.Ft)

                                            </label>

                                            <input
                                                name="area_sqft"
                                                id="area_sqft" 
                                                class="form-control" >

                                        </div>
                                        
                                        <br>

<div class="row" id="commercialRow" style="display:none;">

    <div class="col-md-12">

        <label>

            Commercial Site Details

        </label>

        <textarea
            name="commercial_details"
            id="commercial_details"
            class="form-control"
            rows="3"
            readonly
            style="display:none;"
           >As pe r the government rules</textarea>

    </div>
</div>

                                        

                                        <div class="col-md-3">

                                            <label>

                                                Village

                                            </label>

                                            <input
                                                type="text"
                                                name="village_name"
                                                id="village_display"
                                                class="form-control"
                                                readonly>

                                        </div>

                                        <div class="col-md-3">

                                            <label>

                                                Hobli

                                            </label>

                                            <input
                                                type="text"
                                                name="hobli"
                                                id="hobli_display"
                                                class="form-control"
                                                readonly>

                                        </div>

                                        <div class="col-md-3">

                                            <label>

                                                Taluk

                                            </label>

                                            <input
                                                type="text"
                                                name="taluk"
                                                id="taluk_display"
                                                class="form-control"
                                                readonly>

                                        </div>

                                    </div>

                                    <br>

                                    <div class="row">

                                        <div class="col-md-3">

                                            <label>

                                                District

                                            </label>

                                            <input
                                                type="text"
                                                name="district"
                                                id="district_display"
                                                class="form-control"
                                                readonly>

                                        </div>

                                        <div class="col-md-9">

                                            <label>

                                                Remarks

                                            </label>

                                            <textarea
                                                class="form-control"
                                                rows="3"
                                                name="remarks"
                                                id="remarks"></textarea>

                                        </div>

                                    </div>

                                    <hr>

                                    <div class="alert alert-success">

                                        <h5>

                                            Certificate Summary

                                        </h5>

                                        <table class="table table-bordered">

                                            <tr>

                                                <th width="30%">

                                                    Selected Surveys

                                                </th>

                                                <td id="summarySurveyCount">

                                                    0

                                                </td>

                                            </tr>

                                            <tr>

                                                <th>

                                                    Total Extent

                                                </th>

                                                <td id="summaryTotalExtent">

                                                    0:00:00

                                                </td>

                                            </tr>

                                            <tr>

                                                <th>

                                                    Cash Compensation

                                                </th>

                                                <td id="summaryCashExtent">

                                                    0:00:00

                                                </td>

                                            </tr>

                                            <tr>

                                                <th>

                                                    Developed Area

                                                </th>

                                                <td id="summaryDevelopedExtent">

                                                    0:00:00

                                                </td>

                                            </tr>

                                        </table>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- STEP 4 -->

                        <div class="step" id="step4">

                            <div class="card">

                                <div class="card-header bg-success text-white">

                                    <h5 class="mb-0">

                                        Step 4 : Photo Upload & Final Preview

                                    </h5>

                                </div>

                                <div class="card-body">

                                    <div class="row">

                                        <div class="col-md-6">

                                            <h5>Passport Size Photo</h5>

                                            <div class="mb-3">

                                                <label class="form-label">

                                                    Upload Photo

                                                </label>

                                                <input
                                                    type="file"
                                                    id="passportPhoto"
                                                    name="passport_photo"
                                                    class="form-control"
                                                    accept="image/*">

                                            </div>

                                            <div class="mb-3">

                                                <button
                                                    type="button"
                                                    class="btn btn-primary"
                                                    id="startCamera">

                                                    Start Camera

                                                </button>

                                                <button
                                                    type="button"
                                                    class="btn btn-danger"
                                                    id="stopCamera">

                                                    Stop Camera

                                                </button>

                                                <button
                                                    type="button"
                                                    class="btn btn-success"
                                                    id="capturePhoto">

                                                    Capture

                                                </button>

                                            </div>

                                            <video

                                                id="camera"

                                                width="350"

                                                height="260"

                                                autoplay

                                                style="display:none;border:1px solid #ccc;">

                                            </video>

                                            <canvas

                                                id="canvas"

                                                width="350"

                                                height="260"

                                                style="display:none;">

                                            </canvas>

                                        </div>

                                        <div class="col-md-6">

                                            <h5>

                                                Photo Preview

                                            </h5>

                                            <img

                                                id="photoPreview"

                                                class="previewPhoto"

                                                src=""

                                                style="display:block;width:180px;height:220px;border:1px solid #ccc;">

                                            <input

                                                type="hidden"

                                                id="capturedImage"

                                                name="captured_image">

                                            <hr>

                                            <h5>

                                                Final Review

                                            </h5>

                                            <table class="table table-bordered">

                                                <tr>

                                                    <th>

                                                        Owner

                                                    </th>

                                                    <td id="reviewOwner">

                                                    </td>

                                                </tr>

                                                <tr>

                                                    <th>

                                                        Village

                                                    </th>

                                                    <td id="reviewVillage">

                                                    </td>

                                                </tr>

                                                <tr>

                                                    <th>

                                                        Survey Count

                                                    </th>

                                                    <td id="reviewSurveyCount">

                                                    </td>

                                                </tr>

                                                <tr>

                                                    <th>

                                                        Total Extent

                                                    </th>

                                                    <td id="reviewTotal">

                                                    </td>

                                                </tr>

                                                <tr>

                                                    <th>

                                                        Cash Compensation

                                                    </th>

                                                    <td id="reviewCash">

                                                    </td>

                                                </tr>

                                                <tr>

                                                    <th>

                                                        Developed Area

                                                    </th>

                                                    <td id="reviewDeveloped">

                                                    </td>

                                                </tr>

                                            </table>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>
                        <hr>

                        <div class="row">

                            <div class="col-md-6">

                                <button

                                    type="button"

                                    id="previousBtn"

                                    class="btn btn-secondary"

                                    style="display:none;">

                                    Previous

                                </button>

                            </div>

                            <div

                                class="col-md-6 text-end">

                                <button

                                    type="button"

                                    id="nextBtn"

                                    class="btn btn-primary">

                                    Next

                                </button>

                                <button

                                    type="submit"

                                    id="submitBtn"

                                    class="btn btn-success"

                                    style="display:none;">

                                    Preview Certificate

                                </button>

                            </div>

                        </div>

                        <input
                            type="hidden"
                            name="cash_extent_total"
                            id="cash_extent_total">

                        <input
                            type="hidden"
                            name="developed_extent_total"
                            id="developed_extent_total">

                        <input
                            type="hidden"
                            name="total_extent"
                            id="total_extent">

                        <input type="hidden" name="compensation_json" id="compensation_json">

                        <input type="hidden" name="owner_name" id="hiddenOwnerName">

                        <input type="hidden" name="survey_no" id="hiddenSurveyNos">

                        <input type="hidden" name="total_extent" id="hiddenTotalExtent">


                    </form>

                </div>

            </div>

        </div>

        <script>

            let currentStep = 1;
            let ownerData = [];

            let surveyData = [];

            let selectedSurveys = [];

            let selectedVillage = null;
            $(document).ready(function () {

    $("#owner").select2({
        placeholder: "Search Owner Name",
        allowClear: true,
        width: '100%'
    });

});
            $('#aadhar').on('input', function () {
    this.value = this.value.replace(/\D/g, '').substring(0, 12);
});

            $(document).ready(function () {

                loadVillages();

            });

            $("#surveySearch").on("keyup", function () {

                let value = $(this).val().toLowerCase();

                $("#surveyTableBody tr").filter(function () {

                    $(this).toggle(
                            $(this).text().toLowerCase().indexOf(value) > -1

                            );

                });

            });
            $(document).on("change", "#selectAllSurvey", function () {

                $(".surveyCheck")

                        .prop(
                                "checked",
                                $(this).is(":checked")

                                )

                        .trigger("change");

            });

            $(document).on("change", ".surveyCheck", function () {

                selectedSurveys = [];

                let totalAnnas = 0;

                $(".surveyCheck:checked").each(function () {

                    let index = $(this).data("index");

                    selectedSurveys.push(
                            surveyData[index]

                            );

                    totalAnnas += extentToAnnas(
                            surveyData[index].total_acquired_ag_non_ag

                            );

                });

                $("#selectedSurveyCount").html(
                        selectedSurveys.length

                        );

                $("#selectedTotalExtent").html(
                        annasToExtent(totalAnnas)

                        );

                $("#selectedSurveyJson").val(
                        JSON.stringify(selectedSurveys)

                        );

            });

        // step 2
            function createExtentControl(prefix, rowNo)
            {

                return `

        <div class="row g-1">

        <div class="col-4">

        <input

        type="number"

        min="0"

        class="form-control acre"

        data-prefix="${prefix}"

        data-row="${rowNo}"

        placeholder="A">

        </div>

        <div class="col-4">

        <input

        type="number"

        min="0"

        max="39"

        class="form-control gunta"

        data-prefix="${prefix}"

        data-row="${rowNo}"

        placeholder="G">

        </div>

        <div class="col-4">

        <input

        type="number"

        min="0"

        max="15"

        class="form-control anna"

        data-prefix="${prefix}"

        data-row="${rowNo}"

        placeholder="An">

        </div>

        </div>

        `;

            }

            function loadCompensationTable()
            {

                let html = "";

                let total = 0;

                selectedSurveys.forEach(function (row, index) {

                    let extent = row.total_acquired_ag_non_ag;

                    let annas = extentToAnnas(extent);

                    total += annas;

                    let cashOnly = (annas < 80);

                    html += `

        <tr>

        <td>

        ${row.survey_no}

        </td>

        <td>

        ${extent}

        </td>

        <td>

        ${createExtentControl("cash", index)}

        </td>

        <td>

        ${createExtentControl("developed", index)}

        </td>

        <td>

        ${cashOnly

                            ? '<span class="badge bg-danger">Cash Only</span>'

                            : '<span class="badge bg-success">Eligible</span>'}

        </td>

        </tr>

        `;

                });

                $("#compensationTable tbody").html(html);

                $("#grandTotalExtent").html(
                        annasToExtent(total)

                        );

                initializeCompensation();

            }
            function initializeCompensation()
            {

                selectedSurveys.forEach(function (row, index) {

                    let total = row.total_acquired_ag_non_ag;

                    let annas = extentToAnnas(total);

                    let acre = Math.floor(annas / 640);

                    annas %= 640;

                    let gunta = Math.floor(annas / 16);

                    let anna = annas % 16;

                    if (extentToAnnas(total) < 80)
                    {

                        setExtent(
                                "cash",
                                index,
                                acre,
                                gunta,
                                anna

                                );

                        setExtent(
                                "developed",
                                index,
                                0,
                                0,
                                0

                                );

                        disableDeveloped(index);

                    } else
                    {

                        setExtent(
                                "cash",
                                index,
                                0,
                                0,
                                0

                                );

                        setExtent(
                                "developed",
                                index,
                                acre,
                                gunta,
                                anna

                                );

                    }

                });

                calculateGrandTotals();

            }

            function calculateGrandTotals()
            {

                let totalCash = 0;
                let totalDeveloped = 0;
                let totalExtent = 0;

                selectedSurveys.forEach(function (row, index) {

                    totalExtent += extentToAnnas(
                            row.total_acquired_ag_non_ag
                            );

                    totalCash += extentToAnnas(
                            getExtent("cash", index)
                            );

                    totalDeveloped += extentToAnnas(
                            getExtent("developed", index)
                            );

                });

                $("#grandTotalExtent").html(
                        annasToExtent(totalExtent)
                        );

                $("#grandCashExtent").html(
                        annasToExtent(totalCash)
                        );

                $("#grandDevelopedExtent").html(
                        annasToExtent(totalDeveloped)
                        );
                calculateDevelopedSqft();

            }
            $(document).on("keyup change", ".acre,.gunta,.anna", function () {

                let row = $(this).data("row");

                let prefix = $(this).data("prefix");

                let total = extentToAnnas(
                        selectedSurveys[row].total_acquired_ag_non_ag
                        );

                if (prefix == "cash")
                {

                    let cash = extentToAnnas(
                            getExtent("cash", row)
                            );

                    if (cash > total)
                    {
                        alert("Cash Compensation cannot exceed Total Extent");
                        return;
                    }

                    let developed = total - cash;

                    setExtentByAnnas(
                            "developed",
                            row,
                            developed
                            );

                } else
                {

                    let developed = extentToAnnas(
                            getExtent("developed", row)
                            );

                    if (developed > total)
                    {
                        alert("Developed Area cannot exceed Total Extent");
                        return;
                    }

                    let cash = total - developed;

                    setExtentByAnnas(
                            "cash",
                            row,
                            cash
                            );
// Show Site Type only if Developed Area compensation is possible
    console.log($("#site_type").val());

if(totalExtentAnnas >= 40) // 5 Guntas = 40 Annas
{

    $("#siteTypeDiv").show();
    console.log($("#site_type").val());
    if($("#site_type").val()==="Residential")
    {
        console.log("residential");
        var sqft=(developedTotalAnnas/640)*9693;

        $("#area_sqft").val(sqft.toFixed(2));

        $("#commercialRow").hide();
        $("#commercial_details").hide();
        
    }
    else  if($("#site_type").val()==="Commercial")
    {
        console.log("commer");
         $("#commercialRow").show();
            $("#commercial_details").show();
        $("#area_sqft")
            .prop("readonly",false)
            .val(sqft.toFixed(2));
     }
    else
    {
        console.log("asfdsdgf");
        $("#commercialRow").show();
                  $("#commercial_details").show();
          $("#area_sqft")
            .prop("readonly",false).val(sqft.toFixed(2))
            .focus();
    }
}
else
{
    $("#siteTypeDiv").hide();

    $("#commercialRow").hide();

    $("#site_type").val("Residential");

    $("#commercial_details").val("");

    $("#area_sqft").val(sqft.toFixed(2));

}

                }

                calculateGrandTotals();

            });
            function setExtentByAnnas(prefix, row, totalAnnas)
            {

                let acre = Math.floor(totalAnnas / 640);

                totalAnnas %= 640;

                let gunta = Math.floor(totalAnnas / 16);

                let anna = totalAnnas % 16;

                setExtent(
                        prefix,
                        row,
                        acre,
                        gunta,
                        anna
                        );

            }

            function calculateDevelopedSqft()
            {

                let totalAcres = 0;

                selectedSurveys.forEach(function (row, index) {

                    let developed = getExtent("developed", index);

                    let extent = developed.replace(/\./g, ":");

                    let arr = extent.split(":");

                    let acre = parseInt(arr[0]) || 0;
                    let gunta = parseInt(arr[1]) || 0;
                    let anna = parseInt(arr[2]) || 0;

                    totalAcres +=
                            acre +
                            (gunta / 40) +
                            (anna / 640);

                });

                let sqft = totalAcres * 9693;

                $("#area_sqft").val(
                        sqft.toFixed(2)
                        );

            }

            function setExtent(prefix, row, acre, gunta, anna)
            {

                $(`.${'acre'}[data-prefix=${prefix}][data-row=${row}]`).val(acre);

                $(`.${'gunta'}[data-prefix=${prefix}][data-row=${row}]`).val(gunta);

                $(`.${'anna'}[data-prefix=${prefix}][data-row=${row}]`).val(anna);

            }
            function disableDeveloped(row)
            {

                $(`[data-prefix=developed][data-row=${row}]`)

                        .prop("disabled", true);

            }

            $("#nextBtn").click(function () {

                // STEP 1 -> STEP 2
                if (currentStep == 1)
                { var aadhar = $("#aadhar").val().trim();

        if (aadhar === "") {
            alert("Please enter the Aadhaar Number.");
            $("#aadhar").focus();
            return;
        }

        if (aadhar.length !== 12) {
            alert("Please enter a valid 12-digit Aadhaar Number.");
            $("#aadhar").focus();
            return;
        }
                    if (selectedSurveys.length == 0)
                    {
                        alert("Select at least one Survey.");
                        return;
                    }

                    loadCompensationTable();

                    $("#step1").removeClass("active");
                    $("#step2").addClass("active");

                    currentStep = 2;

                    $("#previousBtn").show();

                    $("#wizardProgress")
                            .css("width", "50%")
                            .text("Step 2 of 4");

                    return;
                }

                // STEP 2 -> STEP 3
                if (currentStep == 2)
                {

                    updateCertificateSummary();

                    $("#step2").removeClass("active");
                    $("#step3").addClass("active");

                    currentStep = 3;

                    $("#wizardProgress")
                            .css("width", "75%")
                            .text("Step 3 of 4");

                    return;

                }

                // STEP 3 -> STEP 4
                if (currentStep == 3)
                {

                    updateFinalReview();

                    $("#step3").removeClass("active");

                    $("#step4").addClass("active");

                    currentStep = 4;

                    $("#nextBtn").hide();

                    $("#submitBtn").show();

                    $("#wizardProgress")

                            .css("width", "100%")

                            .text("Step 4 of 4");

                    return;

                }

            });

            $("#previousBtn").click(function () {

                if (currentStep == 2)
                {
                    $("#step2").removeClass("active");
                    $("#step1").addClass("active");

                    currentStep = 1;

                    $("#previousBtn").hide();

                    $("#wizardProgress")
                            .css("width", "25%")
                            .text("Step 1 of 4");

                    return;
                }

                if (currentStep == 3)
                {
                    $("#step3").removeClass("active");
                    $("#step2").addClass("active");

                    currentStep = 2;

                    $("#wizardProgress")
                            .css("width", "50%")
                            .text("Step 2 of 4");

                    return;
                }

                if (currentStep == 4)
                {
                    $("#step4").removeClass("active");
                    $("#step3").addClass("active");

                    currentStep = 3;

                    $("#nextBtn").show();

                    $("#submitBtn").hide();

                    $("#wizardProgress")
                            .css("width", "75%")
                            .text("Step 3 of 4");
                }

            });

            function updateCertificateSummary()
            {

                $("#summarySurveyCount").html(
                        selectedSurveys.length
                        );

                $("#summaryTotalExtent").html(
                        $("#grandTotalExtent").text()
                        );

                $("#summaryCashExtent").html(
                        $("#grandCashExtent").text()
                        );

                $("#summaryDevelopedExtent").html(
                        $("#grandDevelopedExtent").text()
                        );

                $("#total_extent").val(
                        $("#grandTotalExtent").text()
                        );

                $("#cash_extent_total").val(
                        $("#grandCashExtent").text()
                        );

                $("#developed_extent_total").val(
                        $("#grandDevelopedExtent").text()
                        );

                $("#village_display").val(
                        $("#village_name").val()
                        );

                $("#hobli_display").val(
                        $("#hobli").val()
                        );

                $("#taluk_display").val(
                        $("#taluk").val()
                        );

                $("#district_display").val(
                        $("#district").val()
                        );

            }

            let cameraStream = null;
            $("#startCamera").click(async function () {

                try {

                    cameraStream =
                            await navigator.mediaDevices.getUserMedia({

                                video: true

                            });

                    $("#camera").show();

                    document.getElementById("camera").srcObject = cameraStream;

                } catch (e) {

                    alert("Unable to access Camera");

                }

            });

            $("#stopCamera").click(function () {

                if (cameraStream) {

                    cameraStream.getTracks().forEach(function (track) {

                        track.stop();

                    });

                }

                $("#camera").hide();

            });

            $("#capturePhoto").click(function () {

                const video = document.getElementById("camera");

                const canvas = document.getElementById("canvas");

                const ctx = canvas.getContext("2d");

                ctx.drawImage(video, 0, 0, 350, 260);

                let image = canvas.toDataURL("image/png");

                $("#photoPreview").attr("src", image);

                $("#capturedImage").val(image);

            });

            $("#passportPhoto").change(function () {

                let file = this.files[0];

                if (!file)
                    return;

                let reader = new FileReader();

                reader.onload = function (e) {

                    $("#photoPreview").attr(
                            "src",
                            e.target.result

                            );

                };

                reader.readAsDataURL(file);

            });

            function updateFinalReview() {

                $("#reviewOwner").html(
                        $("#owner option:selected").text()

                        );

                $("#reviewVillage").html(
                        $("#village_name").val()

                        );

                $("#reviewSurveyCount").html(
                        selectedSurveys.length

                        );

                $("#reviewTotal").html(
                        $("#grandTotalExtent").text()

                        );

                $("#reviewCash").html(
                        $("#grandCashExtent").text()

                        );

                $("#reviewDeveloped").html(
                        $("#grandDevelopedExtent").text()

                        );

            }

            function buildCompensationJson()
            {

                let data = [];

                $("#compensationTable tbody tr").each(function () {

                    let survey = $(this).find("td:eq(0)").text().trim();

                    let total = $(this).find("td:eq(1)").text().trim();

                    let row = $(this).index();

                    let cash =
                            getExtent("cash", row);

                    let developed =
                            getExtent("developed", row);

                    data.push({

                        survey_no: survey,

                        total_extent: total,

                        cash_extent: cash,

                        developed_extent: developed

                    });

                });

                $("#compensation_json").val(

                        JSON.stringify(data)

                        );

            }
            function getExtent(prefix, row)
            {

                let acre =
                        Number(
                                $(".acre[data-prefix=" + prefix + "][data-row=" + row + "]").val()
                                );

                let gunta =
                        Number(
                                $(".gunta[data-prefix=" + prefix + "][data-row=" + row + "]").val()
                                );

                let anna =
                        Number(
                                $(".anna[data-prefix=" + prefix + "][data-row=" + row + "]").val()
                                );

                acre = acre || 0;
                gunta = gunta || 0;
                anna = anna || 0;

                return acre + ":" + gunta + ":" + anna;

            }
            function prepareForm()
            {

                buildCompensationJson();

                $("#hiddenOwnerName").val(
                        $("#owner option:selected").text()

                        );

                let surveys = [];

                selectedSurveys.forEach(function (r) {

                    surveys.push(r.survey_no);

                });

                $("#hiddenSurveyNos").val(
                        surveys.join(",")

                        );

                $("#hiddenTotalExtent").val(
                        $("#grandTotalExtent").text()

                        );

            }

            function validateForm()
            {

                if (selectedSurveys.length == 0)
                {

                    alert("Select Survey");

                    return false;

                }

                if ($("#proceeding_date").val() == "")
                {

                    alert("Notification Date Required");

                    return false;

                }

                if ($("#notification_no").val() == "")
                {

                    alert("Notification Number Required");

                    return false;

                }

                if ($("#award_file_no").val() == "")
                {

                    alert("Award File Number Required");

                    return false;

                }

                if ($("#award_date").val() == "")
                {

                    alert("Award Date Required");

                    return false;

                }

                return true;

            }

            $("#certificateForm").submit(function (e) {

                if (!validateForm())
                {

                    e.preventDefault();

                    return;

                }

                prepareForm();



                $("#loadingOverlay").show();

            });

            $(window).on("beforeunload", function () {

                if (cameraStream)
                {

                    cameraStream

                            .getTracks()

                            .forEach(function (track) {

                                track.stop();

                            });

                }

            });

            $("#submitBtn").click(function () {

                console.log("Submit button clicked");

                $(this).prop("disabled", false);

                $("#certificateForm").submit();

            });

            function loadVillages()
            {

                $.ajax({

                    url: 'http://206.189.129.40/bmrda/api/library/read.php?apitype=1&orgid=test',

                    type: 'GET',

                    dataType: 'json',

                    success: function (response)
                    {

                        if (response.status === true)
                        {

                            $("#village").html('<option value="">Select Village</option>');

                            $.each(response.mVillageList, function (i, row) {

                                $("#village").append(
                                        '<option ' +
                                        'value="' + row.sl_no + '" ' +
                                        'data-village="' + (row.village_name || '') + '" ' +
                                        'data-hobli="' + (row.hobli || '') + '" ' +
                                        'data-taluk="' + (row.taluk || '') + '" ' +
                                        'data-district="' + (row.district || '') + '">' +
                                        row.village_name +
                                        '</option>'

                                        );

                            });

                        }

                    },

                    error: function () {

                        alert("Unable to load villages.");

                    }

                });

            }
            $("#village").change(function () {

                let villageCode = $(this).val();

                if (villageCode == "")
                    return;

                $("#owner").prop("disabled", false);

                $("#village_name").val(
                        $("#village option:selected").data("village")
                        );

                $("#hobli").val(
                        $("#village option:selected").data("hobli")
                        );

                $("#taluk").val(
                        $("#village option:selected").data("taluk")
                        );

                $("#district").val(
                        $("#village option:selected").data("district")
                        );

                loadOwners(villageCode);

            });

            function loadOwners(villageCode)
            {

                $.ajax({

                    url: 'http://206.189.129.40/bmrda/api/library/read.php?apitype=16&orgid=test&villagecode=' + villageCode,

                    type: 'GET',

                    dataType: 'json',

                    success: function (response)
                    {

                        ownerData = [];

                        $("#owner").html('<option value="">Select Owner</option>');

                        if (response.status === true)
                        {

                            ownerData = response.mLandDetails;

                            let ownerMap = {};

                            $.each(ownerData, function (i, row) {

                                if (ownerMap[row.owner_name])
                                    return;

                                ownerMap[row.owner_name] = true;

                                $("#owner").append(
                                        '<option value="' + row.owner_name + '">' +
                                        row.owner_name + "-" + row.survey_no +
                                        '</option>'

                                        );

                            });

                        }

                    }

                });

            }

           $("#owner, #allowNameVariation").change(function () {

    let owner = $("#owner").val().trim();

    let allowVariation = $("#allowNameVariation").is(":checked");

    surveyData = [];

    $.each(ownerData, function (i, row) {

        let dbOwner = row.owner_name.trim();

        if (!allowVariation) {

            // Exact Match
            if (dbOwner === owner) {
                surveyData.push(row);
            }

        } else {

            // Ignore spaces, dots etc.
            let o1 = owner
                    .replace(/\s+/g, "")
                    .replace(/[.,]/g, "")
                    .toLowerCase();

            let o2 = dbOwner
                    .replace(/\s+/g, "")
                    .replace(/[.,]/g, "")
                    .toLowerCase();

            // One name contains the other
            if (o1.includes(o2) || o2.includes(o1)) {
                surveyData.push(row);
            }

        }

    });

    renderSurveyTable();

});

            function renderSurveyTable()
            {

                let html = "";

                if (surveyData.length == 0)
                {

                    html = '<tr><td colspan="6" class="text-center">No Survey Found</td></tr>';

                    $("#surveyTableBody").html(html);

                    return;

                }

                $.each(surveyData, function (i, row) {

                    html += `

                <tr>

                    <td>

                        <input
                            type="checkbox"
                            class="surveyCheck"
                            data-index="${i}">

                    </td>
w
                    <td>${row.survey_no}</td>

                    <td>${row.total_acquired_ag_non_ag}</td>

                    <td>${row.village_name}</td>

                    <td>${row.khata_no ?? ''}</td>

                    <td>${row.owner_name}</td>

                </tr>

                `;

                });

                $("#surveyTableBody").html(html);

            }

            $(document).on("change", ".surveyCheck", function () {

                selectedSurveys = [];

                let totalAnnas = 0;

                $(".surveyCheck:checked").each(function () {

                    let index = $(this).data("index");

                    selectedSurveys.push(
                            surveyData[index]

                            );

                    totalAnnas += extentToAnnas(
                            surveyData[index].total_acquired_ag_non_ag

                            );

                });

                $("#selectedSurveyCount").html(
                        selectedSurveys.length

                        );

                $("#selectedTotalExtent").html(
                        annasToExtent(totalAnnas)

                        );

                $("#selectedSurveyJson").val(
                        JSON.stringify(selectedSurveys)

                        );

            });

            $("#surveySearch").keyup(function () {

                let value = $(this).val().toLowerCase();

                $("#surveyTableBody tr").filter(function () {

                    $(this).toggle(
                            $(this).text().toLowerCase().indexOf(value) > -1

                            );

                });

            });

            $("#selectAllSurvey").change(function () {

                $(".surveyCheck")

                        .prop("checked", $(this).is(":checked"))

                        .trigger("change");

            });

            function extentToAnnas(extent)
            {
                if (extent == null || extent == "")
                    return 0;

                extent = extent.trim();

                // Supports both 1:12:08 and 1.12.08
                extent = extent.replace(/\./g, ":");

                let arr = extent.split(":");

                let acre = parseInt(arr[0]) || 0;
                let gunta = parseInt(arr[1]) || 0;
                let anna = parseInt(arr[2]) || 0;

                return (acre * 640) + (gunta * 16) + anna;
            }

            function annasToExtent(totalAnnas)
            {
                totalAnnas = parseInt(totalAnnas) || 0;

                let acre = Math.floor(totalAnnas / 640);

                totalAnnas %= 640;

                let gunta = Math.floor(totalAnnas / 16);

                let anna = totalAnnas % 16;

                return acre + ":" +
                        gunta.toString().padStart(2, '0') + ":" +
                        anna.toString().padStart(2, '0');
            }
$("#site_type").change(function(){

    if($("#siteTypeDiv").is(":hidden"))
        return;

    if($(this).val()==="Commercial")
    {
        $("#area_sqft").val(sqft.toFixed(2));

        $("#commercialRow").show();
        $("#commercial_details").show();
          $("#area_sqft")
            .prop("readonly",false)
            .val(sqft.toFixed(2));
    }
    else  if($(this).val()==="Residential"){
          $("#area_sqft").val(sqft.toFixed(2));

        $("#commercialRow").hide();
        $("#commercial_details").hide();
          $("#area_sqft")
            .prop("readonly",false)
            .val(sqft.toFixed(2));
            calculateGrandTotals();
    }
    else
    {
   
            $("#commercialRow").show();
        $("#commercial_details").show();
          $("#area_sqft")
            .prop("readonly",false)
            .val(sqft.toFixed(2));

    }

});
        </script>

    </body>

</html>
