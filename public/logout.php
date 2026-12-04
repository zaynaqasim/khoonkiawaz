<?php
// Log out (FR-3). POST only, so another site cannot log users out with a link.
require __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed');
}
logout_user();
flash('You are logged out.');
redirect('index.php');
