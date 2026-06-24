<?php
class SuppliersController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function index() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = min(100, max(1, intval($_GET['page_size'] ?? 20)));
        $keyword = $_GET['keyword'] ?? '';

        $where = ['1=1'];
        $params = [];
        if ($keyword) { $where[] = '(company_name LIKE ? OR contact_person LIKE ?)'; $params = ["%$keyword%", "%$keyword%"]; }

        $whereClause = implode(' AND ', $where);
        $total = $this->db->fetchOne("SELECT COUNT(*) as c FROM suppliers WHERE $whereClause", $params)['c'];
        $offset = ($page - 1) * $pageSize;
        $items = $this->db->fetchAll("SELECT * FROM suppliers WHERE $whereClause ORDER BY created_at DESC LIMIT $pageSize OFFSET $offset", $params);

        echo json_encode(['items' => $items, 'total' => (int)$total, 'page' => $page, 'page_size' => $pageSize]);
    }

    public function show($id) {
        $supplier = $this->db->fetchOne("SELECT * FROM suppliers WHERE id = ?", [$id]);
        if (!$supplier) { http_response_code(404); echo json_encode(['error' => '供应商不存在']); return; }
        echo json_encode($supplier);
    }

    public function store() {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $this->db->insert('suppliers', [
            'company_name' => $data['company_name'] ?? '', 'contact_person' => $data['contact_person'] ?? '',
            'phone' => $data['phone'] ?? '', 'email' => $data['email'] ?? '', 'address' => $data['address'] ?? '',
            'country' => $data['country'] ?? '', 'main_products' => $data['main_products'] ?? '',
            'is_active' => true,
        ]);
        echo json_encode($this->db->fetchOne("SELECT * FROM suppliers WHERE id = ?", [$id]));
    }

    public function update($id) {
        $data = json_decode(file_get_contents('php://input'), true);
        $allowed = ['company_name', 'contact_person', 'phone', 'email', 'address', 'country', 'main_products', 'is_active'];
        $update = [];
        foreach ($allowed as $f) { if (isset($data[$f])) $update[$f] = $data[$f]; }
        if ($update) $this->db->update('suppliers', $update, 'id = ?', [$id]);
        echo json_encode($this->db->fetchOne("SELECT * FROM suppliers WHERE id = ?", [$id]));
    }

    public function destroy($id) {
        $this->db->delete('suppliers', 'id = ?', [$id]);
        echo json_encode(['success' => true]);
    }
}
