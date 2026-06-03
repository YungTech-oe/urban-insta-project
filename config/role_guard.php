<?php

require_once "session.php";

// PROTECT PAGE BASED ON ROLE
function requireAdmin()
{
    if ($_SESSION['admin_role'] !== 'administrator' && $_SESSION['admin_role'] !== 'editor') {
        header("Location: index.php?error=" . urlencode("You are not an admin."));
        die();
    }
}

// Allow only super admins
function requireEditor()
{
    if (!isset($_SESSION['admin_id'])) {
        header("Location: ../login.php?error=" . urlencode("Please re-login."));
        die();
    }

    if ($_SESSION['admin_role'] !== 'editor') {
        header("Location: ../index.php?error=" . urlencode("Access denied."));
        die();
    }
}
// Allow only super Same link
function requireEditorSame()
{
    if (!isset($_SESSION['admin_id'])) {
        header("Location: login.php?error=" . urlencode("Please re-login."));
        die();
    }

    if ($_SESSION['admin_role'] !== 'editor') {
        header("Location: index.php?error=" . urlencode("Access denied."));
        die();
    }
}
