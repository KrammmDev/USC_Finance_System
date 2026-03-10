<?php

$conn = new mysqli("localhost", "root", "", "usc_membershipfee");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>