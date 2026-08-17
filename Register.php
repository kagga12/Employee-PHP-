
<?php

session_start();

include "db.php";

$message = "";
$messageType = "";





/* =========================================================
   REGISTER NEW EMPLOYEE
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    /* =====================================================
       GET FORM DATA
    ===================================================== */

    $first_name =
        trim($_POST["first_name"] ?? "");

    $last_name =
        trim($_POST["last_name"] ?? "");

    $email =
        trim($_POST["email"] ?? "");

    $phone =
        trim($_POST["phone"] ?? "");

    $password =
        trim($_POST["password"] ?? "");

    $confirm_password =
        trim($_POST["confirm_password"] ?? "");

    $emergency_contact_name =
        trim(
            $_POST["emergency_contact_name"] ?? ""
        );

    $emergency_contact_phone =
        trim(
            $_POST["emergency_contact_phone"] ?? ""
        );

    $bio =
        trim(
            $_POST["bio"] ?? ""
        );


    /* =====================================================
       SANITIZE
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

    $email =
        filter_var(
            $email,
            FILTER_SANITIZE_EMAIL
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
        $last_name === "" ||
        $email === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {

        $message =
            "Please fill all required fields.";

        $messageType =
            "danger";

    }

    elseif (
        !preg_match(
            "/^[a-zA-Z ]+$/",
            $first_name
        )
    ) {

        $message =
            "First Name must contain letters only.";

        $messageType =
            "danger";

    }

    elseif (
        !preg_match(
            "/^[a-zA-Z ]+$/",
            $last_name
        )
    ) {

        $message =
            "Last Name must contain letters only.";

        $messageType =
            "danger";

    }

    elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $message =
            "Please enter a valid email address.";

        $messageType =
            "danger";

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

        $messageType =
            "danger";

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

        $messageType =
            "danger";

    }

    elseif (
        strlen($password) < 6
    ) {

        $message =
            "Password must contain at least 6 characters.";

        $messageType =
            "danger";

    }

    elseif (
        $password !== $confirm_password
    ) {

        $message =
            "Passwords do not match.";

        $messageType =
            "danger";

    }

    elseif (
        strlen($bio) > 500
    ) {

        $message =
            "Bio cannot exceed 500 characters.";

        $messageType =
            "danger";

    }

    else {


        /* =================================================
           CHECK EMAIL ALREADY EXISTS
        ================================================= */

        $stmt = $conn->prepare(
            "SELECT id
             FROM users
             WHERE email = ?
             LIMIT 1"
        );


        if (!$stmt) {

            $message =
                "Database error.";

            $messageType =
                "danger";

        }

        else {

            $stmt->bind_param(
                "s",
                $email
            );

            $stmt->execute();

            $result =
                $stmt->get_result();


            if ($result->num_rows > 0) {

                $message =
                    "An account with this email already exists.";

                $messageType =
                    "danger";

                $stmt->close();

            }

            else {

                $stmt->close();


                /* =============================================
                   START TRANSACTION
                ============================================= */

                $conn->begin_transaction();


                try {


                    /* =========================================
                       INSERT EMPLOYEE PROFILE
                    ========================================= */

                    $employeeStmt =
                        $conn->prepare(
                            "INSERT INTO employees
                            (
                                first_name,
                                last_name,
                                phone,
                                emergency_contact_name,
                                emergency_contact_phone,
                                bio
                            )
                            VALUES (?, ?, ?, ?, ?, ?)"
                        );


                    if (!$employeeStmt) {

                        throw new Exception(
                            "Unable to prepare employee query."
                        );
                    }


                    $employeeStmt->bind_param(
                        "ssssss",
                        $first_name,
                        $last_name,
                        $phone,
                        $emergency_contact_name,
                        $emergency_contact_phone,
                        $bio
                    );


                    if (
                        !$employeeStmt->execute()
                    ) {

                        throw new Exception(
                            "Unable to create employee profile."
                        );
                    }


                    /* =========================================
                       GET NEW EMPLOYEE ID
                    ========================================= */

                    $new_employee_id =
                        $conn->insert_id;


                    $employeeStmt->close();


                    /* =========================================
                       INSERT USER LOGIN ACCOUNT
                    ========================================= */

                    $userStmt =
                        $conn->prepare(
                            "INSERT INTO users
                            (
                                employee_id,
                                email,
                                password,
                                role
                            )
                            VALUES (?, ?, ?, 'employee')"
                        );


                    if (!$userStmt) {

                        throw new Exception(
                            "Unable to prepare user query."
                        );
                    }


                    $userStmt->bind_param(
                        "iss",
                        $new_employee_id,
                        $email,
                        $password
                    );


                    if (
                        !$userStmt->execute()
                    ) {

                        throw new Exception(
                            "Unable to create login account."
                        );
                    }


                    $userStmt->close();


                    /* =========================================
                       COMMIT
                    ========================================= */

                    $conn->commit();


                    $message =
                        "Employee added successfully! Employee ID: #"
                        . $new_employee_id;

                    $messageType =
                        "success";


                    /* =========================================
                       CLEAR FORM
                    ========================================= */

                    $_POST = [];


                }
                catch (
                    Exception $e
                ) {


                    /* =========================================
                       ROLLBACK
                    ========================================= */

                    $conn->rollback();


                    $message =
                        "Unable to add employee. Please try again.";

                    $messageType =
                        "danger";
                }

            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add New Employee - HRMS</title>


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

                <i
                    class="bi bi-speedometer2 me-1"
                ></i>

                Dashboard

            </a>


            <a
                class="nav-link"
                href="index.php"
            >

                <i
                    class="bi bi-people me-1"
                ></i>

                Employees

            </a>


            <a
                class="nav-link"
                href="logout.php"
            >

                <i
                    class="bi bi-box-arrow-right me-1"
                ></i>

                Logout

            </a>

        </div>

    </nav>


    <!-- =====================================================
         PAGE HEADER
    ====================================================== -->

    <div
        class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"
    >

        <div>

            <h1 class="fw-bold mb-1">

                Add New Employee

            </h1>


            <p class="text-muted mb-0">

                Create a new employee profile and login account.

            </p>

        </div>


        <a
            href="index.php"
            class="btn btn-outline-secondary"
        >

            <i
                class="bi bi-arrow-left me-1"
            ></i>

            Back to Employees

        </a>

    </div>


    <!-- =====================================================
         STATUS MESSAGE
    ====================================================== -->

    <?php if ($message !== ""): ?>

        <div
            class="alert alert-<?php
            echo htmlspecialchars(
                $messageType
            );
            ?> alert-dismissible fade show"
            role="alert"
        >


            <?php if (
                $messageType === "success"
            ): ?>

                <i
                    class="bi bi-check-circle me-2"
                ></i>

            <?php else: ?>

                <i
                    class="bi bi-exclamation-triangle me-2"
                ></i>

            <?php endif; ?>


            <?php

            echo htmlspecialchars(
                $message
            );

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
         REGISTER CARD
    ====================================================== -->

    <div
        class="card shadow-sm border-0"
    >


        <div
            class="card-header bg-primary text-white"
        >

            <h5 class="mb-0">

                <i
                    class="bi bi-person-plus me-2"
                ></i>

                Employee Information

            </h5>

        </div>


        <div class="card-body p-4">


            <form
                method="POST"
                id="registerForm"
            >


                <!-- =================================================
                     PERSONAL INFORMATION
                ================================================== -->

                <h5 class="fw-bold mb-3">

                    Personal Information

                </h5>


                <div class="row">


                    <!-- First Name -->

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
                            placeholder="Enter first name"
                            value="<?php
                            echo htmlspecialchars(
                                $_POST["first_name"] ?? ""
                            );
                            ?>"
                            required
                        >

                    </div>


                    <!-- Last Name -->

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
                            placeholder="Enter last name"
                            value="<?php
                            echo htmlspecialchars(
                                $_POST["last_name"] ?? ""
                            );
                            ?>"
                            required
                        >

                    </div>


                    <!-- Phone -->

                    <div class="col-md-6 mb-3">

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
                            placeholder="Enter phone number"
                            value="<?php
                            echo htmlspecialchars(
                                $_POST["phone"] ?? ""
                            );
                            ?>"
                        >

                        <div
                            id="phoneError"
                            class="text-danger small mt-1"
                        ></div>

                    </div>


                    <!-- Email -->

                    <div class="col-md-6 mb-3">

                        <label
                            for="email"
                            class="form-label fw-semibold"
                        >

                            Email Address
                            <span class="text-danger">*</span>

                        </label>


                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            maxlength="150"
                            placeholder="Enter employee email"
                            value="<?php
                            echo htmlspecialchars(
                                $_POST["email"] ?? ""
                            );
                            ?>"
                            required
                        >

                    </div>


                </div>


                <hr class="my-4">


                <!-- =================================================
                     LOGIN INFORMATION
                ================================================== -->

                <h5 class="fw-bold mb-3">

                    Login Information

                </h5>


                <div class="row">


                    <!-- Password -->

                    <div class="col-md-6 mb-3">

                        <label
                            for="password"
                            class="form-label fw-semibold"
                        >

                            Password
                            <span class="text-danger">*</span>

                        </label>


                        <div class="input-group">


                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                minlength="6"
                                placeholder="Enter password"
                                required
                            >


                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                id="togglePassword"
                            >

                                <i
                                    class="bi bi-eye"
                                    id="passwordIcon"
                                ></i>

                            </button>


                        </div>


                        <small class="text-muted">

                            Minimum 6 characters.

                        </small>

                    </div>


                    <!-- Confirm Password -->

                    <div class="col-md-6 mb-3">

                        <label
                            for="confirm_password"
                            class="form-label fw-semibold"
                        >

                            Confirm Password
                            <span class="text-danger">*</span>

                        </label>


                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-control"
                            minlength="6"
                            placeholder="Confirm password"
                            required
                        >


                        <div
                            id="passwordError"
                            class="text-danger small mt-1"
                        ></div>

                    </div>


                </div>


                <hr class="my-4">


                <!-- =================================================
                     EMERGENCY CONTACT
                ================================================== -->

                <h5 class="fw-bold mb-3">

                    Emergency Contact

                </h5>


                <div class="row">


                    <!-- Emergency Name -->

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
                            placeholder="Enter emergency contact name"
                            value="<?php
                            echo htmlspecialchars(
                                $_POST[
                                    "emergency_contact_name"
                                ] ?? ""
                            );
                            ?>"
                        >

                    </div>


                    <!-- Emergency Phone -->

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
                            placeholder="Enter emergency phone"
                            value="<?php
                            echo htmlspecialchars(
                                $_POST[
                                    "emergency_contact_phone"
                                ] ?? ""
                            );
                            ?>"
                        >

                        <div
                            id="emergencyPhoneError"
                            class="text-danger small mt-1"
                        ></div>

                    </div>


                </div>


                <!-- =================================================
                     BIO
                ================================================== -->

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
                        placeholder="Tell us about the employee..."
                    ><?php

                    echo htmlspecialchars(
                        $_POST["bio"] ?? ""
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


                <!-- =================================================
                     BUTTONS
                ================================================== -->

                <div
                    class="d-flex gap-2 flex-wrap mt-4"
                >


                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        <i
                            class="bi bi-person-plus me-1"
                        ></i>

                        Add Employee

                    </button>


                    <a
                        href="index.php"
                        class="btn btn-outline-secondary"
                    >

                        Cancel

                    </a>


                </div>


            </form>

        </div>

    </div>


</div>


<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script>

/* =========================================================
   PHONE - DIGITS ONLY
========================================================= */

const phone =
    document.getElementById("phone");

const phoneError =
    document.getElementById("phoneError");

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

const emergencyPhone =
    document.getElementById(
        "emergency_contact_phone"
    );

const emergencyPhoneError =
    document.getElementById(
        "emergencyPhoneError"
    );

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
   PASSWORD SHOW / HIDE
========================================================= */

const password =
    document.getElementById("password");

const togglePassword =
    document.getElementById("togglePassword");

const passwordIcon =
    document.getElementById("passwordIcon");


togglePassword.addEventListener(
    "click",
    function () {

        if (
            password.type === "password"
        ) {

            password.type = "text";

            passwordIcon.classList.remove(
                "bi-eye"
            );

            passwordIcon.classList.add(
                "bi-eye-slash"
            );

        }

        else {

            password.type = "password";

            passwordIcon.classList.remove(
                "bi-eye-slash"
            );

            passwordIcon.classList.add(
                "bi-eye"
            );

        }

    }
);


/* =========================================================
   PASSWORD CONFIRMATION
========================================================= */

const confirmPassword =
    document.getElementById(
        "confirm_password"
    );

const passwordError =
    document.getElementById(
        "passwordError"
    );


confirmPassword.addEventListener(
    "input",
    function () {

        if (
            password.value !==
            confirmPassword.value
        ) {

            passwordError.textContent =
                "Passwords do not match.";

        }

        else {

            passwordError.textContent =
                "";

        }

    }
);


/* =========================================================
   BIO CHARACTER COUNT
========================================================= */

const bio =
    document.getElementById("bio");

const charCount =
    document.getElementById("charCount");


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

document
    .getElementById("registerForm")
    .addEventListener(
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


            /* Password */

            if (
                password.value.length < 6
            ) {

                passwordError.textContent =
                    "Password must contain at least 6 characters.";

                valid = false;

            }


            /* Confirm Password */

            if (
                password.value !==
                confirmPassword.value
            ) {

                passwordError.textContent =
                    "Passwords do not match.";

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

