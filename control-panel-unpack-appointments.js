/**
 * Builds the blocks representing appointments ("cards").
 * Shared between the control panel and the history page of a user.
 *
 * This script expects the following global variables:
 *   - redmineURL: The base URL of the Redmine tickets (the ticket's index is appended to it).
 * And requires 'common.js' to be loaded before.
 */

/**
 * Displays the username of the connected engineer in the header.
 */
function showUsername(usrInfo) {
    let uname = document.getElementById("user-info");
    if (uname === null || usrInfo === null) { return; }
    uname.textContent = usrInfo['username'];
}

/**
 * Makes the logout button of the header functional.
 */
function bindLogoutButton() {
    let button = document.getElementById("logout");
    if (button === null) { return; }
    button.addEventListener("click", function() {
        fetch("connect-logout.php", {
            method: "POST",
            credentials: "same-origin"
        }).then(response => {
            if (response.ok) {
                window.location.href = "control-panel.php";
            }
        }).catch(error => console.error("Logout failed:", error));
    });
}

function copyDataToClipboard(data) {
    let text = data['first_name'] + " " + data['last_name'] + " - ";
    text += data['institute'] + " - \n";

    text += "Institute:" + data['institute'] + "\n";
    text += "Team:" + data['team'] + "\n";
    text += "Contact: " + data['email'] + "\n";
    if (data['want_microscopist']) { text += "Requested: a microscopist\n"; }
    if (data['want_statistician']) { text += "Requested: a statistician\n"; }
    text += "\n";
    text += "Problem description: " + data['problem_description'] + "\n\n";
    text += "=======================\n\n";

    navigator.clipboard.writeText(text)
        .then(() => {
            console.log("Data copied to clipboard.");
        })
        .catch(err => {
            console.error("Failed to copy data: ", err);
        });
}

/**
 * Checks whether a link given by a user can safely be used as a 'href'.
 * Only common protocols are allowed (prevents 'javascript:' links, for example).
 *
 * @param {String} link - The link given by the user.
 * @returns {Boolean}
 */
function isClickableLink(link) {
    return /^(https?|s?ftp):\/\//i.test(link.trim());
}

/**
 * Builds the URL of a Redmine ticket from its index.
 */
function ticketURL(ticket) {
    return redmineURL + encodeURIComponent(ticket);
}

/**
 * Builds the confirmation section of an appointment (top-right of the block).
 * Either a "Confirm presence" button or the "Was present!" mention with the engineer who validated it.
 *
 * @param {Object} data - The appointment's data. It is updated when the presence is confirmed.
 * @param {Object} options - The options given to 'createAppointmentBlock'.
 * @returns {HTMLSpanElement}
 */
function createConfirmSection(data, options) {
    let confirmSection = document.createElement("span");
    confirmSection.classList.add("confirm_section");

    if (data['has_come']) {
        confirmSection.classList.add("present");
        let checkMarkImg = document.createElement("img");
        checkMarkImg.src = "./data/medias/checkbox-circle-line.svg";
        checkMarkImg.alt = "Confirmed";
        let msgComeSpan = document.createElement("span");
        msgComeSpan.textContent = "Was present!";
        let validatorSpan = document.createElement("span");
        validatorSpan.classList.add("validated_by");
        validatorSpan.textContent = `(${data['validated_by'] || "unknown"})`;
        confirmSection.append(checkMarkImg, msgComeSpan, validatorSpan);
        confirmSection.title = "Click to copy a summary to the clipboard";
        confirmSection.addEventListener("click", function() {
            copyDataToClipboard(data);
        });
        return confirmSection;
    }

    let confirmComeButton = document.createElement("button");
    confirmComeButton.textContent = "Confirm presence";
    confirmComeButton.onclick = function () {
        const formData = new FormData();
        formData.append("id", data['id']);
        confirmComeButton.disabled = true;
        fetch("control-panel-confirm-come.php", {
            method: "POST",
            body: formData
        }).then(response => response.json())
        .then(result => {
            if (result.success) {
                // The block is rebuilt in place: the page is not reloaded, so the selected session stays the same.
                data['has_come'] = true;
                data['validated_by'] = result.validated_by;
                let block = confirmSection.closest(".appointment");
                block.replaceWith(createAppointmentBlock(data, options));
            } else {
                confirmComeButton.disabled = false;
                alert(result.msg || "Failed to confirm the presence.");
            }
        })
        .catch(error => {
            confirmComeButton.disabled = false;
            console.error("Error confirming the appointment:", error);
        });
    };
    confirmSection.appendChild(confirmComeButton);
    return confirmSection;
}

/**
 * Builds the line allowing to set the index of the Redmine ticket associated with the visit.
 * The value is saved as soon as it is modified. Clicking on the icon opens the ticket in a new tab.
 *
 * @param {Object} data - The appointment's data. It is updated when the ticket changes.
 * @returns {HTMLParagraphElement}
 */
function createTicketLine(data) {
    let ticketP = document.createElement("p");
    ticketP.classList.add("ticket_line");

    let iconLink = document.createElement("a");
    iconLink.target = "_blank";
    iconLink.rel = "noopener";
    let icon = document.createElement("img");
    icon.src = "./data/medias/redmine-icon.png";
    icon.alt = "Redmine";
    icon.classList.add("redmine_icon");
    iconLink.appendChild(icon);

    let label = document.createElement("span");
    label.classList.add("u_data");
    label.textContent = "Redmine ticket: ";

    let input = document.createElement("input");
    input.type = "number";
    input.min = "1";
    input.step = "1";
    input.placeholder = "—";
    input.classList.add("ticket_input");
    input.value = data['redmine_ticket'] === null ? "" : data['redmine_ticket'];

    function refreshIcon() {
        if (data['redmine_ticket'] === null) {
            iconLink.removeAttribute("href");
            iconLink.classList.add("no_ticket");
            iconLink.title = "No ticket associated with this visit";
        } else {
            iconLink.href = ticketURL(data['redmine_ticket']);
            iconLink.classList.remove("no_ticket");
            iconLink.title = "Open ticket #" + data['redmine_ticket'];
        }
    }
    refreshIcon();

    let status = document.createElement("span");
    status.classList.add("ticket_status");

    input.addEventListener("change", function() {
        let value = input.value.trim();
        if (value !== "" && !/^[1-9][0-9]{0,8}$/.test(value)) {
            input.classList.add("ticket_error");
            status.textContent = "❌ positive integer expected";
            return;
        }
        const formData = new FormData();
        formData.append("id", data['id']);
        formData.append("ticket", value);
        fetch("control-panel-update-ticket.php", {
            method: "POST",
            body: formData
        }).then(response => response.json())
        .then(result => {
            if (result.success) {
                data['redmine_ticket'] = result.ticket;
                input.classList.remove("ticket_error");
                status.textContent = "✔️ saved";
                setTimeout(() => { status.textContent = ""; }, 1500);
                refreshIcon();
            } else {
                input.classList.add("ticket_error");
                status.textContent = "❌ " + (result.error || "error");
            }
        })
        .catch(error => {
            input.classList.add("ticket_error");
            status.textContent = "❌ network error";
            console.error("Error updating the ticket:", error);
        });
    });

    ticketP.append(iconLink, label, input, status);
    return ticketP;
}

/**
 * Creates an HTML block corresponding to an appointment.
 * A block contains the contact info, affiliation, time, data link, Redmine ticket and problem description.
 * This block is created from a map of data.
 *
 * @param {Object} data - A map of appointment data.
 * @param {Object} options - Display options:
 *                             - showDate (Boolean): whether the date of the session is shown next to the time.
 * @returns {HTMLDivElement} - The created appointment block.
 */
function createAppointmentBlock(data, options = {}) {
    // Create main container
    let appointmentDiv = document.createElement("div");
    appointmentDiv.classList.add("appointment");

    // Contact info
    let contactP = document.createElement("p");
    contactP.classList.add("u_attr");

    let contactLabel = document.createElement("span");
    contactLabel.classList.add("u_contact");
    contactLabel.textContent = "👤 Contact: ";

    let nameSpan = document.createElement("span");
    nameSpan.classList.add("u_name");
    nameSpan.textContent = `${data['first_name']} ${data['last_name']}`;

    let emailLink = document.createElement("a");
    emailLink.href = `mailto:${data['email']}`;
    emailLink.target = "_blank";

    let emailSpan = document.createElement("span");
    emailSpan.classList.add("email");
    emailSpan.textContent = `(${data['email']})`;

    // Number of appointments of the user: opens the user's history in a new tab.
    let visitsLink = document.createElement("a");
    visitsLink.classList.add("u_visits");
    visitsLink.href = "control-panel-user-history.php?email=" + encodeURIComponent(data['email']);
    visitsLink.target = "_blank";
    visitsLink.title = "Show the history of this user";
    visitsLink.textContent = data['total_appointments'] > 1 ? `(x${data['total_appointments']})` : `(🌟)`;

    emailLink.appendChild(emailSpan);

    let confirmSection = null;
    if (!data['canceled']) {
        confirmSection = createConfirmSection(data, options);
    }
    else {
        appointmentDiv.classList.add("canceled");
    }
    contactP.append(contactLabel, nameSpan, " ", emailLink, " ", visitsLink);
    if (confirmSection !== null) { contactP.appendChild(confirmSection); }

    // Affiliation info
    let instituteP = document.createElement("p");
    instituteP.classList.add("u_attr", "institute");

    let affiliationLabel = document.createElement("span");
    affiliationLabel.classList.add("u_affiliation");
    affiliationLabel.textContent = "🏢 Affiliation: ";

    let instituteSpan = document.createElement("span");
    instituteSpan.classList.add("u_institute");
    instituteSpan.textContent = data['institute'];

    let teamSpan = document.createElement("span");
    teamSpan.classList.add("u_team");
    teamSpan.textContent = data['team'];

    instituteP.append(affiliationLabel, instituteSpan, " (", teamSpan, ")");

    // Time info
    let timeP = document.createElement("p");
    timeP.classList.add("time");
    timeP.textContent = options.showDate
        ? `🗓️ ${literalDate(data['session_id'])} — ⏰ ${data['time_start']}`
        : `⏰ ${data['time_start']}`;

    // Requests (microscopist / statistician)
    let requestsP = null;
    if (data['want_microscopist'] || data['want_statistician']) {
        requestsP = document.createElement("p");
        requestsP.classList.add("requests");
        if (data['want_microscopist']) {
            let tag = document.createElement("span");
            tag.classList.add("request_tag");
            tag.textContent = "🔬 Microscopist requested";
            requestsP.appendChild(tag);
        }
        if (data['want_statistician']) {
            let tag = document.createElement("span");
            tag.classList.add("request_tag");
            tag.textContent = "📊 Statistician requested";
            requestsP.appendChild(tag);
        }
    }

    // Data section
    let dataP = document.createElement("p");
    let dataLabel = document.createElement("span");
    dataLabel.classList.add("u_data");
    dataLabel.textContent = "📌 Data: ";

    let dataSpan = document.createElement("span");
    dataSpan.classList.add("u_link");

    if (data['images_link']) {
        if (isClickableLink(data['images_link'])) {
            let dataLink = document.createElement("a");
            dataLink.href = data['images_link'].trim();
            dataLink.target = "_blank";
            dataLink.rel = "noopener";
            dataLink.classList.add("data_link");
            dataLink.textContent = "🔗 " + data['images_link'];
            dataSpan.appendChild(dataLink);
        } else {
            // Not a web link (ex: a path on a server): displayed as plain text.
            dataSpan.classList.add("data_link");
            dataSpan.textContent = "📁 " + data['images_link'];
        }
    } else {
        dataSpan.classList.add("no_data");
        dataSpan.textContent = "🚫 no data";
    }

    dataP.append(dataLabel, dataSpan);

    // Redmine ticket
    let ticketP = createTicketLine(data);

    // Problem description
    let problemP = document.createElement("p");
    problemP.classList.add("problem");

    let problemSpan = document.createElement("span");
    problemSpan.classList.add("u_pb_description");
    problemSpan.textContent = data['problem_description'];

    problemP.appendChild(problemSpan);

    // Append all sections to the main appointment div
    appointmentDiv.append(contactP, instituteP, timeP);
    if (requestsP !== null) { appointmentDiv.appendChild(requestsP); }
    appointmentDiv.append(dataP, ticketP, problemP);

    return appointmentDiv;
}
