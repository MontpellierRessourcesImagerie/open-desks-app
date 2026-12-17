<?php

header("Content-Type: application/json");
include("db.php");
include_once("utils.php");
include("connect-ensure.php");
include("control-panel-utils.php");

$pdo = connect_db();
requireAuthentication($pdo, "control-panel.php");
requirePostFields(["id"]);

$id = $_POST["id"];
if (!isDigits($id)) {
    jsonResponse(["success" => false, "msg" => "Invalid appointment ID."]);
}

// The username of the engineer confirming the presence is stored instead of a simple flag.
$engineer = getAuthenticatedUser($pdo);
$validator = $engineer['username'];

try {
    $sql = "UPDATE appointments
            SET has_come = TRUE, validated_by = :validator
            WHERE id = :id AND canceled = FALSE";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':validator' => $validator,
        ':id'        => (int) $id
    ]);
    if ($stmt->rowCount() === 0) {
        jsonResponse(["success" => false, "msg" => "No active appointment found with this ID."]);
    }
} catch (Exception $e) {
    jsonResponse(["success" => false, "msg" => "Database error: " . $e->getMessage()]);
}

$pdo = null;
jsonResponse(["success" => true, "msg" => "", "id" => (int) $id, "validated_by" => $validator]);
?>
