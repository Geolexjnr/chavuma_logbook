<?php
/**
 * Common Footer for all pages
 */

function displayFooter() {
    ?>
    <!-- Footer -->
    <footer class="footer-custom">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Ministry of Education</h5>
                    <p>Chavuma Day Secondary School<br>
                    Teacher Log Book System | Digital Attendance Tracking</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0">
                        &copy; <?php echo date('Y'); ?> Ministry of Education<br>
                        Chavuma Day Secondary School<br>
                        <small>Version 1.0 | Offline Mode</small>
                    </p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Local Bootstrap JS -->
    <script src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Scripts -->
    <script src="assets/js/script.js"></script>
    
    <script>
        // Auto-refresh page every 5 minutes for dashboard
        if (window.location.pathname.includes('dashboard')) {
            setTimeout(function() {
                location.reload();
            }, 300000); // 5 minutes
        }
        
        // Update current time every second
        function updateCurrentTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            
            const timeElements = document.querySelectorAll('#current-time, .current-time');
            timeElements.forEach(el => {
                if (el) el.textContent = timeString;
            });
        }
        
        // Initialize
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);
    </script>
    
    </body>
    </html>
    <?php
}
?>