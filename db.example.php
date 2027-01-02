<?php
/**
 * ROJA Clinic Appointment System
 * Example database connection configuration.
 */

// Local XAMPP database settings
$host = "localhost";
$username = "root";
$password = "";
$database = "roja_clinic";

// Create database connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed. Please check your database settings.");
}

// Set character encoding
$conn->set_charset("utf8mb4");