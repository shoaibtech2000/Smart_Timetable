<aside class="sidebar" id="teacherSidebar">

    <!-- =====================================================
         SIDEBAR HEADER
    ====================================================== -->

    <div class="sidebar-header">

        <div class="sidebar-logo">
            👨‍🏫
        </div>


        <div class="sidebar-title">

            <h3>
                Teacher Panel
            </h3>

            <p>
                <?php
                echo htmlspecialchars(
                    $_SESSION['teacher_name'] ?? 'Teacher'
                );
                ?>
            </p>

        </div>

    </div>



    <!-- =====================================================
         SIDEBAR MENU
    ====================================================== -->

    <ul class="sidebar-menu">


        <!-- Dashboard -->

        <li>

            <a
                href="dashboard.php"
                class="<?php
                        echo basename($_SERVER['PHP_SELF']) === 'dashboard.php'
                            ? 'active'
                            : '';
                        ?>">

                🏠

                <span>
                    Dashboard
                </span>

            </a>

        </li>



        <!-- My Timetable -->

        <li>

            <a
                href="timetable.php"
                class="<?php
                        echo basename($_SERVER['PHP_SELF']) === 'timetable.php'
                            ? 'active'
                            : '';
                        ?>">

                📅

                <span>
                    My Timetable
                </span>

            </a>

        </li>



        <!-- My Courses -->

        <li>

            <a
                href="courses.php"
                class="<?php
                        echo basename($_SERVER['PHP_SELF']) === 'courses.php'
                            ? 'active'
                            : '';
                        ?>">

                📚

                <span>
                    My Courses
                </span>

            </a>

        </li>



        <!-- My Profile -->

        <li>

            <a
                href="profile.php"
                class="<?php
                        echo basename($_SERVER['PHP_SELF']) === 'profile.php'
                            ? 'active'
                            : '';
                        ?>">

                👤

                <span>
                    My Profile
                </span>

            </a>

        </li>



        <!-- Divider -->

        <li class="sidebar-divider"></li>



        <!-- Logout -->

        <li>

            <a
                href="logout.php"
                class="logout-link">

                🚪

                <span>
                    Logout
                </span>

            </a>

        </li>


    </ul>

</aside>