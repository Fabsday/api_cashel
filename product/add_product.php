<?php
include 'config.php';

$name = $_POST['name'];
$price = $_POST['price'];
$desc = $_POST['description'];

$insert = mysqli_query($db, "INSERT INTO products (name, price, description) VALUES ('$name', '$price', '$desc')");

if($insert) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error"]);
}
?>