<?php
class TodosController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    private function getUserId() {
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (!preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) return null;
        $parts = explode('.', $matches[1]);
        if (count($parts) !== 3) return null;
        $payload = json_decode(base64_decode($parts[1]), true);
        return $payload['sub'] ?? null;
    }

    public function index() {
        $userId = $this->getUserId();
        if (!$userId) { http_response_code(401); echo json_encode(['error' => '未授权']); return; }

        $priority = $_GET['priority'] ?? null;
        $where = ['user_id = ?'];
        $params = [$userId];
        if ($priority) { $where[] = 'priority = ?'; $params[] = $priority; }

        $whereClause = implode(' AND ', $where);
        $todos = $this->db->fetchAll("SELECT * FROM todos WHERE $whereClause ORDER BY is_done ASC, created_at DESC", $params);
        echo json_encode($todos);
    }

    public function store() {
        $userId = $this->getUserId();
        if (!$userId) { http_response_code(401); echo json_encode(['error' => '未授权']); return; }

        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['content'])) { http_response_code(400); echo json_encode(['error' => '内容不能为空']); return; }

        $id = $this->db->insert('todos', [
            'content' => $data['content'], 'priority' => $data['priority'] ?? 'normal',
            'user_id' => $userId, 'tag' => $data['tag'] ?? null,
            'due_date' => $data['due_date'] ?? null, 'is_done' => false,
        ]);
        echo json_encode($this->db->fetchOne("SELECT * FROM todos WHERE id = ?", [$id]));
    }

    public function update($id) {
        $userId = $this->getUserId();
        if (!$userId) { http_response_code(401); echo json_encode(['error' => '未授权']); return; }

        $todo = $this->db->fetchOne("SELECT * FROM todos WHERE id = ? AND user_id = ?", [$id, $userId]);
        if (!$todo) { http_response_code(404); echo json_encode(['error' => '待办不存在']); return; }

        $data = json_decode(file_get_contents('php://input'), true);
        $allowed = ['content', 'priority', 'is_done', 'tag', 'due_date'];
        $update = [];
        foreach ($allowed as $f) { if (isset($data[$f])) $update[$f] = $data[$f]; }
        if ($update) $this->db->update('todos', $update, 'id = ?', [$id]);
        echo json_encode($this->db->fetchOne("SELECT * FROM todos WHERE id = ?", [$id]));
    }

    public function destroy($id) {
        $userId = $this->getUserId();
        if (!$userId) { http_response_code(401); echo json_encode(['error' => '未授权']); return; }

        $todo = $this->db->fetchOne("SELECT * FROM todos WHERE id = ? AND user_id = ?", [$id, $userId]);
        if (!$todo) { http_response_code(404); echo json_encode(['error' => '待办不存在']); return; }

        $this->db->delete('todos', 'id = ?', [$id]);
        echo json_encode(['success' => true]);
    }
}
