<?php

header("Content-Type: application/json");
include("db.php");
include_once("utils.php");
include("connect-ensure.php");
include("control-panel-utils.php");

/**
 * Edits an existing session: date, location, number of engineers and presence of a statistician.
 * As the date is the primary key of a session (and is referenced by the appointments),
 * changing it moves the appointments to the new date.
 */

$pdo = connect_db();
requireAuthentication($pdo, "control-panel.php");
requirePostFields(["original_date", "session_date", "location", "nb_engineers", "statistician"]);

$original     = $_POST["original_date"];
$date         = $_POST["session_date"];
$location     = $_POST["location"];
$engineers    = $_POST["nb_engineers"];
$statistician = formBool($_POST["statistician"]) ? 1 : 0;

if (!isValidDateString($original) || get_session($pdo, $original) === null) {
    jsonResponse(["success" => false, "error" => "This session doesn't exist anymore."]);
}

// Past sessions can still be edited (ex: to fix a mistake), but a session can't be moved to the past.
$error = validateSessionData($pdo, $date, $location, $engineers, $date !== $original);
if ($error !== "") {
    jsonResponse(["success" => false, "error" => $error]);
}

try {
    $pdo->beginTransaction();

    if ($date === $original) {
        $stmt = $pdo->prepare("UPDATE sessions
                               SET session_location = :location, n_engineers = :engineers, statistician = :statistician
                               WHERE session_date = :date");
        $stmt->execute([':location' => (int)$location, ':engineers' => (int)$engineers, ':statistician' => $statistician, ':date' => $date]);
    } else {
        if (get_session($pdo, $date) !== null) {
            $pdo->rollBack();
            jsonResponse(["success" => false, "error" => "A session already exists on this date."]);
        }
        // Create the session at its new date, move the appointments, and remove the old session.
        $stmt = $pdo->prepare("INSERT INTO sessions (session_date, session_location, n_engineers, statistician)
                               VALUES (:date, :location, :engineers, :statistician)");
        $stmt->execute([':date' => $date, ':location' => (int)$location, ':engineers' => (int)$engineers, ':statistician' => $statistician]);

        $stmt = $pdo->prepare("UPDATE appointments SET session_id = :new WHERE session_id = :old");
        $stmt->execute([':new' => $date, ':old' => $original]);

        $stmt = $pdo->prepare("DELETE FROM sessions WHERE session_date = :old");
        $stmt->execute([':old' => $original]);
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    jsonResponse(["success" => false, "error" => "Database error: " . $e->getMessage()]);
}

$session = get_session($pdo, $date);
$pdo = null;
jsonResponse(["success" => true, "original_date" => $original, "session_id" => $date, "session" => $session]);
?>
