<aside class="sidebar" id="studentSidebar">

    <!-- =====================================================
         SIDEBAR HEADER
    ====================================================== -->

    <div class="sidebar-header">

        <div class="sidebar-logo">
            🎓
        </div>

        <div class="sidebar-title">

            <h3>
                Student Panel
            </h3>

            <p>
                <?php
                echo htmlspecialchars(
                    $_SESSION['student_name'] ?? 'Student'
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
            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">

                <span>🏠</span>

                <span>
                    Dashboard
                </span>

            </a>
        </li>


        <!-- Timetable -->

        <li>
            <a href="timetable.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'timetable.php' ? 'active' : ''; ?>">

                <span>📅</span>

                <span>
                    My Timetable
                </span>

            </a>
        </li>



        <!-- Subjects -->

        <li>
            <a href="subjects.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'subjects.php' ? 'active' : ''; ?>">

                <span>📖</span>

                <span>
                    My Subjects
                </span>

            </a>
        </li>


        <!-- Profile -->

        <li>
            <a href="profile.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : ''; ?>">

                <span>👤</span>

                <span>
                    My Profile
                </span>

            </a>
        </li>


        <!-- Results -->

        <li>
            <a href="results.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'results.php' ? 'active' : ''; ?>">

                <span>📊</span>

                <span>
                    My Results
                </span>

            </a>
        </li>


        <!-- Divider -->

        <li class="sidebar-divider"></li>


        <!-- Logout -->

        <li>
            <a href="logout.php" class="logout-link">

                <span>🚪</span>

                <span>
                    Logout
                </span>

            </a>
        </li>

    </ul>

</aside>