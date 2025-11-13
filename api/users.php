<?php
header("Content-Type: application/json");
require_once("db.php");

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // --- GET: ambil semua user / satu user
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            $result = $conn->query("SELECT * FROM users WHERE id = $id");
            if ($result->num_rows > 0) {
                echo json_encode($result->fetch_assoc());
            } else {
                http_response_code(404);
                echo json_encode(["message" => "User not found"]);
            }
        } else {
            $result = $conn->query("SELECT * FROM users");
            $users = [];
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            echo json_encode($users);
        }
        break;

    case 'POST':
        // --- POST: tambah user baru
        $data = json_decode(file_get_contents("php://input"));
        $username = $data->username ?? '';
        $email    = $data->email ?? '';
        $password = $data->password ?? '';

        if ($username && $email && $password) {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $passwordHash);
            if ($stmt->execute()) {
                http_response_code(201);
                echo json_encode(["message" => "User created successfully"]);
            } else {
                http_response_code(400);
                echo json_encode(["error" => "Failed to create user"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["error" => "Invalid input"]);
        }
        break;

    case 'PUT':
        // --- PUT: update user
        parse_str(file_get_contents("php://input"), $_PUT);
        $id       = $_PUT['id'] ?? null;
        $username = $_PUT['username'] ?? null;
        $email    = $_PUT['email'] ?? null;
        $password = $_PUT['password'] ?? null;

        if ($id && ($username || $email || $password)) {
            $fields = [];
            if ($username) $fields[] = "username='$username'";
            if ($email) $fields[] = "email='$email'";
            if ($password) $fields[] = "password='" . password_hash($password, PASSWORD_DEFAULT) . "'";
            $fieldStr = implode(", ", $fields);

            $query = "UPDATE users SET $fieldStr WHERE id=$id";
            if ($conn->query($query)) {
                echo json_encode(["message" => "User updated successfully"]);
            } else {
                http_response_code(400);
                echo json_encode(["error" => "Failed to update user"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["error" => "Invalid input"]);
        }
        break;

    case 'DELETE':
        // --- DELETE: hapus user
        parse_str(file_get_contents("php://input"), $_DELETE);
        $id = $_DELETE['id'] ?? null;

        if ($id) {
            $query = "DELETE FROM users WHERE id=$id";
            if ($conn->query($query)) {
                echo json_encode(["message" => "User deleted successfully"]);
            } else {
                http_response_code(400);
                echo json_encode(["error" => "Failed to delete user"]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["error" => "Invalid ID"]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
        break;
}

$conn->close();
?>
