<?php
// Route production logout through the shared root handler so the PostgreSQL
// session and the shared authentication cookie are invalidated consistently.
require_once __DIR__ . '/../../../logout.php';
exit;
