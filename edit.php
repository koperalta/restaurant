<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);

$id = $_GET['id'] ?? null;
$row = null;

// Fetch existing data
if ($id) {
    $result = $conn->query("SELECT * FROM orders WHERE ORDER_CODE = $id");
    $row = $result->fetch_assoc();
}

// Handle Update
if (isset($_POST['update_order'])) {
    $id = $_POST['order_code'];
    $cus_name = $_POST['cus_name'];
    $status = $_POST['status'];
    $size = $_POST['size'];
    
    // Recalculate Logic
    $total_price = 50; 
    $order_details = [];

    $order_details[] = $status;
    if ($status == "Take-Out") $total_price += 20;

    $order_details[] = $size;
    if ($size == "Large") $total_price += 30;

    if (isset($_POST['cheese'])) { $total_price += 15; $order_details[] = "Cheese"; }
    if (isset($_POST['vegetables'])) { $total_price += 35; $order_details[] = "Vegetables"; }
    if (isset($_POST['meat'])) { $total_price += 55; $order_details[] = "Meat"; }

    $orders_string = implode(", ", $order_details);

    $stmt = $conn->prepare("UPDATE orders SET CUS_NAME=?, ORDERS=?, PRICE=? WHERE ORDER_CODE=?");
    $stmt->bind_param("ssii", $cus_name, $orders_string, $total_price, $id);
    $stmt->execute();
    
    header("Location: TOTAL.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<body>
    <h2>Update Order #<?php echo $id; ?></h2>
    <form action="edit.php" method="POST">
        <input type="hidden" name="order_code" value="<?php echo $row['ORDER_CODE']; ?>">
        Name: <input type="text" name="cus_name" value="<?php echo $row['CUS_NAME']; ?>"><br><br>
        
        Status: 
        <input type="radio" name="status" value="Dine-In" required> Dine-In
        <input type="radio" name="status" value="Take-Out" required> Take-Out <br><br>
        
        Size:
        <input type="radio" name="size" value="Regular" required> Regular
        <input type="radio" name="size" value="Large" required> Large <br><br>
        
        Extras:<br>
        <input type="checkbox" name="cheese" value="Cheese"> Cheese<br>
        <input type="checkbox" name="vegetables" value="Vegetables"> Vegetables<br>
        <input type="checkbox" name="meat" value="Meat"> Meat<br><br>

        <button type="submit" name="update_order">Update Order</button>
    </form>
</body>
</html>