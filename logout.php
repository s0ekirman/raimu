<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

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

// Ambil token dari header atau body
$token = null;

// Cek di header Authorization
if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $auth_header = $_SERVER['HTTP_AUTHORIZATION'];
    if (strpos($auth_header, 'Bearer ') === 0) {
        $token = substr($auth_header, 7);
    }
}

// Jika tidak ada di header, cek di body
if (!$token) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (isset($input['token'])) {
        $token = $input['token'];
    }
}

if (!$token) {
    jsonResponse('error', 'Token tidak ditemukan');
}

try {
    // Hapus token dari database
    $stmt = $conn->prepare("DELETE FROM user_sessions WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        jsonResponse('success', 'Logout berhasil');
    } else {
        jsonResponse('error', 'Token tidak ditemukan');
    }
    
} catch (Exception $e) {
    jsonResponse('error', 'Terjadi kesalahan: ' . $e->getMessage());
}

$conn->close();
?>