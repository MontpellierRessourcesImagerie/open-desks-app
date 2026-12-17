<?php

include_once("utils.php");

/**
 * Extracts the sessions from the database and returns them as an array of maps.
 * Only sessions that are scheduled for the future are returned, unless '$includePassed' is true.
 * Sessions are returned in ascending order of date, unless '$descending' is true.
 * 
 * @param PDO $pdo The database connection.
 * @param bool $includePassed Whether to include passed sessions.
 * @param bool $descending Whether the most recent sessions should come first.
 * 
 * @return array[map] The array of maps. Each map contains the following values:
 *    - location: The location of the session.
 *    - location_id: The ID of the location of the session.
 *    - statistician: Whether a statistician will be present.
 *    - n_engineers: The number of engineers that can be present.
 *    - day: The day of the session [1, 31].
 *    - month: The month of the session [1, 12].
 *    - year: The year of the session.
 */
function get_sessions_map($pdo, $includePassed=false, $descending=false) {
    $sql = "SELECT s.session_date, s.session_location, l.location_name, s.n_engineers, s.statistician
            FROM sessions s
            JOIN locations l ON s.session_location = l.location_id ";

    if (!$includePassed) { // Inclure les sessions passées ?
        $sql .= "WHERE s.session_date >= CURDATE() ";
    }

    $sql .= "ORDER BY s.session_date " . ($descending ? "DESC" : "ASC");

    try {
        $stmt = $pdo->query($sql);
        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }

    $result = [];
    foreach ($sessions as $session) {
        $date = $session['session_date'];
        $datetime = new DateTime($date);
        $result[$date] = [
            'location'     => $session['location_name'],
            'location_id'  => (int) $session['session_location'],
            'statistician' => (bool) $session['statistician'],
            'n_engineers'  => (int) $session['n_engineers'],
            'day'          => (int) $datetime->format('d'),
            'month'        => (int) $datetime->format('m'),
            'year'         => (int) $datetime->format('Y')
        ];
    }

    return $result;
}



/**
 * Extracts the appointment counts (== number of users that booked that slot) for each time slot, for each open-desk session.
 * Canceled appointments are not counted.
 * The map is indexed by session date (as the session's date is the session's primary key) and contains an array of appointment counts.
 * The arrays are all the same length, whatever slot is booked or not. The length is equal to the array produced by make_laps().
 * 
 * @param PDO $pdo The database connection.
 * 
 * @return map The map of appointment counts.
 *             Ex: {
 *                    "2021-01-01": [0, 1, 0, 2, 1, 1, 0, 1],
 *                    "2021-01-16": [0, 0, 0, 0, 0, 0, 0, 0],
 *                    ...
 *                 }
 */
function get_appointment_counts($pdo) {
    global $_TIME_START, $_TIME_END, $_RDV_DURATION;

    // Get all existing session primary keys from today onward (date == primary key).
    $sql_sessions  = "SELECT session_date 
                      FROM sessions
                      WHERE session_date >= CURDATE() 
                      ORDER BY session_date ASC";
    try {
        $stmt_sessions = $pdo->query($sql_sessions);
        $sessions      = $stmt_sessions->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        return [];
    }
    
    // Get existing appointments from today onward, grouped by session and time.
    $sql_appointments = "SELECT session_id, time_start, COUNT(*) AS count
                         FROM appointments
                         WHERE session_id >= CURDATE() AND canceled = FALSE
                         GROUP BY session_id, time_start";
    try {
        $stmt_appointments = $pdo->query($sql_appointments);
        $appointments      = $stmt_appointments->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }

    // Initialize a blank map with all the session dates as keys and empty arrays of fixed length.
    $result = [];
    $time_slots = make_laps($_TIME_START, $_TIME_END, $_RDV_DURATION);
    foreach ($sessions as $date) {
        $result[$date] = array_fill(0, count($time_slots), 0);
    }

    // Fill the map with the actual appointment counts.
    // Appointments booked with an older slot duration are counted in the slot containing them.
    foreach ($appointments as $appointment) {
        $date  = $appointment['session_id'];
        $index = slotIndexForTime($appointment['time_start']);
        if (!isset($result[$date]) || $index < 0) { continue; }
        $result[$date][$index] += (int) $appointment['count'];
    }

    return $result;
}


/**
 * Counts the active (== not canceled) appointments booked in the time slot containing a given time.
 *
 * @param PDO $pdo The database connection.
 * @param string $sessionID The date of the session.
 * @param string $time The time of the slot, formatted as 'HH:MM'.
 * @return int The number of appointments in this slot.
 */
function count_appointments_in_slot($pdo, $sessionID, $time) {
    $target = slotIndexForTime($time);
    $stmt = $pdo->prepare("SELECT time_start FROM appointments WHERE session_id = ? AND canceled = FALSE");
    $stmt->execute([$sessionID]);
    $count = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $t) {
        if (slotIndexForTime($t) === $target) { $count++; }
    }
    return $count;
}

?>
