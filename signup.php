<?php include("page-parts.php"); ?>
<html lang="en">
<?php render_head("OD Sign-up", ["card-page.css"]); ?>
<body>
    <?php render_navbar(); ?>
    <?php render_title("sign-up"); ?>

    <div class="container narrow">
        <h1>Sign-up</h1>
        <form class="login-form" action="signup-confirm.php" method="POST">
            <div class="input-group">
                <label for="username">User name</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="input-group">
                <label for="password_confirm">Confirm password</label>
                <input type="password" id="password_confirm" name="password_confirm" required>
            </div>
            <button type="submit" class="btn">Confirm</button>
            <div id="error_box" class="msg_box error" style="display: none; margin-top: 15px;">
                <span id="error_msg"></span>
            </div>
        </form>
        <a href="connect.php" class="side_link">Already have an account? Log in</a>
    </div>
    <script type="text/javascript" src="signup-validity.js"></script>
</body>
</html>
