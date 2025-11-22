<?php
// --- 1. DATABASE CONNECTION ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurant";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// --- 2. HANDLE DELETE ---
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM orders WHERE ORDER_CODE = $id");
    header("Location: TOTAL.php"); // Refresh to clear URL
    exit();
}

// --- 3. HANDLE INSERT (NEW ORDER) ---
if (isset($_POST['submit_order'])) {
    $cus_name = $_POST['cus_name'];
    $status = $_POST['status'];
    $size = $_POST['size'];
    
    // Calculation Logic
    $total_price = 50; 
    $order_details = [];
    $order_details[] = $status;
    if ($status == "Take-Out") { $total_price += 20; }

    $order_details[] = $size;
    if ($size == "Large") { $total_price += 30; }

    if (isset($_POST['cheese'])) { $total_price += 15; $order_details[] = "Cheese"; }
    if (isset($_POST['vegetables'])) { $total_price += 35; $order_details[] = "Vegetables"; }
    if (isset($_POST['meat'])) { $total_price += 55; $order_details[] = "Meat"; }

    $orders_string = implode(", ", $order_details);

    $stmt = $conn->prepare("INSERT INTO orders (CUS_NAME, ORDERS, PRICE) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $cus_name, $orders_string, $total_price);
    $stmt->execute();
    $stmt->close();
}

// --- 4. HANDLE UPDATE (EXISTING ORDER) ---
if (isset($_POST['update_order'])) {
    $id = $_POST['order_code'];
    $cus_name = $_POST['cus_name'];
    $status = $_POST['status'];
    $size = $_POST['size'];

    // Re-Calculation Logic
    $total_price = 50; 
    $order_details = [];
    $order_details[] = $status;
    if ($status == "Take-Out") { $total_price += 20; }

    $order_details[] = $size;
    if ($size == "Large") { $total_price += 30; }

    if (isset($_POST['cheese'])) { $total_price += 15; $order_details[] = "Cheese"; }
    if (isset($_POST['vegetables'])) { $total_price += 35; $order_details[] = "Vegetables"; }
    if (isset($_POST['meat'])) { $total_price += 55; $order_details[] = "Meat"; }

    $orders_string = implode(", ", $order_details);

    $stmt = $conn->prepare("UPDATE orders SET CUS_NAME=?, ORDERS=?, PRICE=? WHERE ORDER_CODE=?");
    $stmt->bind_param("ssii", $cus_name, $orders_string, $total_price, $id);
    $stmt->execute();
    $stmt->close();
    
    // Redirect to self to clear POST data and return to table view
    header("Location: TOTAL.php");
    exit();
}

// --- 5. CHECK IF EDIT MODE IS ACTIVE ---
$edit_mode = false;
$row_to_edit = null;

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $edit_id = $_GET['edit'];
    $result = $conn->query("SELECT * FROM orders WHERE ORDER_CODE = $edit_id");
    $row_to_edit = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Restaurant System</title>
    <style>
        body { font-family: sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 80%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .btn { text-decoration: none; padding: 5px 10px; color: white; border-radius: 3px; }
        .btn-del { background-color: #e74c3c; }
        .btn-edit { background-color: #3498db; }
        .btn-back { display:inline-block; margin-top:20px; background-color: #555; padding: 10px; color: white; text-decoration: none;}
        form { border: 1px solid #ccc; padding: 20px; width: 300px; background: #f9f9f9; }
    </style>
</head>
<body>

    <?php if ($edit_mode && $row_to_edit): ?>
        
        <h2>Update Order #<?php echo $row_to_edit['ORDER_CODE']; ?></h2>
        <form action="TOTAL.php" method="POST">
            <input type="hidden" name="order_code" value="<?php echo $row_to_edit['ORDER_CODE']; ?>">
            
            <label>Name:</label><br>
            <input type="text" name="cus_name" value="<?php echo $row_to_edit['CUS_NAME']; ?>" required><br><br>
            
            <label>Status:</label><br>
            <input type="radio" name="status" value="Dine-In" <?php if(strpos($row_to_edit['ORDERS'], 'Dine-In') !== false) echo 'checked'; ?> required> Dine-In
            <input type="radio" name="status" value="Take-Out" <?php if(strpos($row_to_edit['ORDERS'], 'Take-Out') !== false) echo 'checked'; ?> required> Take-Out <br><br>
            
            <label>Size:</label><br>
            <input type="radio" name="size" value="Regular" <?php if(strpos($row_to_edit['ORDERS'], 'Regular') !== false) echo 'checked'; ?> required> Regular
            <input type="radio" name="size" value="Large" <?php if(strpos($row_to_edit['ORDERS'], 'Large') !== false) echo 'checked'; ?> required> Large <br><br>
            
            <label>Extras (Re-select if needed):</label><br>
            <input type="checkbox" name="cheese" value="Cheese" <?php if(strpos($row_to_edit['ORDERS'], 'Cheese') !== false) echo 'checked'; ?>> Cheese<br>
            <input type="checkbox" name="vegetables" value="Vegetables" <?php if(strpos($row_to_edit['ORDERS'], 'Vegetables') !== false) echo 'checked'; ?>> Vegetables<br>
            <input type="checkbox" name="meat" value="Meat" <?php if(strpos($row_to_edit['ORDERS'], 'Meat') !== false) echo 'checked'; ?>> Meat<br><br>

            <button type="submit" name="update_order">Save Changes</button>
            <a href="TOTAL.php" style="margin-left:10px;">Cancel</a>
        </form>

    <?php else: ?>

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
                    // NOTICE: The link now points to TOTAL.php?edit=...
                    echo "<a href='TOTAL.php?edit=" . $row["ORDER_CODE"] . "' class='btn btn-edit'>Change</a> ";
                    echo "<a href='TOTAL.php?delete=" . $row["ORDER_CODE"] . "' class='btn btn-del' onclick='return confirm(\"Are you sure?\")'>Delete</a>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5'>No orders found</td></tr>";
            }
            ?>
        </table>
        <a href="index.html" class="btn-back">Add New Order</a>

    <?php endif; ?>

    <?php $conn->close(); ?>
</body>
</html>