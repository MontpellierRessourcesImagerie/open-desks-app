<?php

/**
 * Building blocks shared between the pages of the application (index, control panel, user history).
 * Each function directly outputs its HTML.
 */

/**
 * Outputs the <head> block of a page.
 * The common stylesheet, the fonts and the favicon are always included.
 *
 * @param string $title The title of the page (browser tab).
 * @param array $stylesheets Additional stylesheets, included after the common one.
 */
function render_head(string $title, array $stylesheets = []) {
    ?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Lilita+One">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Yaldevi">
    <link rel="stylesheet" type="text/css" href="common.css">
<?php foreach ($stylesheets as $css): ?>
    <link rel="stylesheet" type="text/css" href="<?= htmlspecialchars($css) ?>">
<?php endforeach; ?>
    <link rel="icon" type="image/png" sizes="32x32" href="./data/medias/logo-mri.png">
</head>
    <?php
}

/**
 * Outputs the green banner at the top of the page, with the MRI logo linking to the main page.
 *
 * @param string $rightContent Optional HTML placed on the right side of the banner (ex: buttons).
 */
function render_navbar(string $rightContent = "") {
    ?>
    <div id="navbar">
        <div id="logo_container">
            <a href="."><img src="./data/medias/logo-mri.png" alt="Home"></a>
        </div>
        <?php if ($rightContent !== ""): ?>
        <div id="nb_buttons"><?= $rightContent ?></div>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Outputs the big title of the page: "Open-desks" followed by a subtitle.
 *
 * @param string $subtitle The text displayed below "Open-desks".
 */
function render_title(string $subtitle) {
    ?>
    <div id="title">
        <span>Open-desks</span>
        <br>
        <span><?= htmlspecialchars($subtitle) ?></span>
    </div>
    <?php
}

/**
 * Outputs the buttons of the control panel's banner (connected user, CSV download, logout).
 * The username is filled by the JavaScript of the page.
 */
function control_panel_navbar_buttons() {
    return '<div class="nb_btn" id="user-info"></div>'
         . '<a href="control-panel-download-report.php"><button class="nb_btn" id="download">Download CSV</button></a>'
         . '<button class="nb_btn" id="logout"><img alt="onoff" src="./data/medias/on-off.png" id="onoff" /></button>';
}

?>
