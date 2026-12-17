<?php

header("Content-Type: application/json");
include("db.php");
include_once("utils.php");
include("connect-ensure.php");
include("control-panel-utils.php");

/**
 * Updates the index of the Redmine ticket associated with an appointment.
 * An empty value removes the ticket (NULL in the database).
 */

$pdo = connect_db();
requireAuthentication($pdo, "control-panel.php");
requirePostFields(["id", "ticket"]);

$id     = $_POST["id"];
$ticket = trim($_POST["ticket"]);

if (!isDigits($id)) {
    jsonResponse(["success" => false, "error" => "Invalid appointment ID."]);
}
if ($ticket !== "" && (!isDigits($ticket) || (int)$ticket <= 0 || strlen($ticket) > 9)) {
    jsonResponse(["success" => false, "error" => "The ticket's index must be a positive integer."]);
}

try {
    $stmt = $pdo->prepare("UPDATE appointments SET redmine_ticket = :ticket WHERE id = :id");
    $stmt->bindValue(":ticket", $ticket === "" ? null : (int)$ticket, $ticket === "" ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(":id", (int)$id, PDO::PARAM_INT);
    $stmt->execute();
} catch (Exception $e) {
    jsonResponse(["success" => false, "error" => "Database error: " . $e->getMessage()]);
}

$pdo = null;
jsonResponse(["success" => true, "ticket" => $ticket === "" ? null : (int)$ticket]);
?>
