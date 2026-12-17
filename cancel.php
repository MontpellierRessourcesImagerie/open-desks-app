<?php

if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET)) { 
    echo "It looks like you reached this page in an unexpected way...";
    header("Location: .");
    exit; 
}

include("db.php");
include_once("utils.php");
include("page-parts.php");
$pdo = connect_db();

$cancel_id = $_GET['id'] ?? null;
$appointment = null;
$error = null;

if ($cancel_id && isSafeCharChain($cancel_id) && strlen($cancel_id) === 6) {
    $stmt = $pdo->prepare("SELECT a.*, s.session_date 
                           FROM appointments a
                           JOIN sessions s ON a.session_id = s.session_date
                           WHERE a.cancel_id = ?");
    $stmt->execute([$cancel_id]);
    $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$appointment) {
        $error = "Invalid cancellation link.";
    }
} else {
    $error = "Invalid cancellation link.";
}

$pdo = null;
unset($_GET);

function isPast($date) {
    return strtotime($date) < strtotime(date('Y-m-d'));
}
?>

<html lang="en">
<?php render_head("Cancel Appointment", ["card-page.css", "cancel.css"]); ?>
<body>

<?php render_navbar(); ?>
<?php render_title("cancellation"); ?>

<div class="container">
    <h1>Cancel an appointment</h1>

    <?php if ($error): ?>
        <div class="msg_box error"><?= htmlspecialchars($error) ?></div>

    <?php elseif ($appointment['canceled']): ?>
        <div class="msg_box success">✅ This appointment has been canceled. <br>Please book a new one if needed.</div>

    <?php elseif (isPast($appointment['session_id'])): ?>
        <div class="msg_box info">This appointment has already taken place and can no longer be canceled.</div>

    <?php else: ?>
        <div class="msg_box info appointment-details">
            <p><strong>🗓️ Date:</strong> <?= htmlspecialchars(makeLitteralDate($appointment['session_id'])) ?></p>
            <p><strong>🕒 Start time:</strong> <?= htmlspecialchars(substr($appointment['time_start'], 0, 5)) ?></p>
            <p><strong>💬 Problem:</strong></p>
            <p class="problem"><?= nl2br(htmlspecialchars($appointment['problem_description'])) ?></p>
        </div>

        <form method="POST" action="./appointment-cancel.php" onsubmit="return confirmCancel();" id="cancel-form" class="buttons_row">
            <input type="hidden" name="cancel_id" value="<?= htmlspecialchars($cancel_id) ?>">
            <button type="submit" id="cancel-button" class="btn red">❌ Cancel this appointment</button>
        </form>

        <script>
        function confirmCancel() {
            return confirm("Are you sure you want to cancel this appointment?");
        }
        </script>
    <?php endif; ?>

    <div class="buttons_row">
        <a href="." class="btn">🏠 Home</a>
    </div>
</div>
</body>
</html>
