<?php
include_once("utils.php");
include("page-parts.php");

$target = isset($_GET['target']) ? htmlspecialchars($_GET['target']) : '.';
$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
if (!isSafeFile($target)) { $target = '.'; }

?>

<html lang="en">
<?php render_head("OD Connection", ["card-page.css"]); ?>

<body>
    <?php render_navbar(); ?>
    <?php render_title("control panel"); ?>

    <div class="container narrow">
        <h1>Connection</h1>
        <form action="connect-confirm.php" method="POST" enctype="multipart/form-data" class="login-form">
            <div class="input-group">
                <label for="username">User name</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <input type="hidden" name="target" value="<?php echo $target; ?>">
            <button type="submit" class="btn">Connection</button>
        </form>
        <?php if ($errorMessage !== ''): ?>
        <div id="error_box" class="msg_box error"><?php echo $errorMessage; ?></div>
        <?php endif; ?>
        <a href="signup.php" class="side_link">I don't have an account yet</a>
    </div>
</body>
</html>
