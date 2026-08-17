<?php

session_start();

include "db.php";

$message = "";
$messageType = "";


/* =========================================================
   IF ALREADY LOGGED IN
========================================================= */

if (isset($_SESSION["user_id"])) {

    header("Location: dashboard.php");
    exit;
}


/* =========================================================
   LOGIN PROCESS
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    /* =====================================================
       GET FORM DATA
    ===================================================== */

    $email =
        trim($_POST["email"] ?? "");

    $password =
        trim($_POST["password"] ?? "");


    /* =====================================================
       SANITIZE EMAIL
    ===================================================== */

    $email =
        filter_var(
            $email,
            FILTER_SANITIZE_EMAIL
        );


    /* =====================================================
       VALIDATION
    ===================================================== */

    if (
        $email === "" ||
        $password === ""
    ) {

        $message =
            "Please enter email and password.";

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

    else {


        /* =================================================
           FIND USER
        ================================================= */

        $stmt = $conn->prepare(
            "SELECT
                id,
                employee_id,
                email,
                password,
                role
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


            /* =============================================
               CHECK USER
            ============================================= */

            if (
                $result->num_rows !== 1
            ) {

                $message =
                    "Invalid email or password.";

                $messageType =
                    "danger";

            }

            else {

                $user =
                    $result->fetch_assoc();


                /* =========================================
                   VERIFY PASSWORD
                ========================================= */

                if (
                    $password === $user["password"]
                ) {


                    /* =====================================
                       CREATE SESSION
                    ===================================== */

                    $_SESSION["user_id"] =
                        (int) $user["id"];

                    $_SESSION["employee_id"] =
                        $user["employee_id"];

                    $_SESSION["email"] =
                        $user["email"];

                    $_SESSION["role"] =
                        $user["role"];


                    /* =====================================
                       REDIRECT
                    ===================================== */

                    header(
                        "Location: dashboard.php"
                    );

                    exit;

                }

                else {

                    $message =
                        "Invalid email or password.";

                    $messageType =
                        "danger";
                }

            }


            $stmt->close();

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

    <title>Login - HRMS</title>


    <!-- =====================================================
         BOOTSTRAP
    ====================================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- =====================================================
         BOOTSTRAP ICONS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- =====================================================
         CUSTOM CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="style.css"
    >

</head>


<body class="login-page">


<div class="login-overlay">


    <!-- =====================================================
         LOGIN CARD
    ====================================================== -->

    <div class="card login-card shadow-lg border-0">


        <!-- =================================================
             CARD BODY
        ================================================== -->

        <div class="card-body p-4 p-md-5">


            <!-- =================================================
                 LOGO / TITLE
            ================================================== -->

            <div class="text-center mb-4">


                <div class="login-icon mb-3">

                    <i class="bi bi-building"></i>

                </div>


                <h2 class="fw-bold mb-1">

                    HRMS

                </h2>


                <p class="text-muted mb-0">

                    Human Resource Management System

                </p>

            </div>


            <!-- =================================================
                 STATUS MESSAGE
            ================================================== -->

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


            <!-- =================================================
                 LOGIN FORM
            ================================================== -->

            <form
                method="POST"
                id="loginForm"
            >


                <!-- =================================================
                     EMAIL
                ================================================== -->

                <div class="mb-3">


                    <label
                        for="email"
                        class="form-label fw-semibold"
                    >

                        Email Address

                    </label>


                    <div class="input-group">


                        <span
                            class="input-group-text"
                        >

                            <i
                                class="bi bi-envelope"
                            ></i>

                        </span>


                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="Enter your email"
                            maxlength="150"
                            value="<?php
                            echo htmlspecialchars(
                                $_POST["email"] ?? ""
                            );
                            ?>"
                            required
                        >

                    </div>

                </div>


                <!-- =================================================
                     PASSWORD
                ================================================== -->

                <div class="mb-4">


                    <label
                        for="password"
                        class="form-label fw-semibold"
                    >

                        Password

                    </label>


                    <div class="input-group">


                        <span
                            class="input-group-text"
                        >

                            <i
                                class="bi bi-lock"
                            ></i>

                        </span>


                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Enter your password"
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

                </div>


                <!-- =================================================
                     LOGIN BUTTON
                ================================================== -->

                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >

                    <i
                        class="bi bi-box-arrow-in-right me-2"
                    ></i>

                    Login

                </button>


            </form>


            <!-- =================================================
                 REGISTER OPTION
            ================================================== -->

            <div class="text-center mt-3">

                <span class="text-muted">
                    Don't have an account?
                </span>

                <a
                    href="register.php"
                    class="text-decoration-none fw-semibold"
                >
                    Register
                </a>

            </div>


            <!-- =================================================
                 FOOTER
            ================================================== -->

            <div class="text-center mt-4">


                <small class="text-muted">

                    HRMS Employee Management System

                </small>

            </div>


        </div>

    </div>

</div>


<!-- =========================================================
     BOOTSTRAP JS
========================================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


<!-- =========================================================
     LOGIN JAVASCRIPT
========================================================= -->

<script>


/* =========================================================
   PASSWORD SHOW / HIDE
========================================================= */

const password =
    document.getElementById(
        "password"
    );


const togglePassword =
    document.getElementById(
        "togglePassword"
    );


const passwordIcon =
    document.getElementById(
        "passwordIcon"
    );


togglePassword.addEventListener(
    "click",
    function () {


        if (
            password.type === "password"
        ) {


            password.type =
                "text";


            passwordIcon.classList.remove(
                "bi-eye"
            );


            passwordIcon.classList.add(
                "bi-eye-slash"
            );

        }

        else {


            password.type =
                "password";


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
   LOGIN FORM VALIDATION
========================================================= */

document
    .getElementById("loginForm")
    .addEventListener(
        "submit",
        function (event) {


            const email =
                document.getElementById(
                    "email"
                ).value.trim();


            const passwordValue =
                password.value.trim();


            if (
                email === "" ||
                passwordValue === ""
            ) {

                event.preventDefault();

                alert(
                    "Please enter email and password."
                );

            }

        }
    );


</script>


</body>

</html>