<?php
// Common header for all pages
function displayHeader($pageTitle = '') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($pageTitle); ?> - Ministry of Education</title>
        <!-- Local Bootstrap CSS -->
        <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css">
        <link rel="stylesheet" href="assets/bootstrap/css/bootstrap-icons.css">
        <style>
            :root {
                --primary: <?php echo COLOR_PRIMARY; ?>;
                --secondary: <?php echo COLOR_SECONDARY; ?>;
                --light: <?php echo COLOR_LIGHT; ?>;
                --white: <?php echo COLOR_WHITE; ?>;
            }
            
            .ministry-header {
                background-color: var(--primary);
                color: var(--white);
                padding: 15px 0;
                text-align: center;
                border-bottom: 3px solid var(--secondary);
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            
            .ministry-title {
                font-size: 1.1rem;
                font-weight: bold;
                text-transform: uppercase;
                letter-spacing: 1.5px;
                margin: 0;
                color: var(--white);
            }
            
            .school-title {
                font-size: 1.5rem;
                font-weight: 600;
                margin: 8px 0 0 0;
                color: var(--white);
            }
            
            body {
                background-color: var(--light);
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                padding-top: 0;
                margin-top: 0;
            }
        </style>
    </head>
    <body>
        <!-- Ministry and School Header -->
        <div class="ministry-header">
            <div class="container">
                <p class="ministry-title">Ministry of Education</p>
                <h1 class="school-title">Chavuma Day Secondary School</h1>
                <?php if ($pageTitle): ?>
                    <p class="mb-0 mt-2" style="opacity: 0.9; font-size: 0.95rem;">
                        <i class="bi bi-journal-bookmark"></i> <?php echo htmlspecialchars($pageTitle); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    <?php
}
?>