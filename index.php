<?php

include "db.php";

$message = "";
$messageType = "";


/* =========================
   Delete Success Message
========================= */

if (isset($_GET["deleted"])) {

    $message = "Employee deleted successfully.";
    $messageType = "success";

}


/* =========================
   Search Employees
========================= */

$search = trim(
    $_GET["search"] ?? ""
);


if ($search !== "") {

    $searchTerm = "%" . $search . "%";


    $stmt = $conn->prepare(
        "SELECT *
         FROM employees
         WHERE first_name LIKE ?
         OR last_name LIKE ?
         OR phone LIKE ?
         OR emergency_contact_name LIKE ?
         ORDER BY id DESC"
    );


    $stmt->bind_param(
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );


    $stmt->execute();


    $result = $stmt->get_result();

} else {


    $result = $conn->query(
        "SELECT *
         FROM employees
         ORDER BY id DESC"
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

    <title>
        HRMS - Employees
    </title>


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


    <!-- =========================
         Navigation
    ========================== -->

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
                class="nav-link active"
                href="index.php"
            >

                <i class="bi bi-people me-1"></i>

                Employees

            </a>


            <a
                class="nav-link"
                href="profile.php"
            >

                <i class="bi bi-person-circle me-1"></i>

                My Profile

            </a>

        </div>

    </nav>


    <!-- =========================
         Page Header
    ========================== -->

    <div
        class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"
    >


        <div>

            <h1 class="fw-bold mb-1">

                Employee Management

            </h1>


            <p class="text-muted mb-0">

                Add, search and manage employee profiles.

            </p>

        </div>


        <!-- =========================
             ACTION BUTTONS
        ========================== -->

        <div class="d-flex gap-2">


            <!-- ADD NEW EMPLOYEE -->

            <a
                href="register.php"
                class="btn btn-primary"
            >

                <i class="bi bi-person-plus me-1"></i>

                Add New Employee

            </a>


            <!-- SEARCH -->

            <a
                href="#searchEmployees"
                class="btn btn-outline-primary"
            >

                <i class="bi bi-search me-1"></i>

                Search

            </a>


        </div>

    </div>


    <!-- =========================
         Alert Message
    ========================== -->

    <?php if ($message !== ""): ?>

        <div
            class="alert alert-<?php
            echo htmlspecialchars($messageType);
            ?> alert-dismissible fade show"
            role="alert"
        >


            <?php if ($messageType === "success"): ?>

                <i class="bi bi-check-circle me-1"></i>

            <?php else: ?>

                <i class="bi bi-exclamation-triangle me-1"></i>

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


    <!-- =========================
         Search Employees
    ========================== -->

    <div
        id="searchEmployees"
        class="card shadow-sm border-0 mb-4"
    >


        <div class="card-header bg-white py-3">

            <h4 class="mb-0">

                <i class="bi bi-search me-2"></i>

                Search Employees

            </h4>

        </div>


        <div class="card-body">


            <form
                method="GET"
                class="row g-2"
            >


                <div class="col-md-10">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search by name, phone or emergency contact"
                        value="<?php
                        echo htmlspecialchars($search);
                        ?>"
                    >

                </div>


                <div class="col-md-2 d-grid">

                    <button
                        type="submit"
                        class="btn btn-dark"
                    >

                        <i class="bi bi-search me-1"></i>

                        Search

                    </button>

                </div>

            </form>


            <?php if ($search !== ""): ?>

                <div class="mt-3">

                    <span class="text-muted">

                        Search results for:

                    </span>


                    <strong>

                        <?php

                        echo htmlspecialchars($search);

                        ?>

                    </strong>


                    <a
                        href="index.php"
                        class="btn btn-sm btn-outline-secondary ms-2"
                    >

                        <i class="bi bi-x-circle"></i>

                        Clear

                    </a>

                </div>

            <?php endif; ?>


        </div>

    </div>


    <!-- =========================
         Employee List
    ========================== -->

    <div class="card shadow-sm border-0">


        <div class="card-header bg-white py-3">


            <div
                class="d-flex justify-content-between align-items-center"
            >


                <h4 class="mb-0">

                    <i class="bi bi-people me-2"></i>

                    Employee Profiles

                </h4>


                <span class="badge bg-primary">

                    <?php

                    echo $result
                        ? $result->num_rows
                        : 0;

                    ?>

                    Employees

                </span>

            </div>

        </div>


        <div class="card-body">


            <?php if (
                $result &&
                $result->num_rows > 0
            ): ?>


                <div class="table-responsive">


                    <table
                        class="table table-hover align-middle mb-0"
                    >


                        <thead class="table-primary">

                            <tr>

                                <th>ID</th>

                                <th>Employee</th>

                                <th>Phone</th>

                                <th>Emergency Contact</th>

                                <th>Emergency Phone</th>

                                <th>Updated At</th>

                                <th class="text-center">
                                    Actions
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php

                        while (
                            $row =
                            $result->fetch_assoc()
                        ):

                        ?>


                            <tr>


                                <!-- ID -->

                                <td>

                                    <span class="fw-semibold">

                                        <?php

                                        echo (int)$row["id"];

                                        ?>

                                    </span>

                                </td>


                                <!-- Employee -->

                                <td>

                                    <div class="fw-semibold">

                                        <?php

                                        echo htmlspecialchars(
                                            $row["first_name"] .
                                            " " .
                                            $row["last_name"]
                                        );

                                        ?>

                                    </div>


                                    <?php

                                    if (
                                        !empty($row["bio"])
                                    ):

                                    ?>

                                        <small
                                            class="text-muted"
                                        >

                                            <?php

                                            echo htmlspecialchars(
                                                mb_strimwidth(
                                                    $row["bio"],
                                                    0,
                                                    50,
                                                    "..."
                                                )
                                            );

                                            ?>

                                        </small>

                                    <?php endif; ?>

                                </td>


                                <!-- Phone -->

                                <td>

                                    <?php

                                    if (
                                        !empty($row["phone"])
                                    ) {

                                        echo htmlspecialchars(
                                            $row["phone"]
                                        );

                                    } else {

                                        echo '<span class="text-muted">
                                                Not provided
                                              </span>';

                                    }

                                    ?>

                                </td>


                                <!-- Emergency Contact -->

                                <td>

                                    <?php

                                    if (
                                        !empty(
                                            $row[
                                                "emergency_contact_name"
                                            ]
                                        )
                                    ) {

                                        echo htmlspecialchars(
                                            $row[
                                                "emergency_contact_name"
                                            ]
                                        );

                                    } else {

                                        echo '<span class="text-muted">
                                                Not provided
                                              </span>';

                                    }

                                    ?>

                                </td>


                                <!-- Emergency Phone -->

                                <td>

                                    <?php

                                    if (
                                        !empty(
                                            $row[
                                                "emergency_contact_phone"
                                            ]
                                        )
                                    ) {

                                        echo htmlspecialchars(
                                            $row[
                                                "emergency_contact_phone"
                                            ]
                                        );

                                    } else {

                                        echo '<span class="text-muted">
                                                Not provided
                                              </span>';

                                    }

                                    ?>

                                </td>


                                <!-- Updated At -->

                                <td>

                                    <small>

                                        <?php

                                        echo htmlspecialchars(
                                            $row["updated_at"]
                                        );

                                        ?>

                                    </small>

                                </td>


                                <!-- Actions -->

                                <td>

                                    <div
                                        class="d-flex justify-content-center gap-2"
                                    >


                                        <!-- View / Edit -->

                                        <a
                                            href="profile.php?id=<?php
                                            echo (int)$row["id"];
                                            ?>"
                                            class="btn btn-sm btn-primary"
                                            title="View / Edit"
                                        >

                                            <i
                                                class="bi bi-pencil-square"
                                            ></i>

                                            View / Edit

                                        </a>


                                        <!-- Delete -->

                                        <a
                                            href="delete.php?id=<?php
                                            echo (int)$row["id"];
                                            ?>"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Delete"
                                            onclick="return confirm('Are you sure you want to delete this employee?');"
                                        >

                                            <i
                                                class="bi bi-trash"
                                            ></i>

                                        </a>


                                    </div>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                        </tbody>

                    </table>

                </div>


            <?php else: ?>


                <!-- =========================
                     EMPTY STATE
                ========================== -->

                <div class="text-center py-5">


                    <div class="display-5 mb-3">

                        👥

                    </div>


                    <h5>

                        No employee profiles found

                    </h5>


                    <p class="text-muted">

                        Add a new employee or try a different search.

                    </p>


                    <!-- ADD NEW EMPLOYEE -->

                    <a
                        href="register.php"
                        class="btn btn-primary mt-2"
                    >

                        <i class="bi bi-person-plus me-1"></i>

                        Add New Employee

                    </a>


                </div>


            <?php endif; ?>


        </div>

    </div>


</div>


<!-- =========================
     Bootstrap JavaScript
========================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>