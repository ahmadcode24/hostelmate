<?php
/**
 * HostelMate - Shared Professional Footer
 *
 * Adapts quick links automatically based on the logged-in role (Admin vs Student).
 */
$db_connected   = (isset($conn) && $conn instanceof mysqli && $conn->connect_errno === 0);
$db_status_text = $db_connected ? 'MySQL Connected' : 'MySQL Disconnected';
$is_student     = (!empty($_SESSION['role']) && $_SESSION['role'] === 'student');
?>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-grid">
                <!-- Column 1: Brand & Overview -->
                <div class="footer-col">
                    <div class="footer-brand">
                        <span class="brand-icon footer-brand-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 10.5L12 3l9 7.5"></path>
                                <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"></path>
                                <path d="M9 21v-6h6v6"></path>
                            </svg>
                        </span>
                        <span class="footer-brand-name">HostelMate</span>
                    </div>
                    <p class="footer-desc">
                        University Hostel &amp; Mess Management System for room allocation, weekly dining schedules, official notices, and student support.
                    </p>
                </div>

                <!-- Column 2: Quick Links (Role-Aware) -->
                <div class="footer-col">
                    <h4 class="footer-heading">Quick Links</h4>
                    <ul class="footer-links">
                        <?php if ($is_student): ?>
                            <li><a href="student_dashboard.php">Dashboard</a></li>
                            <li><a href="student_room_mess.php">Room &amp; Mess Menu</a></li>
                            <li><a href="student_complaints.php">Register Complaint</a></li>
                            <li><a href="student_notices.php">Notice Board</a></li>
                        <?php else: ?>
                            <li><a href="dashboard.php">Dashboard</a></li>
                            <li><a href="rooms.php">Rooms</a></li>
                            <li><a href="students.php">Students</a></li>
                            <li><a href="mess.php">Mess Menu</a></li>
                            <li><a href="notices.php">Notices</a></li>
                            <li><a href="complaints.php">Complaints</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Column 3: Contact Information -->
                <div class="footer-col">
                    <h4 class="footer-heading">Contact Information</h4>
                    <ul class="footer-contact">
                        <li>
                            <span class="contact-label">Address:</span>
                            Hostel Block, Sector H-9, Islamabad, Pakistan
                        </li>
                        <li>
                            <span class="contact-label">Phone:</span>
                            <a href="tel:+92519265100">+92 51 9265100</a>
                        </li>
                        <li>
                            <span class="contact-label">Email:</span>
                            <a href="mailto:hostel.warden@numl.edu.pk">hostel.warden@numl.edu.pk</a>
                        </li>
                        <li>
                            <span class="contact-label">Office Hours:</span>
                            Mon &ndash; Fri, 8:00 AM &ndash; 4:00 PM
                        </li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <span>&copy; <?php echo date('Y'); ?> HostelMate. All rights reserved.</span>
                <span class="footer-db-status">
                    <span class="status-dot <?php echo $db_connected ? '' : 'dot-offline'; ?>"></span>
                    <?php echo e($db_status_text); ?>
                </span>
            </div>
        </div>
    </footer>

    <script src="js/script.js"></script>
</body>
</html>
