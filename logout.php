<?php
session_start();

// Clear the current session values and remove the stored session.
session_unset();
session_destroy();

header("Location: login.html");
exit();
