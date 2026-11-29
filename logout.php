<?php
session_start();

// byemhe l session
session_unset();
session_destroy();

header("Location: login.html");
exit();