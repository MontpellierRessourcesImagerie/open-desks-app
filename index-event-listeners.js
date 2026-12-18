/**
     * A first name is valid if it contains only letters, spaces, hyphens and apostrophes.
     */
function isValidFirstName(name) {
    const regex = /^[a-zA-Z\u00C0-\u024F\u1E00-\u1EFF]([a-zA-Z\u00C0-\u024F\u1E00-\u1EFF\-\s']*[a-zA-Z\u00C0-\u024F\u1E00-\u1EFF])?$/u;
    return regex.test(name);
}

/**
 * Checks if the email address is valid.
 */
function isValidEmail(email) {
    const regex = /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|.(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
    return email.match(regex);
}

/**
 * Verifies if the string contains at least one alphanumeric character.
 */
function containsSomething(str) {
    return /[a-zA-Z0-9]/.test(str);
}

/**
 * Verifies that the text is not empty and contains at most 'sz' characters.
 */
function validReason(str, sz) {
    return containsSomething(str) && str.length <= sz;
}

/**
 * Checks if the time is in the format 'hh:mm'.
 */
function isValidTime(time_txt) {
    const timeRegex = /^\d{2}:\d{2}$/;
    return timeRegex.test(time_txt);
}

/**
 * Checks if the link to the data is acceptable.
 * Any kind of link or path is accepted (FileSender, SFTP, cloud shares, ...): it just can't be empty or too long.
 * If the user comes with a USB drive, no link is required.
 */
function isValidURL(url, no_data) {
    if (no_data) { return true; }
    const trimmed = url.trim();
    return trimmed.length > 0 && trimmed.length <= 255;
}

function validateForm() {
    let first_name = document.getElementById('first_name').value;
    let last_name  = document.getElementById('last_name').value;
    let email      = document.getElementById('email').value;
    let team       = document.getElementById('team').value;
    let institute  = document.getElementById('institute').value;
    let app_time   = document.getElementById('appointmentTime').value;
    let reason     = document.getElementById('reason').value;
    let fs_link    = document.getElementById('dataLink').value;
    let no_d       = document.getElementById('noData').checked;
    let honey_pot  = document.getElementById('company').value;

    if (!isValidFirstName(first_name)) { return "First name missing."; }
    if (!isValidFirstName(last_name))  { return "Last name missing."; }
    if (!isValidEmail(email))          { return "E-mail address missing or mis-formatted."; }
    if (!containsSomething(team))      { return "Team name empty or invalid."; }
    if (!containsSomething(institute)) { return "Institute name empty or invalid."; }
    if (!validReason(reason, 8192))    { return "Problem description missing or too long."; }
    if (!isValidTime(app_time))        { return "Invalid time slot selected."; }
    if (!isValidURL(fs_link, no_d))    { return "Missing data link. Check 'I will come with a USB drive' if this is intended."; }
    if (containsSomething(honey_pot))  { return "You are a robot."; }

    return "";
}

/**
 * Shows a modal popup. It is closed by its button or by clicking outside of it.
 *
 * @param {String} id - The ID of the modal's backdrop element.
 */
function showModal(id) {
    let modal = document.getElementById(id);
    if (modal === null) { return; }
    modal.classList.add("shown");
}

function hideModal(id) {
    let modal = document.getElementById(id);
    if (modal === null) { return; }
    modal.classList.remove("shown");
}

document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll(".modal_backdrop").forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) { hideModal(modal.id); }
        });
        modal.querySelectorAll("button").forEach((btn) => {
            btn.addEventListener('click', () => hideModal(modal.id));
        });
    });

    // No upcoming session: the booking form is not displayed.
    if (document.getElementById('booking_form') === null) { return; }

    document.getElementById('first_name').addEventListener('input', (event) => {
        let t = event.target;
        t.style.backgroundColor = isValidFirstName(t.value) ? "#ffffffff" : _ERROR_COLOR;
    });

    document.getElementById('last_name').addEventListener('input', (event) => {
        let t = event.target;
        let val = t.value.toUpperCase();
        t.value = val;
        t.style.backgroundColor = isValidFirstName(val) ? "#ffffffff" : _ERROR_COLOR;
    });

    document.getElementById('email').addEventListener('input', (event) => {
        let t = event.target;
        t.style.backgroundColor = isValidEmail(t.value) ? "#ffffffff" : _ERROR_COLOR;
    });

    document.getElementById('reason').addEventListener('input', (event) => {
        let t = event.target;
        t.style.backgroundColor = validReason(t.value, 8192) ? "#ffffffff" : _ERROR_COLOR;
    });

    document.getElementById('team').addEventListener('input', (event) => {
        let t = event.target;
        t.style.backgroundColor = containsSomething(t.value) ? "#ffffffff" : _ERROR_COLOR;
    });

    document.getElementById('institute').addEventListener('input', (event) => {
        let t = event.target;
        t.style.backgroundColor = containsSomething(t.value) ? "#ffffffff" : _ERROR_COLOR;
    });

    document.getElementById('dataLink').addEventListener('input', (event) => {
        let t = event.target;
        let no_d = document.getElementById('noData').checked;
        t.style.backgroundColor = isValidURL(t.value, no_d) ? "#ffffffff" : _ERROR_COLOR;
    });

    document.getElementById('noData').addEventListener('change', (event) => {
        let t = event.target;
        let dl = document.getElementById('dataLink');
        let dl_lbl = document.getElementById('lbl_data_link');
        dl.disabled = t.checked;
        if (t.checked) {
            showModal("usb_modal");
            dl.style.backgroundColor = "#eeeeeeff";
            dl_lbl.style.opacity = "0.3";
        } else {
            dl.style.backgroundColor = isValidURL(dl.value, t.checked) ? "#ffffffff" : _ERROR_COLOR;
            dl_lbl.style.opacity = "1.0";
        }
    });

    document.getElementById('booking_form').addEventListener('submit', function(event) {
        event.preventDefault();
        let err = document.getElementById("sub_failed");
        let v = validateForm();

        if (v === "") {
            err.style.display = "none";
            // Users who are not on the campus need a QR-code to enter: the page to get it is opened right away.
            if (!document.getElementById('notFromCampus').checked) {
                window.open(document.getElementById('duo_link').href, "_blank");
            }
            document.getElementById('booking_form').submit();
        } else {
            err.style.display = "block";
            err.innerHTML = "A required field is either missing or incorrect: " + v;
        }
    });

    remove_scripts([
        'php_sessions_data', 
        'common-js',
        'finish-js',
        'events-js'
    ]);
});
