<?php
require("../db.php");
// validate ID
function validateID() {
	global $conn;
    if (empty($_GET["id"])) {
        http_response_code(400);
        echo json_encode(["message" => "ID is required"]);
        exit;
    }

    $id = $_GET["id"];

    if (!is_numeric($id)) {
        header("Content-Type: application/json; charset=utf-8");
        http_response_code(400);
        echo json_encode(["message" => "ID is malformed"]);
        exit;
    }

    $id = intval($id, 10);

    $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->bindParam(":id", $id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        http_response_code(404);
        echo json_encode(["message" => "Product not found"]);
        exit;
    }

    return $result;
}

// HENT ALLE PRODUKTER
if ($_SERVER["REQUEST_METHOD"] === "GET" && empty($_GET["id"])) {
    $stmt = $conn->prepare("SELECT id, name FROM products");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Tilføj Hypermedia Controls
    for ($i = 0; $i < count($results); $i++) {
        $results[$i]["url"] = "http://localhost/webshop/products?id=" . $results[$i]["id"];
        unset($results[$i]["id"]);
    }

    header("Content-Type: application/json; charset=utf-8");
    $output = ["results" => $results];
    echo json_encode($output);
}

// HENT ENKELT PRODUKT
if ($_SERVER["REQUEST_METHOD"] === "GET" && !empty($_GET["id"])) {
	$id = validateID();

	$stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
	$stmt->bindParam(":id", $id, PDO::PARAM_INT);
	$stmt->execute();

	$result = $stmt->fetch(PDO::FETCH_ASSOC);
	header("Content-Type: application/json; charset=utf-8");
	echo json_encode($result);
}
/*
 Create new product post method
 */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header("Content-Type: application/json; charset=utf-8");
    
    // Check required fields and collect validation errors
    $required_fields = ["name", "description", "price", "weight"];
    $errors = [];
    
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            $errors[] = "Field '$field' is required";
        }
    }
    
    // Validate data types and ranges
    if (isset($_POST["price"]) && (!is_numeric($_POST["price"]) || $_POST["price"] <= 0)) {
        $errors[] = "Price must be a positive number";
    }
    
    if (isset($_POST["weight"]) && (!is_numeric($_POST["weight"]) || $_POST["weight"] <= 0)) {
        $errors[] = "Weight must be a positive number";
    }
    
    if (isset($_POST["name"]) && strlen($_POST["name"]) > 100) {
        $errors[] = "Name must be less than 100 characters";
    }
    
    if (isset($_POST["description"]) && strlen($_POST["description"]) > 500) {
        $errors[] = "Description must be less than 500 characters";
    }
    
    

    $name = trim($_POST["name"]);
    $description = trim($_POST["description"]);
    $price = floatval($_POST["price"]);
    $weight = intval($_POST["weight"]);

    try {
        $stmt = $conn->prepare("INSERT INTO products (`name`, `description`, `price`, `weight_in_grams`)
                               VALUES(:name, :description, :price, :weight)");
        
        $stmt->bindParam(":description", $description);
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":price", $price, PDO::PARAM_INT);
        $stmt->bindParam(":weight", $weight, PDO::PARAM_INT);
        
        $stmt->execute();
        $newId = $conn->lastInsertId();
        
        // Fetch and return the newly created product
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->bindParam(":id", $newId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        http_response_code(201);
        echo json_encode($result);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["message" => "Database error occurred while creating product"]);
    }

}
/*
 Update for PUT method
 */
if ($_SERVER["REQUEST_METHOD"] === "PUT") {
    header("Content-Type: application/json; charset=UTF-8");
    parse_str(file_get_contents("php://input"), $body);
    
    // Validate ID first
    if (!isset($body["id"]) || !is_numeric($body["id"])) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "error" => "Valid ID is required"
        ]);
        exit;
    }
    
    // Collect validation errors
    $errors = [];
    
    // Validate data types and ranges
    if (isset($body["price"]) && (!is_numeric($body["price"]) || $body["price"] <= 0)) {
        $errors[] = "Price must be a positive number";
    }
    
    if (isset($body["weight"]) && (!is_numeric($body["weight"]) || $body["weight"] <= 0)) {
        $errors[] = "Weight must be a positive number";
    }
    
    if (isset($body["name"])) {
        if (empty(trim($body["name"]))) {
            $errors[] = "Name cannot be empty";
        } else if (strlen($body["name"]) > 100) {
            $errors[] = "Name must be less than 100 characters";
        }
    }
    
    if (isset($body["description"]) && strlen($body["description"]) > 1500) {
        $errors[] = "Description must be less than 500 characters";
    }
    
    // If any validation errors, return them
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "errors" => $errors
        ]);
        exit;
    }

    $id = intval($body["id"]);
    $name = isset($body["name"]) ? trim($body["name"]) : null;
    $description = isset($body["description"]) ? trim($body["description"]) : null;
    $price = isset($body["price"]) ? floatval($body["price"]) : null;
    $weight = isset($body["weight"]) ? intval($body["weight"]) : null;
    
    /* prepare statement */
    $stmt = $conn->prepare("UPDATE products SET `name` = :name, `description` = :description, `price` = :price, `weight_in_grams` = :weight WHERE `id` = :id");
    
    $stmt->bindParam(":id", $id, PDO::PARAM_INT);
    $stmt->bindParam(":description", $description);
    $stmt->bindParam(":name", $name);
    $stmt->bindParam(":price", $price, PDO::PARAM_INT);
    $stmt->bindParam(":weight", $weight, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
       
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
        $stmt->bindParam(":id", $id, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            http_response_code(200);
            echo json_encode($result);
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Product not found after update"]);
        }
    } else {
        http_response_code(404);
        echo json_encode(["error" => "Product not found or no changes made"]);
    }
}

/*
 Delete product
 */
if ($_SERVER["REQUEST_METHOD"] === "DELETE") {
    header("Content-Type: application/json; charset=UTF-8");
    
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(["error" => "No ID provided"]);
        exit;
    }
    
    $id = $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
    $stmt->bindParam(":id", $id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Product $id deleted successfully"
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "error" => "Product not found"
        ]);
    }
}