<?php
class InventoryController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function index() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = min(100, max(1, intval($_GET['page_size'] ?? 20)));
        $keyword = $_GET['keyword'] ?? '';

        $where = ['1=1'];
        $params = [];
        if ($keyword) { $where[] = '(p.oe_number LIKE ? OR p.part_name_cn LIKE ?)'; $params = ["%$keyword%", "%$keyword%"]; }

        $whereClause = implode(' AND ', $where);
        $total = $this->db->fetchOne("SELECT COUNT(*) as c FROM inventory i JOIN parts p ON i.part_id = p.id WHERE $whereClause", $params)['c'];
        $offset = ($page - 1) * $pageSize;
        $items = $this->db->fetchAll("SELECT i.*, p.oe_number, p.part_name_cn FROM inventory i JOIN parts p ON i.part_id = p.id WHERE $whereClause ORDER BY i.updated_at DESC LIMIT $pageSize OFFSET $offset", $params);

        echo json_encode(['items' => $items, 'total' => (int)$total, 'page' => $page, 'page_size' => $pageSize]);
    }

    public function lowStock() {
        $limit = min(100, max(1, intval($_GET['limit'] ?? 10)));
        $items = $this->db->fetchAll("SELECT i.*, p.oe_number, p.part_name_cn FROM inventory i JOIN parts p ON i.part_id = p.id WHERE i.quantity <= i.min_stock AND i.min_stock > 0 ORDER BY i.quantity ASC LIMIT ?", [$limit]);
        echo json_encode($items);
    }

    public function adjust() {
        $data = json_decode(file_get_contents('php://input'), true);
        $partId = $data['part_id'] ?? null;
        $delta = $data['delta'] ?? 0;

        if (!$partId) { http_response_code(400); echo json_encode(['error' => '配件ID不能为空']); return; }

        $inventory = $this->db->fetchOne("SELECT * FROM inventory WHERE part_id = ?", [$partId]);
        if (!$inventory) {
            $this->db->insert('inventory', ['part_id' => $partId, 'quantity' => max(0, $delta)]);
        } else {
            $this->db->update('inventory', ['quantity' => max(0, $inventory['quantity'] + $delta)], 'id = ?', [$inventory['id']]);
        }
        echo json_encode(['success' => true]);
    }
}
