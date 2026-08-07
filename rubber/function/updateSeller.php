<?php
include('db.php');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header("Location: ../seller.php");
    exit();
}

if (empty($_SESSION['loc'])) {
    http_response_code(401);
    exit('Your session has expired. Please log in again.');
}

$id = (int) ($_POST['seller_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$address = trim($_POST['address'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$loc = str_replace(' ', '', $_SESSION['loc']);

if ($id <= 0 || $name === '' || $address === '') {
    header("Location: ../seller.php");
    exit();
}

$nameEsc = mysqli_real_escape_string($con, $name);
$addressEsc = mysqli_real_escape_string($con, $address);
$contactEsc = mysqli_real_escape_string($con, $contact);
$locEsc = mysqli_real_escape_string($con, $loc);

// Scope the update to the logged-in location so one branch cannot edit another's suppliers.
$query = "UPDATE rubber_seller
          SET name='$nameEsc', address='$addressEsc', contact='$contactEsc'
          WHERE id=$id AND loc='$locEsc'";

if (mysqli_query($con, $query)) {
    $_SESSION['seller'] = "successful";
    header("Location: ../seller.php");
    exit();
}

echo "ERROR: Could not update the supplier. " . mysqli_error($con);
