<?php
// 1. DATABASE CONNECTION
$servername = "localhost";
$username = "root"; // Default XAMPP username
$password = "";     // Default XAMPP password
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 2. HANDLE DELETE REQUEST
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $sql = "DELETE FROM orders WHERE ORDER_CODE = $id";
    $conn->query($sql);
    header("Location: TOTAL.php"); // Refresh page to clear URL
    exit();
}

// 3. HANDLE FORM SUBMISSION (INSERT)
if (isset($_POST['submit_order'])) {
    $cus_name = $_POST['cus_name'];
    $status = $_POST['status']; // Dine-In or Take-Out
    $size = $_POST['size'];     // Regular or Large
    
    // Initialize Price
    $total_price = 50; // Base amount
    $order_details = [];

    // Status Logic
    $order_details[] = $status;
    if ($status == "Take-Out") {
        $total_price += 20;
    }

    // Size Logic
    $order_details[] = $size;
    if ($size == "Large") {
        $total_price += 30;
    }

    // Toppings Logic
    if (isset($_POST['cheese'])) {
        $total_price += 15;
        $order_details[] = "Cheese";
    }
    if (isset($_POST['vegetables'])) {
        $total_price += 35;
        $order_details[] = "Vegetables";
    }
    if (isset($_POST['meat'])) {
        $total_price += 55;
        $order_details[] = "Meat";
    }

    // Convert array of details to string
    $orders_string = implode(", ", $order_details);

    // Insert into Database
    $stmt = $conn->prepare("INSERT INTO orders (CUS_NAME, ORDERS, PRICE) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $cus_name, $orders_string, $total_price);
    
    if ($stmt->execute()) {
        echo "<p style='color:green;'>Order added successfully!</p>";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Summary</title>
    <style>
        table { border-collapse: collapse; width: 80%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .btn { text-decoration: none; padding: 5px 10px; color: white; border-radius: 3px; }
        .btn-del { background-color: #e74c3c; }
        .btn-edit { background-color: #3498db; }
        .btn-back { display:inline-block; margin-top:20px; }
    </style>
</head>
<body>

    <h2>Order Summary</h2>

    <table>
        <tr>
            <th>Order Code</th>
            <th>Customer Name</th>
            <th>Orders Details</th>
            <th>Price</th>
            <th>Actions</th>
        </tr>
        <?php
        // 4. DISPLAY TABLE CONTENTS
        $sql = "SELECT * FROM orders";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row["ORDER_CODE"] . "</td>";
                echo "<td>" . $row["CUS_NAME"] . "</td>";
                echo "<td>" . $row["ORDERS"] . "</td>";
                echo "<td>" . $row["PRICE"] . "</td>";
                echo "<td>";
                // Link to edit.php for changing, and self-link for deleting
                echo "<a href='edit.php?id=" . $row["ORDER_CODE"] . "' class='btn btn-edit'>Change</a> ";
                echo "<a href='TOTAL.php?delete=" . $row["ORDER_CODE"] . "' class='btn btn-del' onclick='return confirm(\"Are you sure?\")'>Delete</a>";
                echo "</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No orders found</td></tr>";
        }
        $conn->close();
        ?>
    </table>

    <a href="index.html" class="btn-back">Add New Order</a>

</body>
</html>