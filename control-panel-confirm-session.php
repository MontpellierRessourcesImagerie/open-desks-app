<?php

header("Content-Type: application/json");
include("db.php");
include_once("utils.php");
include("connect-ensure.php");
include("control-panel-utils.php");

/**
 * Creates a new session.
 * Called by an AJAX request from the control panel (so the page doesn't need to be reloaded).
 * Responds with the created session, in the same format as 'get_sessions_map'.
 */

$pdo = connect_db();
requireAuthentication($pdo, "control-panel.php");
requirePostFields(['session_date', 'location', 'nb_engineers']);

$date         = $_POST['session_date'];
$location     = $_POST['location'];
$engineers    = $_POST['nb_engineers'];
$statistician = formBool($_POST['statistician'] ?? null) ? 1 : 0;

$error = validateSessionData($pdo, $date, $location, $engineers, true);
if ($error !== "") {
    jsonResponse(["success" => false, "error" => $error]);
}

try {
    $stmt = $pdo->prepare("INSERT IGNORE INTO sessions (session_date, session_location, n_engineers, statistician)
                           VALUES (:date, :location, :engineers, :statistician)");
    $stmt->execute([':date' => $date, ':location' => (int)$location, ':engineers' => (int)$engineers, ':statistician' => $statistician]);
    if ($stmt->rowCount() === 0) {
        jsonResponse(["success" => false, "error" => "A session already exists on this date."]);
    }
} catch (Exception $e) {
    jsonResponse(["success" => false, "error" => "Database error: " . $e->getMessage()]);
}

$session = get_session($pdo, $date);
$pdo = null;
jsonResponse(["success" => true, "session_id" => $date, "session" => $session]);
?>
