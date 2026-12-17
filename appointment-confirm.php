<?php

include("db.php");
include("appointment-utils.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST)) { 
    echo "It looks like you reached this page in an unexpected way...";
    header("Location: .");
    exit; 
}

// List of fields that must be received through the POST request.
$fields = [
    'first_name', 
    'last_name', 
    'email', 
    'team', 
    'institute', 
    'appointmentTime', 
    'reason',
    'sessionID',
    'company'
];

if (!requiredData($fields)) { exit; }
if (!checkValidity())       { exit; }

$pdo = connect_db();
$cancel_id = generateSafeAsciiString(6);
$success = addUserAndAppointment($pdo, $cancel_id);
$infos = getInfos($pdo);

$splitted = array_map(fn($x) => htmlspecialchars($x, ENT_QUOTES), explode(";", $infos) + ["", "", "", ""]); // "date;time;place;sessionID"
$date = "<div id='date_block'>" . "<span id='date'>🗓️ &nbsp;" . $splitted[0] . "</span><br>" . "<span id='time'>🕒 &nbsp;" . $splitted[1] . "</span><br>" . "<span id='place'>📍 &nbsp;" . $splitted[2] . "</span>" . "</div>";
$notFromCampus = isset($_POST['notFromCampus']); // a checkbox is set only if checked in the form.

$pdo = null;
unset($_POST);

$jsFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

?>


<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open-Desk Session Confirmation</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Yaldevi">
    <link rel="icon" type="image/png" sizes="32x32" href="./data/medias/logo-mri.png">
    <link rel="stylesheet" type="text/css" href="appointment-confirm.css">
</head>
<body>

<div class="container">
    <h1>Open-Desk Session Confirmation</h1>

    <div id="info_box" class="error">
        It looks like you reached that page in an unexpected way...
    </div>
    <div id="cancel">
    </div>
    <div id="qr_box">
        <strong>⚠️ Important:</strong> You indicated that you are not from the "Route de Mende" campus. To be allowed to enter the campus, you will need to request a QR-code:
        <br>
        <ul>
            <li><b>Plateau:</b> CRBM - MRI - UMR5237 (RDM)</li>
            <li><b>Valideur:</b> MRI - Volker BAECKER</li>
        </ul>
        <br>
        <a target="_blank" href="<?php echo $_DUO_URL; ?>" id="qr_button" class="btn">Generate a QR-Code</a>
    </div>

    <div id="button-container">
        <button onclick="window.location.href='.'" id="home_btn" class="btn">🏠 Home</button>
    </div>

    <div id="toast" class="toast"></div>

    <script text="text/javascript">
        const success   = <?php echo json_encode((string)$success, $jsFlags); ?>;
        const msg       = <?php echo json_encode($date, $jsFlags); ?>;
        const qr_code   = <?php echo json_encode($notFromCampus ? "1" : "0", $jsFlags); ?>;
        const data      = <?php echo json_encode($infos, $jsFlags); ?>;
        const cancel_id = <?php echo json_encode($cancel_id, $jsFlags); ?>;
    </script>
    <script type="text/javascript" src="appointment-confirm.js"></script>
</div>

</body>
</html>
