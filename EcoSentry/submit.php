<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$full_name = escapeText($_POST['full_name'] ?? '');
$email = escapeText($_POST['email'] ?? '');
$phone = escapeText($_POST['phone'] ?? '');
$location = escapeText($_POST['location'] ?? '');
$categoryInput = trim($_POST['category'] ?? '');
$pickup_date = escapeText($_POST['pickup_date'] ?? '');
$message = escapeText($_POST['message'] ?? '');
$status = 'Pending';

$categoryId = 0;
if (is_numeric($categoryInput)) {
    $categoryId = (int)$categoryInput;
} else {
    $stmt = $conn->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
    $stmt->bind_param('s', $categoryInput);
    $stmt->execute();
    $stmt->bind_result($categoryIdFromName);
    if ($stmt->fetch()) {
        $categoryId = (int)$categoryIdFromName;
    }
    $stmt->close();
}

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if (!$full_name || !$email || !$phone || !$location || !$categoryId || !$pickup_date) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Please complete all required fields correctly.']);
        exit;
    }
    header('Location: index.php');
    exit;
}

$insertBooking = $conn->prepare('INSERT INTO bookings (full_name, email, phone, location, category_id, pickup_date, message, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$insertBooking->bind_param('ssssisss', $full_name, $email, $phone, $location, $categoryId, $pickup_date, $message, $status);
$insertBooking->execute();
$insertBooking->close();

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Your pickup request has been submitted successfully.']);
    exit;
}

header('Location: index.php?status=success');
exit;
