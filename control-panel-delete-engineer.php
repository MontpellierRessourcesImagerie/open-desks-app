<?php

header("Content-Type: application/json");
include("db.php");
include_once("utils.php");
include("connect-ensure.php");

$pdo = connect_db();
requireAuthentication($pdo, "control-panel.php");

$success = true;

if (($_SERVER["REQUEST_METHOD"] !== "POST") || !isset($_POST)) {
    $success = false;
    echo json_encode(["success" => $success]);
    exit;
}

$fields = ["username"];
if (!requiredData($fields)) {
    $success = false;
    echo json_encode(["success" => $success]);
    exit;
}

$username = $_POST["username"];

// An engineer can't delete their own account (they would lock themselves out).
$current = getAuthenticatedUser($pdo);
if ($current !== null && $current['username'] === $username) {
    echo json_encode(["success" => false, "error" => "You can't delete your own account."]);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM engineers WHERE username = :username");
    $stmt->execute([":username" => $username]);
} catch (Exception $e) {
    $success = false;
}

$pdo = null;
echo json_encode(["success" => $success]);
exit;
?>
