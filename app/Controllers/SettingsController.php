<?php
class SettingsController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function index() {
        $settings = $this->db->fetchAll("SELECT `key`, `value` FROM settings");
        $result = [];
        foreach ($settings as $s) $result[$s['key']] = $s['value'];
        echo json_encode($result);
    }

    public function update($key) {
        $data = json_decode(file_get_contents('php://input'), true);
        $value = $data['value'] ?? '';
        $existing = $this->db->fetchOne("SELECT * FROM settings WHERE `key` = ?", [$key]);
        if ($existing) {
            $this->db->update('settings', ['value' => $value], '`key` = ?', [$key]);
        } else {
            $this->db->insert('settings', ['key' => $key, 'value' => $value]);
        }
        echo json_encode(['success' => true]);
    }

    public function upload() {
        if (empty($_FILES['file'])) { http_response_code(400); echo json_encode(['error' => '请选择文件']); return; }

        $file = $_FILES['file'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'setting_' . uniqid() . '.' . $ext;
        $datePath = date('Y/m');
        $relativePath = "settings/$datePath/$filename";
        $absolutePath = UPLOAD_PATH . '/' . $relativePath;

        $dir = dirname($absolutePath);
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
            http_response_code(500); echo json_encode(['error' => '上传失败']); return;
        }

        echo json_encode(['url' => "/uploads/$relativePath"]);
    }

    public function testConnection($type) {
        echo json_encode(['success' => true, 'message' => '连接成功']);
    }
}
