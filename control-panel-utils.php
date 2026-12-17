<?php

include_once("utils.php");

/**
 * Fetches the detailed appointments from the database (with the user's information instead of its ID).
 * Each appointment also carries the number of (non canceled) appointments booked by the same user.
 *
 * @param PDO $pdo The database connection.
 * @param string|null $email If provided, only the appointments of this user are fetched.
 * @param bool $descending Whether the most recent sessions should come first.
 * @return array The list of appointments, ordered by session date and time.
 */
function fetch_detailed_appointments($pdo, $email = null, $descending = false) {
    $order = $descending ? "DESC" : "ASC";
    $sql = "SELECT * FROM (
                SELECT
                    a.id,
                    a.session_id,
                    a.problem_description,
                    a.time_start,
                    a.images_link,
                    a.has_come,
                    a.validated_by,
                    a.canceled,
                    a.want_microscopist,
                    a.want_statistician,
                    a.redmine_ticket,
                    u.first_name,
                    u.last_name,
                    u.institute,
                    u.team,
                    u.email,
                    SUM(CASE WHEN a.canceled = FALSE THEN 1 ELSE 0 END) OVER(PARTITION BY a.user_id) AS total_appointments
                FROM appointments a
                JOIN users u ON a.user_id = u.email
            ) AS detailed ";
    $params = [];
    if ($email !== null) {
        $sql .= "WHERE detailed.email = :email ";
        $params[':email'] = $email;
    }
    $sql .= "ORDER BY detailed.session_id $order, detailed.time_start ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $appointment) {
        $result[] = [
            'id'                  => (int) $appointment['id'],
            'session_id'          => $appointment['session_id'],
            'first_name'          => $appointment['first_name'],
            'last_name'           => $appointment['last_name'],
            'institute'           => $appointment['institute'],
            'team'                => $appointment['team'],
            'email'               => $appointment['email'],
            'problem_description' => $appointment['problem_description'],
            'time_start'          => substr($appointment['time_start'], 0, 5),
            'images_link'         => $appointment['images_link'],
            'total_appointments'  => (int) $appointment['total_appointments'],
            'has_come'            => (bool) $appointment['has_come'],
            'validated_by'        => $appointment['validated_by'],
            'canceled'            => (bool) $appointment['canceled'],
            'want_microscopist'   => (bool) $appointment['want_microscopist'],
            'want_statistician'   => (bool) $appointment['want_statistician'],
            'redmine_ticket'      => $appointment['redmine_ticket'] === null ? null : (int) $appointment['redmine_ticket']
        ];
    }

    return $result;
}

/**
 * Fetches the appointments for each session from the database.
 * The produced structure is a map, with the key being the session ID and the value being an array of appointments.
 *
 * @param PDO $pdo The database connection.
 * @return array The map of sessions and their appointments.
 */
function get_detailed_appointments($pdo) {
    $result = [];
    foreach (fetch_detailed_appointments($pdo) as $appointment) {
        $result[$appointment['session_id']][] = $appointment;
    }
    return $result;
}

/**
 * Fetches all the possible locations from the database.
 * They are used in the "new session" form and when editing a session.
 *
 * @param PDO $pdo The database connection.
 * @return array The map of locations (ID => name).
 */
function get_locations(PDO $pdo) {
    $sql = "SELECT location_id, location_name FROM locations ORDER BY location_name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $locations = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $locations[$row['location_id']] = $row['location_name'];
    }

    return $locations;
}

/**
 * Checks that the request is a POST request containing the required fields.
 * Otherwise, a JSON error is sent and the script stops.
 *
 * @param array $fields The names of the required fields.
 */
function requirePostFields(array $fields) {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        jsonResponse(["success" => false, "error" => "Invalid request method."]);
    }
    if (!requiredData($fields)) {
        jsonResponse(["success" => false, "error" => "Missing required fields."]);
    }
}

/**
 * Validates the data describing a session (shared by the creation and the edition of sessions).
 *
 * @param PDO $pdo The database connection.
 * @param string $date The date of the session ('Y-m-d').
 * @param string $location The ID of the location.
 * @param string $engineers The number of engineers.
 * @param bool $mustBeFuture Whether the date must be today or later.
 * @return string An error message, or an empty string if everything is valid.
 */
function validateSessionData($pdo, $date, $location, $engineers, $mustBeFuture) {
    if (!isValidDateString($date)) {
        return "The date is invalid.";
    }
    if ($mustBeFuture && strtotime($date) < strtotime(date('Y-m-d'))) {
        return "The date must be today or in the future.";
    }
    if (!isDigits($location) || intval($location) <= 0) {
        return "The location ID is invalid.";
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM locations WHERE location_id = ?");
    $stmt->execute([intval($location)]);
    if ((int)$stmt->fetchColumn() === 0) {
        return "This location doesn't exist.";
    }
    if (!isDigits($engineers) || intval($engineers) < 1) {
        return "The number of engineers must be at least 1.";
    }
    return "";
}

/**
 * Fetches a session in the same format as 'get_sessions_map' (from 'extract-sessions.php').
 *
 * @param PDO $pdo The database connection.
 * @param string $date The date of the session.
 * @return array|null The session, or null if it doesn't exist.
 */
function get_session($pdo, $date) {
    $stmt = $pdo->prepare("SELECT s.session_date, s.session_location, l.location_name, s.n_engineers, s.statistician
                           FROM sessions s
                           JOIN locations l ON s.session_location = l.location_id
                           WHERE s.session_date = ?");
    $stmt->execute([$date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { return null; }
    $datetime = new DateTime($row['session_date']);
    return [
        'location'     => $row['location_name'],
        'location_id'  => (int) $row['session_location'],
        'statistician' => (bool) $row['statistician'],
        'n_engineers'  => (int) $row['n_engineers'],
        'day'          => (int) $datetime->format('d'),
        'month'        => (int) $datetime->format('m'),
        'year'         => (int) $datetime->format('Y')
    ];
}

?>
