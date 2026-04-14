<?php
session_start();
require_once 'config.php';

// Check if admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get car ID from request
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid car ID']);
    exit();
}

// Fetch car data
$result = $conn->query("SELECT * FROM cars WHERE id=$id");
$car = $result->fetch_assoc();

if (!$car) {
    http_response_code(404);
    echo json_encode(['error' => 'Car not found']);
    exit();
}

// Return car data as JSON
header('Content-Type: application/json');
echo json_encode([
    'id' => $car['id'],
    'name' => $car['name'],
    'model' => $car['model'],
    'price' => $car['price'],
    'year' => $car['year'],
    'description' => $car['description']
]);
