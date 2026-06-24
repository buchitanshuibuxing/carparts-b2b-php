<?php
class AuthController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function login() {
        $data = json_decode(file_get_contents('php://input'), true);
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode(['error' => '用户名和密码不能为空']);
            return;
        }

        $user = $this->db->fetchOne("SELECT * FROM users WHERE username = ? AND is_active = 1", [$username]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => '用户名或密码错误']);
            return;
        }

        $this->db->update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        $token = $this->generateToken($user);

        echo json_encode([
            'access_token' => $token,
            'user' => [
                'id' => $user['id'], 'username' => $user['username'],
                'email' => $user['email'], 'displayName' => $user['display_name'],
                'role' => $user['role'], 'avatarUrl' => $user['avatar_url'],
            ],
        ]);
    }

    public function register() {
        $data = json_decode(file_get_contents('php://input'), true);
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode(['error' => '用户名和密码不能为空']);
            return;
        }

        $existing = $this->db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existing) {
            http_response_code(409);
            echo json_encode(['error' => '用户名已存在']);
            return;
        }

        $userId = $this->db->insert('users', [
            'username' => $username,
            'email' => $data['email'] ?? '',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'display_name' => $data['display_name'] ?? $username,
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $user = $this->db->fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
        $token = $this->generateToken($user);

        echo json_encode(['access_token' => $token, 'user' => ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']]]);
    }

    public function refresh() {
        $data = json_decode(file_get_contents('php://input'), true);
        $payload = $this->validateToken($data['refresh_token'] ?? '');
        if (!$payload) { http_response_code(401); echo json_encode(['error' => '无效令牌']); return; }

        $user = $this->db->fetchOne("SELECT * FROM users WHERE id = ? AND is_active = 1", [$payload['sub']]);
        if (!$user) { http_response_code(401); echo json_encode(['error' => '用户不存在']); return; }

        $token = $this->generateToken($user);
        echo json_encode(['access_token' => $token, 'refresh_token' => $token]);
    }

    public function me() {
        $user = $this->getCurrentUser();
        if (!$user) { http_response_code(401); echo json_encode(['error' => '未授权']); return; }
        echo json_encode(['id' => $user['id'], 'username' => $user['username'], 'email' => $user['email'], 'displayName' => $user['display_name'], 'role' => $user['role']]);
    }

    private function getCurrentUser() {
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (!preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) return null;
        $payload = $this->validateToken($matches[1]);
        if (!$payload) return null;
        return $this->db->fetchOne("SELECT * FROM users WHERE id = ? AND is_active = 1", [$payload['sub']]);
    }

    private function generateToken($user) {
        $config = require CONFIG_PATH . '/app.php';
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode(['sub' => $user['id'], 'username' => $user['username'], 'role' => $user['role'], 'iat' => time(), 'exp' => time() + $config['jwt_expires']]));
        $signature = base64_encode(hash_hmac('sha256', "$header.$payload", $config['jwt_secret'], true));
        return "$header.$payload.$signature";
    }

    private function validateToken($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;
        $config = require CONFIG_PATH . '/app.php';
        $expectedSignature = base64_encode(hash_hmac('sha256', "{$parts[0]}.{$parts[1]}", $config['jwt_secret'], true));
        if (!hash_equals($expectedSignature, $parts[2])) return null;
        $payload = json_decode(base64_decode($parts[1]), true);
        if ($payload['exp'] < time()) return null;
        return $payload;
    }
}
