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
    // Verifikasi token dan cek apakah masih valid
    $stmt = $conn->prepare("
        SELECT us.user_id, us.expires_at, u.username, u.email 
        FROM user_sessions us 
        JOIN users u ON us.user_id = u.id 
        WHERE us.token = ? AND us.expires_at > NOW() AND u.is_active = 1
    ");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        // Hapus token yang expired atau invalid
        $stmt_delete = $conn->prepare("DELETE FROM user_sessions WHERE token = ? OR expires_at <= NOW()");
        $stmt_delete->bind_param("s", $token);
        $stmt_delete->execute();
        
        jsonResponse('error', 'Token tidak valid atau sudah expired');
    }
    
    $session = $result->fetch_assoc();
    
    jsonResponse('success', 'Token valid', [
        'user_id' => $session['user_id'],
        'username' => $session['username'],
        'email' => $session['email'],
        'expires_at' => $session['expires_at']
    ]);
    
} catch (Exception $e) {
    jsonResponse('error', 'Terjadi kesalahan: ' . $e->getMessage());
}

$conn->close();
?>