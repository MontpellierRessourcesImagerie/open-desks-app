/**
 * Displays the result of a sign-up request (received from 'signup-confirm.php' in the variable 'validity').
 * | -1: invalid data
 * |  0: request received
 * |  1: account already requested
 */
document.addEventListener("DOMContentLoaded", function () {
    const box = document.getElementById("signup_result");
    if (box === null || typeof(validity) !== "object") { return; }

    const classes = { "-1": "error", "0": "success", "1": "info" };
    box.className = "msg_box " + (classes[String(validity.status)] || "info");
    box.textContent = validity.message;
});
