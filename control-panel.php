<?php

include("db.php");
include_once("extract-sessions.php");
include("connect-ensure.php");
include("control-panel-utils.php");
include("index-announcement.php");
include("page-parts.php");

$pdo = connect_db();

requireAuthentication($pdo, "control-panel.php");

$jsFlags        = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$sessionData    = json_encode(get_sessions_map($pdo, true, true), $jsFlags);
$sessionDetails = json_encode(get_detailed_appointments($pdo), $jsFlags);
$userData       = json_encode(getAuthenticatedUser($pdo), $jsFlags);
$locations      = json_encode(get_locations($pdo), $jsFlags);
$announcement   = fetch_announcement($pdo);
$announcement   = is_string($announcement) ? $announcement : "";
$redmineURL     = json_encode($_REDMINE_ISSUES_URL, $jsFlags);

$pdo = null;

?>


<html lang="en">
<?php render_head("OD Control Panel", ["control-panel-style-desktop.css"]); ?>

<body>
    <?php render_navbar(control_panel_navbar_buttons()); ?>
    <?php render_title("control panel"); ?>

    <h2>Sessions</h2>

    <div id="sessions_list"></div>
    <span id="sessionsErrorBox" class="error_box"></span>

    <h2>Appointments</h2>

    <div id="appointments">
        <div class='nothing'>🔍 No appointment yet.</div>
    </div>

    <h2>Announcement</h2>

    <div id="announcement">
        <form id="announcement_form" method="POST">
            <div class="input-group">
                <label for="announcement_text">Announcement</label>
                <input type="text" id="announcement_text" name="announcement_text" maxlength="512" value="<?= htmlspecialchars($announcement, ENT_QUOTES) ?>">
            </div>
            <button id="button_announcement_update" type="button">Update</button>
            <button id="button_announcement_remove" type="button">Remove</button>
        </form>
        <span id="announcementErrorBox" class="error_box"></span>
    </div>

    <h2>Locations</h2>

    <div id="locations">
        <form id="locations_form" method="POST">
            <div class="input-group">
                <label for="new_location">New location</label>
                <input type="text" id="new_location" name="new_location" required>
            </div>
            <button id="button_location" type="submit">Add</button>
        </form>
        <span id="locationErrorBox" class="error_box">
        </span>
    </div>

    <h2>New session</h2>

    <div id="new_session">
        <form id="new_session_form" method="POST">
            <div class="input-group">
                <label for="session_date">Date</label>
                <input type="date" id="session_date" name="session_date" required>
            </div>
            <div class="input-group">
                <label for="location">Location</label>
                <select id="location" name="location" required>
                </select>
            </div>
            <div class="input-group">
                <label for="nb_engineers">Number of engineers</label>
                <input type="number" id="nb_engineers" name="nb_engineers" min="1" required>
            </div>
            <div class="checkbox-group">
                <input type="checkbox" id="statistician" name="statistician">
                <label for="statistician">Presence of a statistician</label>
            </div>
            <button id="button_new_session" type="submit">Create</button>
        </form>
        <span id="errorBox" class="error_box">
        </span>
        <span id="successBox" class="success_box">
        </span>
    </div>

    <h2>Users management</h2>

    <div id="users-list">
    </div>

    <script>
        const sessionData    = <?php echo $sessionData; ?>;
        const sessionDetails = <?php echo $sessionDetails; ?>;
        const userData       = <?php echo $userData; ?>;
        const locations      = <?php echo $locations; ?>;
        const redmineURL     = <?php echo $redmineURL; ?>;
    </script>
    <script type="text/javascript" src="common.js"></script>
    <script type="text/javascript" src="control-panel-unpack-appointments.js"></script>
    <script type="text/javascript" src="control-panel-finish.js"></script>

</body>
</html>
