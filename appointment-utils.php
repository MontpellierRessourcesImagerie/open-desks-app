<?php

include_once("utils.php");
include_once("extract-sessions.php");

/**
 * Checks if the first name is valid.
 * It implies that it only contains letters, including accentuated ones and hyphens.
 * 
 * @param string $name The first name to check.
 * @return bool True if the first name is valid, false otherwise.
 */
function isValidFirstName($name) {
    return preg_match("/^[a-zA-ZÀ-ÿ]([a-zA-ZÀ-ÿ\-\s']*[a-zA-ZÀ-ÿ])?$/u", $name);
}

/**
 * Checks if the last name is valid.
 * It implies that it only contains capital letters, including accentuated ones and hyphens.
 * 
 * @param string $name The last name to check.
 * @return bool True if the last name is valid, false otherwise.
 */
function isValidLastName($name) {
    return preg_match("/^[A-ZÀ-Ÿ]([A-ZÀ-Ÿ\-\s']*[A-ZÀ-Ÿ])?$/u", $name);
}

/**
 * Checks if the email is valid.
 * 
 * @param string $email The email to check.
 * @return bool True if the email is valid, false otherwise.
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Checks if the string contains at least one letter or digit.
 * 
 * @param string $str The string to check.
 * @return bool True if the string contains at least one letter or digit, false otherwise.
 */
function containsSomething($str) {
    return preg_match("/[a-zA-Z0-9]/", $str);
}

/**
 * Checks if the reason is valid.
 * It implies that it contains at least one letter or digit and is shorter than 8192 characters.
 * 
 * @param string $str The reason to check.
 * @param int $sz The maximum size of the reason.
 * @return bool True if the reason is valid, false otherwise.
 */
function isValidReason($str, $sz) {
    return containsSomething($str) && strlen($str) <= $sz;
}

/**
 * Checks if the string can be used as a link to the user's data.
 * Any kind of link or path is accepted (FileSender, SFTP, cloud shares, ...),
 * as long as it is not empty and fits in the database's column.
 * 
 * @param string $text The string to check.
 * @return bool True if the string is acceptable, false otherwise.
 */
function isValidLink($text) {
    $text = trim($text);
    return $text !== "" && utf8Length($text) <= 255;
}

/**
 * Checks if the time is valid.
 * It is performed by checking if the string is present in the table produced by 'make_laps'.
 * 
 * @param string $time The time to check.
 * @return bool True if the time is valid, false otherwise.
 */
function isValidTime($time) {
    global $_TIME_START, $_TIME_END, $_RDV_DURATION;
    $allowed = make_laps($_TIME_START, $_TIME_END, $_RDV_DURATION);
    return in_array($time, $allowed);
}

/**
 * Runs all the validity checks on the content of $_POST.
 * If a field is invalid, it will be echoed and the function will return false.
 * 
 * @return bool True if all the fields are valid, false otherwise.
 */
function checkValidity() {
    if (!isValidFirstName($_POST['first_name']))                          { echo htmlspecialchars($_POST['first_name']); return false; }
    if (!isValidLastName($_POST['last_name']))                            { echo htmlspecialchars($_POST['last_name']); return false; }
    if (!isValidEmail($_POST['email']))                                   { echo htmlspecialchars($_POST['email']); return false; }
    if (!containsSomething($_POST['team']))                               { echo htmlspecialchars($_POST['team']); return false; }
    if (!containsSomething($_POST['institute']))                          { echo htmlspecialchars($_POST['institute']); return false; }
    if (!isValidTime($_POST['appointmentTime']))                          { echo htmlspecialchars($_POST['appointmentTime']); return false; }
    if (!isValidReason($_POST['reason'], 8192))                           { echo htmlspecialchars($_POST['reason']); return false; }
    if (isset($_POST['dataLink']) && !isValidLink($_POST['dataLink']))    { echo htmlspecialchars($_POST['dataLink']); return false; }
    if (isset($_POST['company']) && containsSomething($_POST['company'])) { echo htmlspecialchars($_POST['company']); return false; }
    return true;
}

/**
 * Adds a user if it doesn't already exist.
 * Some user can already exist if they booked an appointment before.
 */
function addUser($pdo) {
    $email = $_POST['email'];
    $firstName = $_POST['first_name'];
    $lastName = $_POST['last_name'];
    $team = $_POST['team'];
    $institute = $_POST['institute'];

    $sql = "INSERT IGNORE INTO users (email, first_name, last_name, team, institute) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email, $firstName, $lastName, $team, $institute]);
}

/**
 * Checks whether the user already has a (non canceled) appointment for the requested session.
 *
 * @return bool True if the user already booked this session.
 */
function hasActiveAppointment($pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE user_id = ? AND session_id = ? AND canceled = FALSE");
    $stmt->execute([$_POST['email'], $_POST['sessionID']]);
    return (int)$stmt->fetchColumn() > 0;
}

/**
 * Checks whether the requested time slot still has room for a new appointment.
 * A slot is full when it contains as many (non canceled) appointments as there are engineers.
 *
 * @return bool True if the slot is full (or the session doesn't exist), false otherwise.
 */
function isSlotFull($pdo) {
    // "FOR UPDATE" locks the session's row: two simultaneous bookings can't both take the last place.
    $stmt = $pdo->prepare("SELECT n_engineers FROM sessions WHERE session_date = ? FOR UPDATE");
    $stmt->execute([$_POST['sessionID']]);
    $n_engineers = $stmt->fetchColumn();
    if ($n_engineers === false) { return true; }
    return count_appointments_in_slot($pdo, $_POST['sessionID'], $_POST['appointmentTime']) >= (int)$n_engineers;
}

/**
 * Adds an appointment if the user didn't already book one for the same session.
 * If the user had booked this session before but canceled, the canceled appointment is reactivated with the new data.
 * @return int 1 if the appointment was added, 0 otherwise.
 */
function addAppointment($pdo, $cancel_id) {
    $params = [
        ':user_id'             => $_POST['email'],
        ':session_id'          => $_POST['sessionID'],
        ':time_start'          => $_POST['appointmentTime'],
        ':problem_description' => $_POST['reason'],
        ':images_link'         => isset($_POST['dataLink']) ? trim($_POST['dataLink']) : "",
        ':cancel_id'           => $cancel_id,
        ':want_microscopist'   => isset($_POST['wantMicroscopist']) ? 1 : 0,
        ':want_statistician'   => isset($_POST['wantStatistician']) ? 1 : 0
    ];

    // Reactivates a canceled appointment (the pair user/session is unique in the table).
    $reactivateSql = "UPDATE appointments
                      SET problem_description = :problem_description,
                          time_start          = :time_start,
                          images_link         = :images_link,
                          cancel_id           = :cancel_id,
                          want_microscopist   = :want_microscopist,
                          want_statistician   = :want_statistician,
                          canceled            = FALSE,
                          has_come            = FALSE,
                          validated_by        = NULL
                      WHERE user_id = :user_id AND session_id = :session_id AND canceled = TRUE";
    $stmt = $pdo->prepare($reactivateSql);
    $stmt->execute($params);
    if ($stmt->rowCount() > 0) { return 1; }

    $meetingSql = "INSERT IGNORE INTO appointments 
                (user_id, session_id, problem_description, time_start, images_link, cancel_id, want_microscopist, want_statistician, has_come) 
                VALUES (:user_id, :session_id, :problem_description, :time_start, :images_link, :cancel_id, :want_microscopist, :want_statistician, FALSE)";

    $stmt = $pdo->prepare($meetingSql);
    $stmt->execute($params);

    return $stmt->rowCount();
}

/**
 * Adds a user and an appointment.
 * @return int 1 if the user and the appointment were added, 
 *             0 if the user already booked for this session,
 *             2 if the requested time slot is already full,
 *             -1 if an error occurred.
 */
function addUserAndAppointment($pdo, $cancel_id) {
    try {
        $pdo->beginTransaction();
        if (hasActiveAppointment($pdo)) {
            $pdo->rollBack();
            return 0;
        }
        if (isSlotFull($pdo)) {
            $pdo->rollBack();
            return 2;
        }
        addUser($pdo);
        $added = addAppointment($pdo, $cancel_id);
        $pdo->commit();
        return $added;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log("Error while inserting user and appointment: " . $e->getMessage());
        return -1;
    }
    return -1;
}

/**
 * Fetches the session date and location.
 * This data is bundled in a string with the following format:
 * "session_date;appointmentTime;session_location;sessionID".
 * The date is in a "literal" format, e.g., "Monday, 1st of January 2021".
 * The appointment time is in the format "HH:MM".
 * @return string The session date, time, location and ID.
 */
function getInfos($pdo) {
    global $monthsList; 

    // Requête avec jointure pour récupérer le `location_name`
    $stmt = $pdo->prepare("
        SELECT l.location_name 
        FROM sessions s
        JOIN locations l ON s.session_location = l.location_id
        WHERE s.session_date = ?
    ");

    $stmt->execute([$_POST['sessionID']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row === false) { return ""; }

    $litteral_date = makeLitteralDate($_POST['sessionID']);
    return $litteral_date . ";" . $_POST['appointmentTime'] . ";" . $row['location_name'] . ";" . $_POST['sessionID'];
}


?>