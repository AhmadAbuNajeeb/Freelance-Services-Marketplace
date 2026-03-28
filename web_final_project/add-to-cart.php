<?php



require_once 'classes/Service.php';
session_start();
require_once 'db.php.inc';



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: services.php');
    exit;
}


$serviceId = isset($_POST['service_id']) ? trim($_POST['service_id']) : '';


if (empty($serviceId)) {
    $_SESSION['cart_error'] = 'Invalid service ID.';
    header('Location: services.php');
    exit;
}


$redirectUrl = 'view-service.php?id=' . $serviceId;


if (!isset($_SESSION['user'])) {
    $_SESSION['cart_error'] = 'Please log in to add services to your cart.';
    
    header('Location: login.php?redirect=' . urlencode($redirectUrl));
    exit;
}


$userId = $_SESSION['user']['id'];
$userRole = $_SESSION['user']['role'];



try {
    $stmt = $pdo->prepare("
        SELECT s.*, u.first_name, u.last_name
        FROM services s
        JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.service_id = ?
    ");
    $stmt->execute([$serviceId]);
    $serviceData = $stmt->fetch();
} catch (PDOException $e) {
    $_SESSION['cart_error'] = 'Error loading service. Please try again.';
    header('Location: ' . $redirectUrl);
    exit;
}


if (!$serviceData) {
    $_SESSION['cart_error'] = 'Service not found.';
    header('Location: services.php');
    exit;
}


if ($serviceData['status'] !== 'Active') {
    $_SESSION['cart_error'] = 'This service is no longer available.';
    header('Location: ' . $redirectUrl);
    exit;
}


if ($userId === (int) $serviceData['freelancer_id']) {
    $_SESSION['cart_error'] = 'You cannot add your own service to cart.';
    header('Location: ' . $redirectUrl);
    exit;
}


if ($userRole !== 'Client' && $userRole !== 'Freelancer') {
    $_SESSION['cart_error'] = 'Only clients can add services to cart.';
    header('Location: ' . $redirectUrl);
    exit;
}


if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}


foreach ($_SESSION['cart'] as $cartItem) {
    if ($cartItem->getServiceId() === $serviceId) {
        $_SESSION['cart_error'] = 'Service already in cart.';
        header('Location: ' . $redirectUrl);
        exit;
    }
}


$freelancerName = $serviceData['first_name'] . ' ' . $serviceData['last_name'];
$service = Service::fromDatabaseRow($serviceData, $freelancerName);


$_SESSION['cart'][] = $service;


$_SESSION['cart_count'] = count($_SESSION['cart']);


$_SESSION['cart_success'] = 'Service added to cart successfully!';


if (isset($_POST['action']) && $_POST['action'] === 'order_now') {
    header('Location: cart.php');
    exit;
}


header('Location: ' . $redirectUrl);
exit;
