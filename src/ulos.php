<?php
require "istunto.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    tarkista_csrf();
    $_SESSION = [];
    session_destroy();
}
header("Location: index.php");
