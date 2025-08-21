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

// Fungsi untuk membandingkan face encoding (simulasi)
function compareFaceEncoding($stored_encoding, $input_encoding) {
    if (is_null($stored_encoding) || is_null($input_encoding)) {
        return false;
    }
    
    $stored = json_decode($stored_encoding, true);
    $input = $input_encoding;
    
    if (!is_array($stored) || !is_array($input)) {
        return false;
    }
    
    // Simulasi perbandingan face encoding
    // Dalam implementasi nyata, gunakan library face recognition seperti Python's face_recognition
    // atau implementasi JavaScript seperti face-api.js
    
    // Hitung euclidean distance (contoh sederhana)
    if (count($stored) !== count($input)) {
        return false;
    }
    
    $distance = 0;
    for ($i = 0; $i < count($stored); $i++) {
        $distance += pow($stored[$i] - $input[$i], 2);
    }
    $distance = sqrt($distance);
    
    // Threshold untuk similarity (0.6 adalah contoh, sesuaikan dengan kebutuhan)
    return $distance < 0.6;
}

// Validasi method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse('error', 'Method tidak diizinkan');
}

// Ambil data JSON dari request body
$input = json_decode(file_get_contents('php://input'), true);

// Cek apakah login menggunakan face recognition
$use_face_login = isset($input['use_face_recognition']) && $input['use_face_recognition'] === true;

if ($use_face_login) {
    // Login dengan face recognition
    if (!isset($input['face_encoding'])) {
        jsonResponse('error', 'Data face encoding diperlukan untuk login face recognition');
    }
    
    $face_encoding = $input['face_encoding'];
    
    try {
        // Ambil semua user yang memiliki face encoding
        $stmt = $conn->prepare("SELECT id, username, email, face_encoding FROM users WHERE face_encoding IS NOT NULL AND is_active = 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $user_found = null;
        while ($row = $result->fetch_assoc()) {
            if (compareFaceEncoding($row['face_encoding'], $face_encoding)) {
                $user_found = $row;
                break;
            }
        }
        
        if (!$user_found) {
            jsonResponse('error', 'Wajah tidak dikenali');
        }
        
        // Generate token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // Token berlaku 24 jam
        
        // Hapus token lama untuk user ini
        $stmt_delete = $conn->prepare("DELETE FROM user_sessions WHERE user_id = ?");
        $stmt_delete->bind_param("i", $user_found['id']);
        $stmt_delete->execute();
        
        // Simpan token baru
        $stmt_token = $conn->prepare("INSERT INTO user_sessions (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt_token->bind_param("iss", $user_found['id'], $token, $expires_at);
        $stmt_token->execute();
        
        jsonResponse('success', 'Login berhasil dengan face recognition', [
            'user_id' => $user_found['id'],
            'username' => $user_found['username'],
            'email' => $user_found['email'],
            'token' => $token,
            'login_method' => 'face_recognition'
        ]);
        
    } catch (Exception $e) {
        jsonResponse('error', 'Terjadi kesalahan: ' . $e->getMessage());
    }
    
} else {
    // Login konvensional dengan username/email dan password
    if (!isset($input['login']) || !isset($input['password'])) {
        jsonResponse('error', 'Username/email dan password wajib diisi');
    }
    
    $login = trim($input['login']);
    $password = $input['password'];
    
    try {
        // Cari user berdasarkan username atau email
        $stmt = $conn->prepare("SELECT id, username, email, password FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            jsonResponse('error', 'Username/email atau password salah');
        }
        
        $user = $result->fetch_assoc();
        
        // Verifikasi password
        if (!password_verify($password, $user['password'])) {
            jsonResponse('error', 'Username/email atau password salah');
        }
        
        // Generate token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // Token berlaku 24 jam
        
        // Hapus token lama untuk user ini
        $stmt_delete = $conn->prepare("DELETE FROM user_sessions WHERE user_id = ?");
        $stmt_delete->bind_param("i", $user['id']);
        $stmt_delete->execute();
        
        // Simpan token baru
        $stmt_token = $conn->prepare("INSERT INTO user_sessions (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt_token->bind_param("iss", $user['id'], $token, $expires_at);
        $stmt_token->execute();
        
        jsonResponse('success', 'Login berhasil', [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'token' => $token,
            'login_method' => 'password'
        ]);
        
    } catch (Exception $e) {
        jsonResponse('error', 'Terjadi kesalahan: ' . $e->getMessage());
    }
}

$conn->close();
?>