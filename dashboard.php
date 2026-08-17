
<?php

session_start();

include "db.php";


/* =========================================================
   CHECK LOGIN
========================================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");
    exit;

}


/* =========================================================
   SESSION DETAILS
========================================================= */

$user_id = (int) $_SESSION["user_id"];

$role = $_SESSION["role"] ?? "employee";


/* =========================================================
   GET LOGGED-IN USER
========================================================= */

$stmt = $conn->prepare(
    "SELECT
        u.id,
        u.employee_id,
        u.email,
        u.role,
        e.first_name,
        e.last_name
     FROM users u
     LEFT JOIN employees e
        ON u.employee_id = e.id
     WHERE u.id = ?"
);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$result = $stmt->get_result();

$user = $result->fetch_assoc();

$stmt->close();


if (!$user) {

    session_destroy();

    header("Location: login.php");
    exit;

}


/* =========================================================
   EMPLOYEE DASHBOARD
========================================================= */

if ($role === "employee") {

    $employee_id = (int) $user["employee_id"];


    if ($employee_id <= 0) {

        die("Employee profile is not linked to this account.");

    }


    $stmt = $conn->prepare(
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
         WHERE id = ?"
    );

    $stmt->bind_param(
        "i",
        $employee_id
    );

    $stmt->execute();

    $employeeResult = $stmt->get_result();

    $employee = $employeeResult->fetch_assoc();

    $stmt->close();


    if (!$employee) {

        die("Employee profile not found.");

    }

}


/* =========================================================
   HR DASHBOARD STATISTICS
========================================================= */

if ($role === "hr") {


    /* Total Employees */

    $totalResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM employees"
    );

    $totalEmployees =
        $totalResult->fetch_assoc()["total"];


    /* Employees With Phone */

    $phoneResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM employees
         WHERE phone IS NOT NULL
         AND phone != ''"
    );

    $totalWithPhone =
        $phoneResult->fetch_assoc()["total"];


    /* Emergency Contacts */

    $emergencyResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM employees
         WHERE emergency_contact_name IS NOT NULL
         AND emergency_contact_name != ''"
    );

    $totalEmergencyContacts =
        $emergencyResult->fetch_assoc()["total"];


    /* Recent Employees */

    $recentEmployees = $conn->query(
        "SELECT
            id,
            first_name,
            last_name,
            phone,
            emergency_contact_name,
            updated_at
         FROM employees
         ORDER BY id DESC
         LIMIT 5"
    );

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

    <title>HRMS Dashboard</title>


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


    <style>

        body {
            background: #f5f7fb;
        }


        .dashboard-wrapper {
            max-width: 1200px;
            margin: auto;
        }


        /* =====================================================
           NAVBAR
        ===================================================== */

        .hrms-navbar {
            background: #212529;
            border-radius: 15px;
            padding: 14px 22px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.08);
        }


        .hrms-brand {
            font-size: 22px;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }


        .hrms-brand:hover {
            color: white;
        }


        .navbar-links {
            display: flex;
            gap: 8px;
            align-items: center;
        }


        .navbar-links a {
            color: #ced4da;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 8px;
            transition: 0.2s;
        }


        .navbar-links a:hover,
        .navbar-links a.active {
            background: #343a40;
            color: white;
        }


        /* =====================================================
           WELCOME SECTION
        ===================================================== */

        .welcome-card {
            background: white;
            border-radius: 18px;
            padding: 30px;
            margin-top: 28px;
            margin-bottom: 24px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
            border: 1px solid #edf0f4;
        }


        .welcome-icon {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: #0d6efd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
        }


        .welcome-card h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }


        .welcome-card p {
            color: #6c757d;
            margin: 0;
        }


        /* =====================================================
           EMPLOYEE CARDS
        ===================================================== */

        .dashboard-card {
            background: white;
            border-radius: 18px;
            padding: 25px;
            height: 100%;
            border: 1px solid #edf0f4;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: 0.2s;
        }


        .dashboard-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }


        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #eef4ff;
            color: #0d6efd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            margin-bottom: 18px;
        }


        .dashboard-card h3 {
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 15px;
        }


        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }


        .info-row:last-child {
            border-bottom: none;
        }


        .info-label {
            color: #6c757d;
        }


        .info-value {
            font-weight: 600;
            color: #212529;
        }


        /* =====================================================
           PROFILE BUTTON
        ===================================================== */

        .profile-btn {
            margin-top: 18px;
            width: 100%;
            padding: 11px;
            border-radius: 10px;
            font-weight: 600;
        }


        /* =====================================================
           STATISTICS
        ===================================================== */

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 25px;
            border: 1px solid #edf0f4;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }


        .stat-number {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 3px;
        }


        .stat-label {
            color: #6c757d;
        }


        /* =====================================================
           SECTION TITLE
        ===================================================== */

        .section-title {
            font-weight: 700;
            margin-top: 30px;
            margin-bottom: 18px;
        }


        /* =====================================================
           TABLE
        ===================================================== */

        .table-card {
            background: white;
            border-radius: 18px;
            padding: 20px;
            border: 1px solid #edf0f4;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            overflow-x: auto;
        }


        table {
            width: 100%;
            border-collapse: collapse;
        }


        th {
            background: #f8f9fa;
            padding: 13px;
            text-align: left;
            font-size: 14px;
            color: #495057;
        }


        td {
            padding: 13px;
            border-top: 1px solid #eee;
            font-size: 14px;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            .navbar-links {
                margin-top: 12px;
                flex-wrap: wrap;
            }


            .welcome-card {
                padding: 22px;
            }


            .welcome-card h1 {
                font-size: 23px;
            }

        }

    </style>

</head>


<body>


<div class="container py-4 dashboard-wrapper">


    <!-- =====================================================
         NAVBAR
    ====================================================== -->

    <nav class="hrms-navbar">


        <div class="d-flex justify-content-between align-items-center flex-wrap">


            <a
                href="dashboard.php"
                class="hrms-brand"
            >

                <i class="bi bi-building me-2"></i>

                HRMS

            </a>


            <div class="navbar-links">


                <a
                    href="dashboard.php"
                    class="active"
                >

                    <i class="bi bi-speedometer2 me-1"></i>

                    Dashboard

                </a>


                <?php if ($role === "employee"): ?>

                    <a href="profile.php">

                        <i class="bi bi-person-circle me-1"></i>

                        My Profile

                    </a>

                <?php endif; ?>


                <?php if ($role === "hr"): ?>

                    <a href="index.php">

                        <i class="bi bi-people me-1"></i>

                        Employees

                    </a>

                <?php endif; ?>


                <a href="logout.php">

                    <i class="bi bi-box-arrow-right me-1"></i>

                    Logout

                </a>


            </div>

        </div>

    </nav>



    <!-- =====================================================
         EMPLOYEE DASHBOARD
    ====================================================== -->

    <?php if ($role === "employee"): ?>


        <!-- Welcome -->

        <div class="welcome-card">


            <div class="d-flex align-items-center gap-3">


                <div class="welcome-icon">

                    <i class="bi bi-person"></i>

                </div>


                <div>

                    <h1>

                        Welcome,

                        <?php
                        echo htmlspecialchars(
                            $employee["first_name"]
                            . " "
                            . $employee["last_name"]
                        );
                        ?>

                    </h1>


                    <p>

                        You are logged in as an Employee.

                    </p>

                </div>

            </div>

        </div>



        <!-- Employee Cards -->

        <div class="row g-4">


            <!-- =================================================
                 PROFILE
            ================================================== -->

            <div class="col-lg-6">


                <div class="dashboard-card">


                    <div class="card-icon">

                        <i class="bi bi-person-vcard"></i>

                    </div>


                    <h3>

                        My Profile

                    </h3>


                    <div class="info-row">

                        <span class="info-label">

                            Employee ID

                        </span>

                        <span class="info-value">

                            #

                            <?php
                            echo (int)
                                $employee["id"];
                            ?>

                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">

                            Full Name

                        </span>

                        <span class="info-value">

                            <?php
                            echo htmlspecialchars(
                                $employee["first_name"]
                                . " "
                                . $employee["last_name"]
                            );
                            ?>

                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">

                            Phone

                        </span>

                        <span class="info-value">

                            <?php

                            echo !empty(
                                $employee["phone"]
                            )
                                ? htmlspecialchars(
                                    $employee["phone"]
                                )
                                : "Not Provided";

                            ?>

                        </span>

                    </div>


                    <a
                        href="profile.php"
                        class="btn btn-primary profile-btn"
                    >

                        <i class="bi bi-pencil-square me-2"></i>

                        View / Update My Profile

                    </a>


                </div>

            </div>



            <!-- =================================================
                 EMERGENCY CONTACT
            ================================================== -->

            <div class="col-lg-6">


                <div class="dashboard-card">


                    <div class="card-icon">

                        <i class="bi bi-telephone-plus"></i>

                    </div>


                    <h3>

                        Emergency Contact

                    </h3>


                    <div class="info-row">

                        <span class="info-label">

                            Contact Name

                        </span>


                        <span class="info-value">

                            <?php

                            echo !empty(
                                $employee[
                                    "emergency_contact_name"
                                ]
                            )
                                ? htmlspecialchars(
                                    $employee[
                                        "emergency_contact_name"
                                    ]
                                )
                                : "Not Provided";

                            ?>

                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">

                            Phone

                        </span>


                        <span class="info-value">

                            <?php

                            echo !empty(
                                $employee[
                                    "emergency_contact_phone"
                                ]
                            )
                                ? htmlspecialchars(
                                    $employee[
                                        "emergency_contact_phone"
                                    ]
                                )
                                : "Not Provided";

                            ?>

                        </span>

                    </div>


                    <div class="mt-4 text-muted">

                        <i class="bi bi-info-circle me-1"></i>

                        Keep your emergency contact information
                        up to date.

                    </div>


                </div>

            </div>



            <!-- =================================================
                 LAST UPDATED
            ================================================== -->

            <div class="col-12">


                <div class="dashboard-card">


                    <div class="d-flex align-items-center gap-3">


                        <div class="card-icon mb-0">

                            <i class="bi bi-clock-history"></i>

                        </div>


                        <div>

                            <h3 class="mb-1">

                                Profile Last Updated

                            </h3>


                            <p class="text-muted mb-0">

                                <?php
                                echo htmlspecialchars(
                                    $employee["updated_at"]
                                );
                                ?>

                            </p>

                        </div>

                    </div>


                </div>

            </div>


        </div>



    <!-- =====================================================
         HR DASHBOARD
    ====================================================== -->

    <?php elseif ($role === "hr"): ?>


        <!-- Welcome -->

        <div class="welcome-card">


            <div class="d-flex align-items-center gap-3">


                <div class="welcome-icon">

                    <i class="bi bi-person-badge"></i>

                </div>


                <div>

                    <h1>

                        Welcome, HR Administrator

                    </h1>


                    <p>

                        Manage employee profiles and information
                        from your dashboard.

                    </p>

                </div>

            </div>

        </div>



        <!-- Statistics -->

        <div class="row g-4">


            <div class="col-md-4">


                <div class="stat-card">


                    <div class="card-icon">

                        <i class="bi bi-people"></i>

                    </div>


                    <div class="stat-number">

                        <?php
                        echo (int)
                            $totalEmployees;
                        ?>

                    </div>


                    <div class="stat-label">

                        Total Employees

                    </div>

                </div>

            </div>



            <div class="col-md-4">


                <div class="stat-card">


                    <div class="card-icon">

                        <i class="bi bi-telephone"></i>

                    </div>


                    <div class="stat-number">

                        <?php
                        echo (int)
                            $totalWithPhone;
                        ?>

                    </div>


                    <div class="stat-label">

                        Profiles With Phone

                    </div>

                </div>

            </div>



            <div class="col-md-4">


                <div class="stat-card">


                    <div class="card-icon">

                        <i class="bi bi-person-hearts"></i>

                    </div>


                    <div class="stat-number">

                        <?php
                        echo (int)
                            $totalEmergencyContacts;
                        ?>

                    </div>


                    <div class="stat-label">

                        Emergency Contacts

                    </div>

                </div>

            </div>


        </div>



        <!-- Employee Management -->

        <h2 class="section-title">

            Employee Management

        </h2>


        <div class="dashboard-card">


            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">


                <div>

                    <h3 class="mb-1">

                        Employee Profiles

                    </h3>


                    <p class="text-muted mb-0">

                        View and manage all employee profiles.

                    </p>

                </div>


                <a
                    href="index.php"
                    class="btn btn-primary"
                >

                    <i class="bi bi-people me-2"></i>

                    View All Employees

                </a>


            </div>


        </div>



        <!-- Recent Employees -->

        <h2 class="section-title">

            Recent Employee Profiles

        </h2>


        <?php if (
            $recentEmployees &&
            $recentEmployees->num_rows > 0
        ): ?>


            <div class="table-card">


                <table>


                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Name</th>

                            <th>Phone</th>

                            <th>Emergency Contact</th>

                            <th>Last Updated</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>


                        <?php

                        while (
                            $row =
                            $recentEmployees->fetch_assoc()
                        ):

                        ?>


                            <tr>


                                <td>

                                    #

                                    <?php
                                    echo (int)
                                        $row["id"];
                                    ?>

                                </td>


                                <td>

                                    <strong>

                                        <?php

                                        echo htmlspecialchars(
                                            $row["first_name"]
                                            . " "
                                            . $row["last_name"]
                                        );

                                        ?>

                                    </strong>

                                </td>


                                <td>

                                    <?php

                                    echo !empty(
                                        $row["phone"]
                                    )
                                        ? htmlspecialchars(
                                            $row["phone"]
                                        )
                                        : "Not Provided";

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo !empty(
                                        $row[
                                            "emergency_contact_name"
                                        ]
                                    )
                                        ? htmlspecialchars(
                                            $row[
                                                "emergency_contact_name"
                                            ]
                                        )
                                        : "Not Provided";

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo htmlspecialchars(
                                        $row["updated_at"]
                                    );

                                    ?>

                                </td>


                                <td>

                                    <a
                                        href="profile.php?id=<?php
                                        echo (int)
                                            $row["id"];
                                        ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >

                                        <i class="bi bi-eye me-1"></i>

                                        View

                                    </a>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    </tbody>


                </table>


            </div>


        <?php else: ?>


            <div class="dashboard-card">

                <p class="text-muted mb-0">

                    No employee profiles found.

                </p>

            </div>


        <?php endif; ?>


    <?php endif; ?>


</div>


</body>

</html>

