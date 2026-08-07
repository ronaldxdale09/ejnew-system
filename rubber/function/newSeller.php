<?php
include('db.php');

// Gate on the request method, not the submit button's name — a submit button
// disabled during the submit event is dropped from the POST data, which used
// to make this script exit silently with a white screen.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header("Location: ../seller.php");
    exit();
}

if (empty($_SESSION['loc'])) {
    http_response_code(401);
    exit('Your session has expired. Please log in again.');
}

$name = trim($_POST['name'] ?? '');
$address = trim($_POST['address'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$loc = str_replace(' ', '', $_SESSION['loc']);

if ($name === '' || $address === '') {
    header("Location: ../seller.php");
    exit();
}

$nameEsc = mysqli_real_escape_string($con, $name);
$addressEsc = mysqli_real_escape_string($con, $address);
$contactEsc = mysqli_real_escape_string($con, $contact);
$locEsc = mysqli_real_escape_string($con, $loc);

$query = "INSERT INTO rubber_seller (name,address,contact,loc)
          VALUES ('$nameEsc','$addressEsc','$contactEsc','$locEsc')";

if (mysqli_query($con, $query)) {
    $_SESSION['seller'] = "successful";
    header("Location: ../seller.php");
    exit();
}

echo "ERROR: Could not save the supplier. " . mysqli_error($con);
