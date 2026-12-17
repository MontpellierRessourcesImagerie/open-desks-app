<?php

$monthsList = [
    '---',
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December'
];

$_TIME_START   = 14.0;
$_TIME_END     = 18.0;
$_RDV_DURATION = 1.0;

/// Base URL of the Redmine tickets. The ticket's index is appended to it.
$_REDMINE_ISSUES_URL = "https://dev.mri.cnrs.fr/issues/";

/// Link to the website where visitors can get a QR-code to enter the campus.
$_DUO_URL = "https://duo.dr13.cnrs.fr/visiteur/index";

/**
 * Generates an array of time laps between two given times.
 * The starting time is included, the ending time is not.
 * Ex: make_laps(14.0, 18.0, 0.5) => ['14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30']
 * The time is formatted as 'HH:MM', as strings.
 * 
 * @param float $start The starting time, with the decimal part representing minutes as a fraction of an hour.
 * @param float $end The ending time, with the decimal part representing minutes as a fraction of an hour.
 * @param float $duration The duration of each time lap, in hours.
 * @return array An array of time laps, formatted as 'HH:MM'.
 */
function make_laps(float $start, float $end, float $duration): array {
    $laps = [];
    
    for ($time = $start; $time < $end; $time += $duration) {
        $hours = floor($time);
        $minutes = ($time - $hours) * 60;
        $laps[] = sprintf('%02d:%02d', $hours, $minutes);
    }

    return $laps;
}

/**
 * Finds the index of the time slot (as produced by 'make_laps') containing a given time.
 * Times that are not exactly on a slot's start (ex: '14:30' with 1h slots, from an older configuration)
 * are attributed to the slot in which they fall.
 *
 * @param string $time The time to locate, formatted as 'HH:MM' or 'HH:MM:SS'.
 * @return int The index of the slot, or -1 if the time is outside of the session's hours.
 */
function slotIndexForTime(string $time): int {
    global $_TIME_START, $_TIME_END, $_RDV_DURATION;
    $parts = explode(':', $time);
    if (count($parts) < 2) { return -1; }
    $hours = (int)$parts[0] + ((int)$parts[1]) / 60.0;
    if ($hours < $_TIME_START || $hours >= $_TIME_END) { return -1; }
    return (int) floor(($hours - $_TIME_START) / $_RDV_DURATION + 1e-9);
}

/**
 * Checks that a string is a valid date formatted as 'Y-m-d'.
 *
 * @param string $dateString The string to check.
 * @return bool True if the date is valid, false otherwise.
 */
function isValidDateString($dateString) {
    if (!is_string($dateString)) { return false; }
    $date = DateTime::createFromFormat('!Y-m-d', $dateString);
    return $date !== false && $date->format('Y-m-d') === $dateString;
}

/**
 * Checks that a value only contains digits (without requiring the 'ctype' extension).
 *
 * @param mixed $value The value to check.
 * @return bool True if the value is a non-empty string of digits (or a non-negative int).
 */
function isDigits($value): bool {
    if (!is_string($value) && !is_int($value)) { return false; }
    return preg_match('/^\d+$/', (string)$value) === 1;
}

/**
 * Counts the characters of a UTF-8 string (without requiring the 'mbstring' extension).
 *
 * @param string $text The string to measure.
 * @return int The number of characters.
 */
function utf8Length(string $text): int {
    return (int) preg_match_all('/./us', $text);
}

/**
 * Sends a JSON response and stops the script.
 *
 * @param array $data The data to encode in the response.
 */
function jsonResponse(array $data) {
    if (!headers_sent()) {
        header("Content-Type: application/json");
    }
    echo json_encode($data);
    exit;
}

/**
 * Converts a value received from a form (checkbox or "true"/"false" string) to a boolean.
 *
 * @param mixed $value The value received.
 * @return bool
 */
function formBool($value) {
    if ($value === null) { return false; }
    return in_array(strtolower((string)$value), ['1', 'true', 'on', 'yes'], true);
}

/**
 * Converts a date string from 'Y-m-d' format to a litteral date string.
 * Ex: makeLitteralDate('2021-09-30') => '30 September of 2021'
 * 
 * @param string $dateString The date string to convert.
 * @return string The litteral date string.
 */
function makeLitteralDate($dateString) {
    global $monthsList;
    $date = DateTime::createFromFormat('Y-m-d', $dateString);
    
    if (!$date) {
        return "Invalid date";
    }

    $day = str_pad($date->format('d'), 2, '0', STR_PAD_LEFT);
    $monthIndex = (int)$date->format('m');
    $year = $date->format('Y');

    return "{$day} {$monthsList[$monthIndex]} of {$year}";
}

/**
 * Checks if the required fields are present in the POST request.
 * If not, it echoes an error message and returns false.
 * The error message contains all the missing fields.
 * 
 * @param array $fields The list of fields to check.
 * @return bool True if all fields are present, false otherwise.
 */
function requiredData($fields) {
    if ($fields === null) {
        return false;
    }
    $missingFields = [];

    foreach ($fields as $field) {
        if (!isset($_POST[$field])) {
            $missingFields[] = $field;
        }
    }

    if (!empty($missingFields)) {
        return false;
    }
    
    return true;
}

/**
 * Checks if it is safe to access a given file for a redirection (the desired redirection is passed by GET).
 * The file must be in the same directory as the "index.php" file.
 * (!!!) This function must be called from a safe file only.
 * 
 * @param string $target The target file to check.
 * @return bool True if the file is safe, false otherwise.
 */
function isSafeFile($target) {
    if ($target === null) {
        return true;
    }
    $r_path = realpath($target);
    $s_path = realpath(".");
    if ($r_path === false) { return false; }
    return str_starts_with($r_path, $s_path);
}

function getSafeCharsList() {
    return 'ABDEFGHJKLMNRTYabdefghjkmnqrsty123456789';
}

function generateSafeAsciiString($length) {
    $allowedChars = getSafeCharsList();
    $result = '';
    $maxIndex = strlen($allowedChars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $index = random_int(0, $maxIndex);
        $result .= $allowedChars[$index];
    }
    return $result;
}

function isSafeCharChain($inputChain) {
    $allowedChars = getSafeCharsList();
    for ($i = 0; $i < strlen($inputChain); $i++) {
        if (strpos($allowedChars, $inputChain[$i]) === false) {
            return false;
        }
    }
    return true;

}

?>