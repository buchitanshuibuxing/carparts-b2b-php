<?php
class AssetsController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function index() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = min(100, max(1, intval($_GET['page_size'] ?? 20)));
        $keyword = $_GET['keyword'] ?? '';

        $where = ['1=1'];
        $params = [];
        if ($keyword) { $where[] = '(file_name LIKE ? OR recognized_oe_number LIKE ?)'; $params = ["%$keyword%", "%$keyword%"]; }

        $whereClause = implode(' AND ', $where);
        $total = $this->db->fetchOne("SELECT COUNT(*) as c FROM image_assets WHERE $whereClause", $params)['c'];
        $offset = ($page - 1) * $pageSize;
        $items = $this->db->fetchAll("SELECT * FROM image_assets WHERE $whereClause ORDER BY created_at DESC LIMIT $pageSize OFFSET $offset", $params);

        echo json_encode(['items' => $items, 'total' => (int)$total, 'page' => $page, 'page_size' => $pageSize]);
    }

    public function upload() {
        if (empty($_FILES['file'])) { http_response_code(400); echo json_encode(['error' => '请选择文件']); return; }

        $file = $_FILES['file'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        $datePath = date('Y/m');
        $relativePath = "images/$datePath/$filename";
        $absolutePath = UPLOAD_PATH . '/' . $relativePath;

        $dir = dirname($absolutePath);
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
            http_response_code(500); echo json_encode(['error' => '上传失败']); return;
        }

        $width = $height = null;
        if (strpos($file['type'], 'image/') === 0) {
            $info = getimagesize($absolutePath);
            if ($info) { $width = $info[0]; $height = $info[1]; }
        }

        $id = $this->db->insert('image_assets', [
            'file_path' => $relativePath, 'file_name' => $file['name'], 'file_size' => $file['size'],
            'width' => $width, 'height' => $height, 'mime_type' => $file['type'],
            'type' => strpos($file['type'], 'video/') === 0 ? 'video' : 'image',
        ]);

        echo json_encode($this->db->fetchOne("SELECT * FROM image_assets WHERE id = ?", [$id]));
    }

    public function destroy($id) {
        $asset = $this->db->fetchOne("SELECT * FROM image_assets WHERE id = ?", [$id]);
        if (!$asset) { http_response_code(404); echo json_encode(['error' => '素材不存在']); return; }

        $filePath = UPLOAD_PATH . '/' . $asset['file_path'];
        if (file_exists($filePath)) unlink($filePath);

        $this->db->delete('image_assets', 'id = ?', [$id]);
        echo json_encode(['success' => true]);
    }
}
