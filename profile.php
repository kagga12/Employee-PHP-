<?php

session_start();

include "db.php";

$message = "";
$messageType = "";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");
    exit;
}


/* =========================================================
   GET LOGGED-IN USER ID
========================================================= */

$user_id = (int) $_SESSION["user_id"];


/* =========================================================
   GET EMPLOYEE ID FROM USERS TABLE
========================================================= */

$userStmt = $conn->prepare(
    "SELECT employee_id
     FROM users
     WHERE id = ?
     LIMIT 1"
);

if (!$userStmt) {
    die("Database error.");
}

$userStmt->bind_param(
    "i",
    $user_id
);

$userStmt->execute();

$userResult = $userStmt->get_result();

if ($userResult->num_rows !== 1) {

    $userStmt->close();

    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}

$user = $userResult->fetch_assoc();

$userStmt->close();


/* =========================================================
   CHECK EMPLOYEE ID
========================================================= */

$employee_id = $user["employee_id"];

if (
    $employee_id === null ||
    (int) $employee_id <= 0
) {

    die("Employee profile not found.");
}

$employee_id = (int) $employee_id;


/* =========================================================
   UPDATE PROFILE
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    /* =====================================================
       GET FORM DATA
    ===================================================== */

    $first_name =
        trim($_POST["first_name"] ?? "");

    $last_name =
        trim($_POST["last_name"] ?? "");

    $phone =
        trim($_POST["phone"] ?? "");

    $emergency_contact_name =
        trim(
            $_POST["emergency_contact_name"] ?? ""
        );

    $emergency_contact_phone =
        trim(
            $_POST["emergency_contact_phone"] ?? ""
        );

    $bio =
        trim($_POST["bio"] ?? "");


    /* =====================================================
       SANITIZE INPUTS
    ===================================================== */

    $first_name =
        filter_var(
            $first_name,
            FILTER_SANITIZE_SPECIAL_CHARS
        );

    $last_name =
        filter_var(
            $last_name,
            FILTER_SANITIZE_SPECIAL_CHARS
        );

    $phone =
        filter_var(
            $phone,
            FILTER_SANITIZE_SPECIAL_CHARS
        );

    $emergency_contact_name =
        filter_var(
            $emergency_contact_name,
            FILTER_SANITIZE_SPECIAL_CHARS
        );

    $emergency_contact_phone =
        filter_var(
            $emergency_contact_phone,
            FILTER_SANITIZE_SPECIAL_CHARS
        );

    $bio =
        filter_var(
            $bio,
            FILTER_SANITIZE_SPECIAL_CHARS
        );


    /* =====================================================
       VALIDATION
    ===================================================== */

    if (
        $first_name === "" ||
        $last_name === ""
    ) {

        $message =
            "First Name and Last Name are required.";

        $messageType = "danger";

    }

    elseif (
        !preg_match(
            "/^[a-zA-Z ]+$/",
            $first_name
        )
    ) {

        $message =
            "First Name must contain letters only.";

        $messageType = "danger";

    }

    elseif (
        !preg_match(
            "/^[a-zA-Z ]+$/",
            $last_name
        )
    ) {

        $message =
            "Last Name must contain letters only.";

        $messageType = "danger";

    }

    elseif (
        $phone !== "" &&
        !preg_match(
            "/^[0-9]+$/",
            $phone
        )
    ) {

        $message =
            "Phone number must contain digits only.";

        $messageType = "danger";

    }

    elseif (
        $emergency_contact_phone !== "" &&
        !preg_match(
            "/^[0-9]+$/",
            $emergency_contact_phone
        )
    ) {

        $message =
            "Emergency contact phone must contain digits only.";

        $messageType = "danger";

    }

    elseif (
        strlen($bio) > 500
    ) {

        $message =
            "Bio cannot exceed 500 characters.";

        $messageType = "danger";

    }

    else {


        /* =================================================
           UPDATE ONLY LOGGED-IN USER'S EMPLOYEE PROFILE
        ================================================= */

        $updateStmt = $conn->prepare(
            "UPDATE employees
             SET
                first_name = ?,
                last_name = ?,
                phone = ?,
                emergency_contact_name = ?,
                emergency_contact_phone = ?,
                bio = ?
             WHERE id = ?"
        );


        if (!$updateStmt) {

            $message =
                "Database error.";

            $messageType = "danger";

        }

        else {

            $updateStmt->bind_param(
                "ssssssi",
                $first_name,
                $last_name,
                $phone,
                $emergency_contact_name,
                $emergency_contact_phone,
                $bio,
                $employee_id
            );


            if ($updateStmt->execute()) {

                $message =
                    "Profile updated successfully.";

                $messageType = "success";

            }

            else {

                $message =
                    "Unable to update profile.";

                $messageType = "danger";
            }


            $updateStmt->close();
        }
    }
}


/* =========================================================
   FETCH CURRENT EMPLOYEE DATA
========================================================= */

$employeeStmt = $conn->prepare(
    "SELECT
        id,
        first_name,
        last_name,
        phone,
        emergency_contact_name,
        emergency_contact_phone,
        bio,
        updated_at
     FROM employees
     WHERE id = ?
     LIMIT 1"
);

if (!$employeeStmt) {
    die("Database error.");
}

$employeeStmt->bind_param(
    "i",
    $employee_id
);

$employeeStmt->execute();

$employeeResult =
    $employeeStmt->get_result();


if ($employeeResult->num_rows !== 1) {

    $employeeStmt->close();

    die("Employee profile not found.");
}


$employee =
    $employeeResult->fetch_assoc();

$employeeStmt->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Employee Profile Settings - HRMS</title>

    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Custom CSS -->

    <link
        rel="stylesheet"
        href="style.css"
    >

</head>


<body>

<div class="container py-4">


    <!-- =====================================================
         NAVIGATION
    ====================================================== -->

    <nav
        class="navbar navbar-expand-lg bg-dark navbar-dark rounded-3 mb-4 px-3"
    >

        <a
            class="navbar-brand fw-bold"
            href="dashboard.php"
        >

            HRMS

        </a>


        <div class="navbar-nav ms-auto">

            <a
                class="nav-link"
                href="dashboard.php"
            >

                <i class="bi bi-speedometer2 me-1"></i>

                Dashboard

            </a>


            <a
                class="nav-link"
                href="profile.php"
            >

                <i class="bi bi-person-circle me-1"></i>

                My Profile

            </a>


            <a
                class="nav-link"
                href="logout.php"
            >

                <i class="bi bi-box-arrow-right me-1"></i>

                Logout

            </a>

        </div>

    </nav>


    <!-- =====================================================
         PAGE HEADER
    ====================================================== -->

    <div class="mb-4">

        <h1 class="fw-bold mb-1">

            Employee Profile Settings

        </h1>

        <p class="text-muted mb-0">

            View and update your personal and emergency
            contact information.

        </p>

    </div>


    <!-- =====================================================
         STATUS MESSAGE
    ====================================================== -->

    <?php if ($message !== ""): ?>

        <div
            class="alert alert-<?php
            echo htmlspecialchars($messageType);
            ?> alert-dismissible fade show"
            role="alert"
        >

            <?php if ($messageType === "success"): ?>

                <i class="bi bi-check-circle me-2"></i>

            <?php else: ?>

                <i class="bi bi-exclamation-triangle me-2"></i>

            <?php endif; ?>


            <?php

            echo htmlspecialchars($message);

            ?>


            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close"
            ></button>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         PROFILE CARD
    ====================================================== -->

    <div class="card shadow-sm border-0">


        <div class="card-header bg-primary text-white">

            <h5 class="mb-0">

                <i class="bi bi-person-gear me-2"></i>

                Personal Information

            </h5>

        </div>


        <div class="card-body p-4">


            <form
                method="POST"
                id="profileForm"
            >


                <!-- First / Last Name -->

                <div class="row">


                    <div class="col-md-6 mb-3">

                        <label
                            for="first_name"
                            class="form-label fw-semibold"
                        >

                            First Name
                            <span class="text-danger">*</span>

                        </label>


                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            class="form-control"
                            maxlength="50"
                            value="<?php
                            echo htmlspecialchars(
                                $employee["first_name"]
                            );
                            ?>"
                            required
                        >

                    </div>


                    <div class="col-md-6 mb-3">

                        <label
                            for="last_name"
                            class="form-label fw-semibold"
                        >

                            Last Name
                            <span class="text-danger">*</span>

                        </label>


                        <input
                            type="text"
                            id="last_name"
                            name="last_name"
                            class="form-control"
                            maxlength="50"
                            value="<?php
                            echo htmlspecialchars(
                                $employee["last_name"]
                            );
                            ?>"
                            required
                        >

                    </div>

                </div>


                <!-- Phone -->

                <div class="mb-3">

                    <label
                        for="phone"
                        class="form-label fw-semibold"
                    >

                        Phone

                    </label>


                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        class="form-control"
                        maxlength="20"
                        inputmode="numeric"
                        value="<?php
                        echo htmlspecialchars(
                            $employee["phone"] ?? ""
                        );
                        ?>"
                        placeholder="Enter phone number"
                    >


                    <div
                        id="phoneError"
                        class="text-danger small mt-1"
                    ></div>

                </div>


                <hr class="my-4">


                <!-- Emergency Contact -->

                <h5 class="fw-bold mb-3">

                    Emergency Contact

                </h5>


                <div class="row">


                    <div class="col-md-6 mb-3">

                        <label
                            for="emergency_contact_name"
                            class="form-label fw-semibold"
                        >

                            Emergency Contact Name

                        </label>


                        <input
                            type="text"
                            id="emergency_contact_name"
                            name="emergency_contact_name"
                            class="form-control"
                            maxlength="100"
                            value="<?php
                            echo htmlspecialchars(
                                $employee[
                                    "emergency_contact_name"
                                ] ?? ""
                            );
                            ?>"
                            placeholder="Enter contact name"
                        >

                    </div>


                    <div class="col-md-6 mb-3">

                        <label
                            for="emergency_contact_phone"
                            class="form-label fw-semibold"
                        >

                            Emergency Contact Phone

                        </label>


                        <input
                            type="text"
                            id="emergency_contact_phone"
                            name="emergency_contact_phone"
                            class="form-control"
                            maxlength="20"
                            inputmode="numeric"
                            value="<?php
                            echo htmlspecialchars(
                                $employee[
                                    "emergency_contact_phone"
                                ] ?? ""
                            );
                            ?>"
                            placeholder="Enter emergency phone"
                        >


                        <div
                            id="emergencyPhoneError"
                            class="text-danger small mt-1"
                        ></div>

                    </div>

                </div>


                <!-- Bio -->

                <div class="mb-3">

                    <label
                        for="bio"
                        class="form-label fw-semibold"
                    >

                        Bio

                    </label>


                    <textarea
                        id="bio"
                        name="bio"
                        class="form-control"
                        rows="5"
                        maxlength="500"
                        placeholder="Tell us about yourself..."
                    ><?php
                    echo htmlspecialchars(
                        $employee["bio"] ?? ""
                    );
                    ?></textarea>


                    <div
                        class="d-flex justify-content-between mt-1"
                    >

                        <small class="text-muted">

                            Maximum 500 characters

                        </small>


                        <small class="text-muted">

                            <span id="charCount">0</span>/500

                        </small>

                    </div>

                </div>


                <!-- Updated At -->

                <div class="mb-4">

                    <small class="text-muted">

                        Last updated:

                        <?php
                        echo htmlspecialchars(
                            $employee["updated_at"]
                        );
                        ?>

                    </small>

                </div>


                <!-- Button -->

                <button
                    type="submit"
                    class="btn btn-primary"
                >

                    <i class="bi bi-save me-1"></i>

                    Update Profile

                </button>


            </form>

        </div>

    </div>

</div>


<!-- Bootstrap JS -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


<script>

/* =========================================================
   ELEMENTS
========================================================= */

const phone =
    document.getElementById("phone");

const emergencyPhone =
    document.getElementById(
        "emergency_contact_phone"
    );

const phoneError =
    document.getElementById(
        "phoneError"
    );

const emergencyPhoneError =
    document.getElementById(
        "emergencyPhoneError"
    );

const bio =
    document.getElementById("bio");

const charCount =
    document.getElementById("charCount");

const profileForm =
    document.getElementById("profileForm");


/* =========================================================
   PHONE - DIGITS ONLY
========================================================= */

phone.addEventListener(
    "input",
    function () {

        this.value =
            this.value.replace(
                /\D/g,
                ""
            );

        phoneError.textContent = "";

    }
);


/* =========================================================
   EMERGENCY PHONE - DIGITS ONLY
========================================================= */

emergencyPhone.addEventListener(
    "input",
    function () {

        this.value =
            this.value.replace(
                /\D/g,
                ""
            );

        emergencyPhoneError.textContent = "";

    }
);


/* =========================================================
   BIO CHARACTER COUNTER
========================================================= */

function updateCharacterCount() {

    charCount.textContent =
        bio.value.length;

}

bio.addEventListener(
    "input",
    updateCharacterCount
);

updateCharacterCount();


/* =========================================================
   FORM VALIDATION
========================================================= */

profileForm.addEventListener(
    "submit",
    function (event) {

        let valid = true;


        /* Phone */

        if (
            phone.value !== "" &&
            !/^[0-9]+$/.test(
                phone.value
            )
        ) {

            phoneError.textContent =
                "Phone must contain digits only.";

            valid = false;

        }


        /* Emergency Phone */

        if (
            emergencyPhone.value !== "" &&
            !/^[0-9]+$/.test(
                emergencyPhone.value
            )
        ) {

            emergencyPhoneError.textContent =
                "Emergency phone must contain digits only.";

            valid = false;

        }


        if (!valid) {

            event.preventDefault();

        }

    }
);

</script>


</body>

</html>