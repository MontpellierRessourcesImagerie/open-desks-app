<?php

include("db.php");
include("connect-ensure.php");
include("control-panel-utils.php");
include("page-parts.php");

/**
 * Shows the history of all the appointments of a user, with the same presentation as in the control panel.
 * The user is identified by their email address, passed with the 'email' GET parameter.
 */

$pdo = connect_db();
requireAuthentication($pdo, "control-panel.php");

$email        = isset($_GET['email']) ? $_GET['email'] : "";
$appointments = ($email !== "") ? fetch_detailed_appointments($pdo, $email, true) : [];
$userData     = getAuthenticatedUser($pdo);
$pdo          = null;

$jsFlags      = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$name         = count($appointments) > 0 ? $appointments[0]['first_name'] . " " . $appointments[0]['last_name'] : $email;
$n_visits     = count(array_filter($appointments, fn($a) => $a['has_come'] && !$a['canceled']));

?>


<html lang="en">
<?php render_head("OD History - " . $name, ["control-panel-style-desktop.css"]); ?>

<body>
    <?php render_navbar(control_panel_navbar_buttons()); ?>
    <?php render_title("user history"); ?>

    <h2>👤 <?= htmlspecialchars($name) ?></h2>

    <div id="history_summary">
        <?php if (count($appointments) > 0): ?>
            <?= count($appointments) ?> appointment(s) booked, <?= $n_visits ?> confirmed visit(s).
        <?php endif; ?>
    </div>

    <div id="appointments">
        <div class='nothing'>🔍 No appointment found for this user.</div>
    </div>

    <script>
        const appointments = <?php echo json_encode($appointments, $jsFlags); ?>;
        const userData     = <?php echo json_encode($userData, $jsFlags); ?>;
        const redmineURL   = <?php echo json_encode($_REDMINE_ISSUES_URL, $jsFlags); ?>;
    </script>
    <script type="text/javascript" src="common.js"></script>
    <script type="text/javascript" src="control-panel-unpack-appointments.js"></script>
    <script type="text/javascript">
        showUsername(userData);
        bindLogoutButton();
        const root = document.getElementById("appointments");
        if (appointments.length > 0) {
            root.innerHTML = "";
            appointments.forEach(data => {
                root.appendChild(createAppointmentBlock(data, { showDate: true }));
            });
        }
    </script>

</body>
</html>
