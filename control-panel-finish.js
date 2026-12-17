/**
 * Builds the control panel.
 *
 * This script expects the following global variables (received from 'control-panel.php'):
 *   - sessionData: A map of session ID (== date "yyyy-mm-dd") => session data (location, location_id, n_engineers, statistician, day, month, year).
 *   - sessionDetails: A map of session ID => list of appointments.
 *   - userData: The connected engineer.
 *   - locations: A map of location ID => location name.
 * And requires 'common.js' and 'control-panel-unpack-appointments.js' to be loaded before.
 */

/// Key used to remember the selected session when the page is reloaded.
const _SELECTED_SESSION_KEY = "od_selected_session";

/// ID of the session whose appointments are currently displayed.
let selectedSession = sessionStorage.getItem(_SELECTED_SESSION_KEY);

main();

/**
 * Checks that all the required data is available and then builds the page.
 * Starts by displaying the sessions list and the appointments, followed by the connected user and the locations.
 * The run is aborted if any of the required data is missing.
 */
function main() {
    if (typeof(sessionData) === "undefined") {
        console.error("No session data found.");
        return;
    }
    if (typeof(sessionDetails) !== "object") {
        console.error("No appointments details found.");
        return;
    }
    if (typeof(userData) !== "object") {
        console.error("No user data found.");
        return;
    }
    if (typeof(locations) !== "object") {
        console.error("No locations data found.");
        return;
    }
    renderSessions(true);
    showUsername(userData);
    bindLogoutButton();
    fetchEngineers();
    showLocations(locations, document.getElementById("location"));
}

/**
 * Fills a select element with the locations.
 * The displayed name is the location name and the value is the location ID.
 *
 * @param {Object} locs - A map of location ID => Name.
 * @param {HTMLSelectElement} target - The select element to fill.
 * @param {Number} selected - The ID of the location to select (optional).
 */
function showLocations(locs, target, selected = null) {
    target.innerHTML = "";
    for (const [id, name] of Object.entries(locs)) {
        let option = document.createElement("option");
        option.value = id;
        option.textContent = name;
        if (selected !== null && parseInt(id, 10) === selected) {
            option.selected = true;
        }
        target.appendChild(option);
    }
}

/**
 * Shows a message in one of the message boxes of the page (or hides it if the message is empty).
 *
 * @param {String} id - The ID of the box.
 * @param {String} message - The message to display.
 */
function setBox(id, message) {
    let target = document.getElementById(id);
    if (target === null) { return; }
    if (message.length > 0) {
        target.style.display = "block";
        target.textContent = message;
    } else {
        target.style.display = "none";
    }
}

function setError(errorMessage)         { setBox("errorBox", errorMessage); }
function setErrorLocation(errorMessage) { setBox("locationErrorBox", errorMessage); }

// ---------------------------------------------------------------------
// Sessions list
// ---------------------------------------------------------------------

/**
 * Returns today's date formatted as "yyyy-mm-dd" (local time).
 */
function todayString() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

/**
 * Returns the sessions' IDs in anti-chronological order (the furthest in time first).
 */
function sortedSessionIDs() {
    return Object.keys(sessionData).sort().reverse();
}

/**
 * Chooses the session displayed by default: the next upcoming session (or today's),
 * or the most recent one if there is no upcoming session.
 */
function defaultSessionID() {
    const ids = sortedSessionIDs();
    if (ids.length === 0) { return null; }
    const today = todayString();
    const upcoming = ids.filter(id => id >= today);
    return upcoming.length > 0 ? upcoming[upcoming.length - 1] : ids[0];
}

/**
 * Displays the appointments of a session and highlights its row.
 *
 * @param {String} session_id - The ID of the session to select.
 */
function selectSession(session_id) {
    selectedSession = session_id;
    sessionStorage.setItem(_SELECTED_SESSION_KEY, session_id);

    document.querySelectorAll("#sessions tbody tr").forEach(row => {
        row.classList.toggle("selected_session", row.dataset.sessionId === session_id);
    });
    reset_appointments(document.getElementById('appointments'), sessionDetails[session_id]);
}

/**
 * Scrolls the sessions' list (and only it, not the page) so that a row is visible.
 *
 * @param {HTMLTableRowElement} row - The row to show.
 */
function ensureRowVisible(row) {
    const container = document.getElementById("sessions_scroll");
    if (container === null || row === null) { return; }
    const header   = container.querySelector("thead");
    const headerH  = header ? header.offsetHeight : 0;
    const top      = row.getBoundingClientRect().top - container.getBoundingClientRect().top + container.scrollTop;
    const bottom   = top + row.offsetHeight;
    if (top - headerH < container.scrollTop) {
        container.scrollTop = top - headerH;
    } else if (bottom > container.scrollTop + container.clientHeight) {
        container.scrollTop = bottom - container.clientHeight;
    }
}

function findRow(session_id) {
    return document.querySelector(`#sessions tbody tr[data-session-id="${session_id}"]`);
}

/**
 * Clears the displayed list of appointments and then recreates it.
 * If no appointments are available, a message is displayed.
 *
 * @param {HTMLDivElement} root - The root element where the appointments will be displayed.
 * @param {Array} details - An array of appointment data.
 */
function reset_appointments(root, details) {
    root.innerHTML = "";
    if (details === undefined || details.length === 0) {
        root.innerHTML = "<div class='nothing'>🔍 No appointments for this session!</div>";
    } else {
        details.forEach(data => {
            root.appendChild(createAppointmentBlock(data));
        });
    }
}

/**
 * Sends the new values of a session to the server.
 *
 * @param {String} original - The current ID (date) of the session.
 * @param {Object} values - The new values: session_date, location, nb_engineers, statistician.
 * @returns {Promise<Object>} - The server's response.
 */
function sendSessionUpdate(original, values) {
    const formData = new FormData();
    formData.append("original_date", original);
    formData.append("session_date", values.session_date);
    formData.append("location", values.location);
    formData.append("nb_engineers", values.nb_engineers);
    formData.append("statistician", values.statistician ? "true" : "false");
    return fetch("control-panel-update-session.php", {
        method: "POST",
        body: formData
    }).then(response => response.json());
}

/**
 * Applies locally the modification of a session confirmed by the server, and refreshes the list.
 * If the date changed, the appointments follow the session.
 */
function applySessionUpdate(original, session_id, session) {
    delete sessionData[original];
    sessionData[session_id] = session;
    if (original !== session_id) {
        if (sessionDetails[original] !== undefined) {
            sessionDetails[session_id] = sessionDetails[original];
            sessionDetails[session_id].forEach(a => { a['session_id'] = session_id; });
            delete sessionDetails[original];
        }
        if (selectedSession === original) {
            selectedSession = session_id;
        }
    }
    renderSessions(false);
}

/**
 * Creates a button that doesn't trigger the selection of the row it is in.
 */
function rowButton(text, cssClass, onClick) {
    let button = document.createElement("button");
    button.textContent = text;
    button.classList.add(cssClass);
    button.addEventListener("click", (event) => {
        event.stopPropagation();
        onClick();
    });
    return button;
}

/**
 * Fills a row of the sessions' table in "display" mode.
 *
 * @param {HTMLTableRowElement} row - The row to fill.
 * @param {String} session_id - The ID of the session (== session date in the DB).
 * @param {Object} info - The session's data.
 */
function fillSessionRow(row, session_id, info) {
    row.innerHTML = "";
    row.dataset.sessionId = session_id;
    row.classList.toggle("past_session", session_id < todayString());
    row.classList.toggle("selected_session", session_id === selectedSession);

    let dateCell = row.insertCell(-1);
    dateCell.textContent = `${info['day'].toString().padStart(2, '0')} ${_MONTHS_LIST[info['month']]} ${info['year']}`;

    let locationCell = row.insertCell(-1);
    locationCell.textContent = info['location'];

    let engineersCell = row.insertCell(-1);
    engineersCell.textContent = info['n_engineers'];

    // The presence of a statistician can be toggled directly from the list.
    let statCell = row.insertCell(-1);
    statCell.classList.add("centered");
    let statBox = document.createElement("input");
    statBox.type = "checkbox";
    statBox.checked = info['statistician'];
    statBox.title = "Presence of a statistician";
    statBox.addEventListener("click", (event) => event.stopPropagation());
    statBox.addEventListener("change", () => {
        statBox.disabled = true;
        sendSessionUpdate(session_id, {
            session_date: session_id,
            location:     info['location_id'],
            nb_engineers: info['n_engineers'],
            statistician: statBox.checked
        }).then(result => {
            statBox.disabled = false;
            if (result.success) {
                setBox("sessionsErrorBox", "");
                info['statistician'] = result.session['statistician'];
            } else {
                statBox.checked = !statBox.checked;
                setBox("sessionsErrorBox", result.error || "Failed to update the session.");
            }
        }).catch(error => {
            statBox.disabled = false;
            statBox.checked = !statBox.checked;
            console.error("Error updating the session:", error);
        });
    });
    statCell.appendChild(statBox);

    let editCell = row.insertCell(-1);
    editCell.appendChild(rowButton("✏️ Edit", "btn-edit", () => editSessionRow(row, session_id, info)));

    let deleteCell = row.insertCell(-1);
    deleteCell.appendChild(rowButton("🗑️ Delete", "btn-delete", () => removeSession(session_id)));
}

/**
 * Switches a row of the sessions' table to "edit" mode: date, location, number of engineers and statistician can be modified.
 */
function editSessionRow(row, session_id, info) {
    row.innerHTML = "";
    row.classList.add("editing");

    let stop = (event) => event.stopPropagation();

    let dateInput = document.createElement("input");
    dateInput.type = "date";
    dateInput.value = session_id;
    dateInput.addEventListener("click", stop);
    row.insertCell(-1).appendChild(dateInput);

    let locSelect = document.createElement("select");
    showLocations(locations, locSelect, info['location_id']);
    locSelect.addEventListener("click", stop);
    row.insertCell(-1).appendChild(locSelect);

    let engInput = document.createElement("input");
    engInput.type = "number";
    engInput.min = "1";
    engInput.value = info['n_engineers'];
    engInput.addEventListener("click", stop);
    row.insertCell(-1).appendChild(engInput);

    let statCell = row.insertCell(-1);
    statCell.classList.add("centered");
    let statBox = document.createElement("input");
    statBox.type = "checkbox";
    statBox.checked = info['statistician'];
    statBox.addEventListener("click", stop);
    statCell.appendChild(statBox);

    row.insertCell(-1).appendChild(rowButton("💾 Save", "btn-accept", () => {
        let values = {
            session_date: dateInput.value,
            location:     locSelect.value,
            nb_engineers: engInput.value,
            statistician: statBox.checked
        };
        let error = validateLocation(values.location) || validateEngineers(values.nb_engineers);
        if (!error && values.session_date !== session_id) { error = validateDate(values.session_date); }
        if (error) {
            setBox("sessionsErrorBox", error);
            return;
        }
        if (values.session_date !== session_id && !confirm("The date of the session will change, and its appointments will be moved to the new date. Continue?")) {
            return;
        }
        sendSessionUpdate(session_id, values).then(result => {
            if (result.success) {
                setBox("sessionsErrorBox", "");
                applySessionUpdate(session_id, result.session_id, result.session);
            } else {
                setBox("sessionsErrorBox", result.error || "Failed to update the session.");
            }
        }).catch(error => console.error("Error updating the session:", error));
    }));

    row.insertCell(-1).appendChild(rowButton("✖ Cancel", "btn-cancel", () => {
        row.classList.remove("editing");
        setBox("sessionsErrorBox", "");
        fillSessionRow(row, session_id, info);
    }));
}

/**
 * Iterates through the list of sessions, creates their HTML representation and displays them.
 * The sessions are displayed in a scrollable list, in anti-chronological order.
 *
 * @param {Boolean} initial - Whether it is the first rendering of the page (the default session is then selected).
 */
function renderSessions(initial) {
    let root = document.getElementById('sessions_list');
    let previousScroll = document.getElementById("sessions_scroll")?.scrollTop ?? 0;
    root.innerHTML = "";

    const ids = sortedSessionIDs();
    if (ids.length === 0) {
        root.innerHTML = "<div class='nothing'>🔍 No session planed yet.</div>";
        reset_appointments(document.getElementById('appointments'), undefined);
        return;
    }

    let container = document.createElement("div");
    container.id = "sessions_scroll";
    root.appendChild(container);

    let table = document.createElement("table");
    table.id = "sessions";
    container.appendChild(table);

    let thead = document.createElement("thead");
    thead.innerHTML = `
        <tr>
            <th>Date</th>
            <th>Location</th>
            <th># engineers</th>
            <th class="centered">Statistician</th>
            <th>Edit</th>
            <th>Delete</th>
        </tr>
    `;
    table.appendChild(thead);

    let tbody = document.createElement("tbody");
    table.appendChild(tbody);

    ids.forEach(session_id => {
        let row = tbody.insertRow(-1);
        fillSessionRow(row, session_id, sessionData[session_id]);
        row.addEventListener("click", function() {
            if (row.classList.contains("editing")) { return; }
            selectSession(session_id);
        });
    });

    if (selectedSession === null || sessionData[selectedSession] === undefined) {
        selectedSession = defaultSessionID();
    }
    selectSession(selectedSession);

    container.scrollTop = previousScroll;
    ensureRowVisible(findRow(selectedSession));
}

// ---------------------------------------------------------------------
// Sessions creation and deletion
// ---------------------------------------------------------------------

/**
 * AJAX request to delete a session.
 *
 * @param {String} session_id - The ID of the session to delete.
 */
function removeSession(session_id) {
    if (confirm("Are you sure you want to delete this session?")) {
        const formData = new FormData();
        formData.append("session_id", session_id);

        fetch("control-panel-delete-session.php", {
            method: "POST",
            body: formData
        }).then(response => response.json())
        .then(result => {
            if (result.success) {
                delete sessionData[session_id];
                delete sessionDetails[session_id];
                if (selectedSession === session_id) { selectedSession = null; }
                renderSessions(false);
            }
        })
        .catch(error => console.error("Error deleting the session:", error));
    }
}

/**
 * AJAX request to create a new session.
 * The page is not reloaded: the new session is added to the list.
 */
function createSession(form) {
    const formData = new FormData(form);
    fetch("control-panel-confirm-session.php", {
        method: "POST",
        body: formData
    }).then(response => response.json())
    .then(result => {
        if (result.success) {
            setError("");
            sessionData[result.session_id] = result.session;
            renderSessions(false);
            ensureRowVisible(findRow(result.session_id));
            setBox("successBox", `✅ Session of the ${literalDate(result.session_id)} created.`);
            setTimeout(() => setBox("successBox", ""), 4000);
            form.reset();
        } else {
            setBox("successBox", "");
            setError(result.error || "Failed to create the session.");
        }
    })
    .catch(error => console.error("Error creating the session:", error));
}

/**
 * Validator for the date of a new session.
 * A session date must be today or later.
 *
 * @param {String} dateInput - The date of the new session.
 * @returns {String} - An error message if the date is invalid, an empty string otherwise.
 */
function validateDate(dateInput) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(dateInput)) {
        return "The date is invalid.";
    }
    if (dateInput < todayString()) {
        return "The date must be today or in the future.";
    }
    return "";
}

/**
 * Validator for the location ID of a new session.
 * A location ID must be a non-null positive integer.
 *
 * @param {String} locationInput - The location ID of the new session.
 * @returns {String} - An error message if the location ID is invalid, an empty string otherwise.
 */
function validateLocation(locationInput) {
    const locationID = parseInt(locationInput, 10);
    if (isNaN(locationID) || locationID <= 0) {
        return "The location ID is invalid";
    }
    return "";
}

/**
 * Validator for the number of engineers of a new session.
 * The number of engineers must be a non-null positive integer.
 *
 * @param {String} engineersInput - The number of engineers of the new session.
 * @returns {String} - An error message if the number of engineers is invalid, an empty string otherwise.
 */
function validateEngineers(engineersInput) {
    const engineersCount = parseInt(engineersInput, 10);
    if (isNaN(engineersCount) || engineersCount < 1) {
        return "The number of engineers must be at least 1.";
    }
    return "";
}

/**
 * Runs sequentially the validation functions for the "new session" form.
 * If any of the validation functions returns an error message, the form is not submitted.
 *
 * @returns {String} - An error message if any of the validation functions returns an error, an empty string otherwise.
 */
function validateForm() {
    let vd = validateDate(document.getElementById("session_date").value);
    if (vd.length > 0) { return vd; }
    let vl = validateLocation(document.getElementById("location").value);
    if (vl.length > 0) { return vl; }
    let ve = validateEngineers(document.getElementById("nb_engineers").value);
    if (ve.length > 0) { return ve; }
    return "";
}

// ---------------------------------------------------------------------
// Announcement and locations
// ---------------------------------------------------------------------

/**
 * AJAX request to update the announcement message shown on the main page.
 * If the message is empty, the announcement is removed.
 *
 * @param {String} message - The new announcement message.
 */
function update_announcement(message) {
    const formData = new FormData();
    formData.append("message", message);

    fetch("control-panel-update-announcement.php", {
        method: "POST",
        body: formData
    }).then(response => response.json())
    .then(result => {
        if (result.success) {
            window.location.reload();
        } else {
            setBox("announcementErrorBox", result.error || "Failed to update the announcement.");
        }
    })
    .catch(error => console.error("Error updating the announcement:", error));
}

/**
 * Validator for the name of a new location.
 * A location must be in the format "Room Name (Building Name)".
 *
 * @param {String} locationInput - The name of the new location.
 * @returns {String} - An error message if the location is invalid, an empty string otherwise.
 */
function validateNewLocation(locationInput) {
    const locationRegex = /\(.*\)$/;
    if (!locationRegex.test(locationInput)) {
        return "Location must include a place in parentheses (e.g., 'Room Marcel Doree (CRBM)').";
    }
    return "";
}

/**
 * AJAX request to add a new location to the database.
 * The location name must be in the format "Room Name (Building Name)".
 *
 * @param {String} locationName - The name of the new location.
 */
function addNewLocation(locationName) {
    const formData = new FormData();
    formData.append("location_name", locationName);
    fetch("control-panel-update-locations.php", {
        method: "POST",
        body: formData
    }).then(response => response.json())
      .then(result => {
          if (result.success) {
              window.location.reload();
          } else if (result.error) {
              setErrorLocation(result.error);
          }
      })
      .catch(error => console.error("Error updating locations list:", error));
}

// ---------------------------------------------------------------------
// Engineers
// ---------------------------------------------------------------------

/**
 * AJAX request fetching the list of engineers from the database and displays them in a table.
 * Each row contains the username, the creation date, a "revoke" button and a "delete" button.
 * The connected engineer can't delete their own account.
 */
function fetchEngineers() {
    fetch("control-panel-engineers-list.php")
        .then(response => response.json())
        .then(users => {
            const userListDiv = document.getElementById("users-list");
            userListDiv.innerHTML = "";

            if (users.length === 0) {
                userListDiv.innerHTML = "<div class='nothing'>🔍 No users yet.</div>";
                return;
            }

            let table = document.createElement("table");
            table.id = "user-table";

            let thead = document.createElement("thead");
            thead.innerHTML = `
                <tr>
                    <th>Username</th>
                    <th>Created At</th>
                    <th>Action</th>
                    <th>Delete</th>
                </tr>
            `;
            table.appendChild(thead);

            let tbody = document.createElement("tbody");
            users.forEach(user => {
                const isMe = (userData !== null) && (user.username === userData['username']);
                let row = document.createElement("tr");

                let usernameCell = document.createElement("td");
                usernameCell.textContent = user.username + (isMe ? " (you)" : "");

                let createdAtCell = document.createElement("td");
                createdAtCell.textContent = user.created_at || "N/A";

                let actionCell = document.createElement("td");
                let actionButton = document.createElement("button");
                actionButton.textContent = user.accepted ? "Revoke" : "Accept";
                actionButton.classList.add(user.accepted ? "btn-revoke" : "btn-accept");

                actionButton.addEventListener("click", function() {
                    toggleEngineer(user.username, !user.accepted);
                });

                actionCell.appendChild(actionButton);

                let deleteCell = document.createElement("td");
                let deleteButton = document.createElement("button");
                deleteButton.textContent = "🗑️ Delete";
                deleteButton.classList.add("btn-delete");

                if (isMe) {
                    deleteButton.disabled = true;
                    deleteButton.title = "You can't delete your own account.";
                } else {
                    deleteButton.addEventListener("click", function() {
                        deleteUser(user.username);
                    });
                }

                deleteCell.appendChild(deleteButton);

                row.appendChild(usernameCell);
                row.appendChild(createdAtCell);
                row.appendChild(actionCell);
                row.appendChild(deleteCell);

                tbody.appendChild(row);
            });

            table.appendChild(tbody);
            userListDiv.appendChild(table);
        })
        .catch(error => console.error("Error fetching users:", error));
}

/**
 * AJAX request to delete an engineer from the database.
 *
 * @param {String} username - The username of the engineer to delete.
 */
function deleteUser(username) {
    if (confirm(`Are you sure you want to delete ${username}?`)) {
        const formData = new FormData();
        formData.append("username", username);

        fetch("control-panel-delete-engineer.php", {
            method: "POST",
            body: formData
        }).then(response => response.json())
        .then(result => {
            if (result.success) {
                window.location.reload();
            } else if (result.error) {
                alert(result.error);
            }
        })
        .catch(error => console.error("Error deleting the user:", error));
    }
}

/**
 * AJAX request to toggle the status of an engineer.
 * Makes an engineer 'accepted' or 'revoked'.
 * The username is the primary key of the 'engineers' table.
 *
 * @param {String} username - The username of the engineer to update.
 * @param {Boolean} newStatus - The new status of the engineer.
 */
function toggleEngineer(username, newStatus) {
    const formData = new FormData();
    formData.append("username", username);
    formData.append("accepted", newStatus ? "true" : "false");

    fetch("control-panel-manage-engineers.php", {
        method: "POST",
        body: formData
    }).then(response => response.json())
      .then(result => {
          if (result.success) {
              window.location.reload();
          }
      })
      .catch(error => console.error("Error updating user status:", error));
}

// ---------------------------------------------------------------------
// Event listeners
// ---------------------------------------------------------------------

document.getElementById("button_location").addEventListener("click", function (event) {
    event.preventDefault();
    const value = document.getElementById("new_location").value;
    const errorMessage = validateNewLocation(value);
    setErrorLocation(errorMessage);
    if (errorMessage.length > 0) {
        return;
    }
    addNewLocation(value);
});

document.getElementById("new_location").addEventListener("input", function(event) {
    setErrorLocation(validateNewLocation(event.target.value));
});

document.getElementById("new_session_form").addEventListener("submit", function (event) {
    event.preventDefault();
    const errorMessage = validateForm();
    setError(errorMessage);
    if (errorMessage.length > 0) {
        return;
    }
    createSession(event.target);
});

["session_date", "location", "nb_engineers"].forEach(id => {
    document.getElementById(id).addEventListener("input", function() {
        setError(validateForm());
    });
});

document.getElementById("announcement_form").addEventListener("submit", function(event) {
    event.preventDefault();
    update_announcement(document.getElementById("announcement_text").value);
});

document.getElementById("button_announcement_update").addEventListener("click", function() {
    update_announcement(document.getElementById("announcement_text").value);
});

document.getElementById("button_announcement_remove").addEventListener("click", function() {
    update_announcement("");
});
