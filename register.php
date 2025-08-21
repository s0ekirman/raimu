<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'koneksi.php';

// Fungsi untuk response JSON
function jsonResponse($status, $message, $data = null) {
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Validasi method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', 'Method tidak diizinkan');
}

// Ambil data JSON dari request body
$input = json_decode(file_get_contents('php://input'), true);

// Validasi input wajib
if (!isset($input['username']) || !isset($input['email']) || !isset($input['password'])) {
    jsonResponse('error', 'Username, email, dan password wajib diisi');
}

$username = trim($input['username']);
$email = trim($input['email']);
$password = $input['password'];
$face_data = isset($input['face_data']) ? $input['face_data'] : null;
$face_encoding = isset($input['face_encoding']) ? json_encode($input['face_encoding']) : null;

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse('error', 'Format email tidak valid');
}

// Validasi panjang password
if (strlen($password) < 6) {
    jsonResponse('error', 'Password minimal 6 karakter');
}

// Validasi username
if (strlen($username) < 3) {
    jsonResponse('error', 'Username minimal 3 karakter');
}

try {
    // Cek apakah username sudah ada
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        jsonResponse('error', 'Username sudah digunakan');
    }
    
    // Cek apakah email sudah ada
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        jsonResponse('error', 'Email sudah digunakan');
    }
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    // Insert user baru
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, face_data, face_encoding) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $username, $email, $hashed_password, $face_data, $face_encoding);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Generate token untuk auto-login setelah register
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // Token berlaku 24 jam
        
        // Simpan token ke database
        $stmt_token = $conn->prepare("INSERT INTO user_sessions (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt_token->bind_param("iss", $user_id, $token, $expires_at);
        $stmt_token->execute();
        
        jsonResponse('success', 'Registrasi berhasil', [
            'user_id' => $user_id,
            'username' => $username,
            'email' => $email,
            'token' => $token,
            'face_recognition_enabled' => !is_null($face_data)
        ]);
    } else {
        jsonResponse('error', 'Registrasi gagal');
    }
    
} catch (Exception $e) {
    jsonResponse('error', 'Terjadi kesalahan: ' . $e->getMessage());
}

$conn->close();
?>