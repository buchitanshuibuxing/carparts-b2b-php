<?php
class CustomersController {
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
        $total = $this->db->fetchOne("SELECT COUNT(*) as c FROM customers WHERE $whereClause", $params)['c'];
        $offset = ($page - 1) * $pageSize;
        $items = $this->db->fetchAll("SELECT * FROM customers WHERE $whereClause ORDER BY created_at DESC LIMIT $pageSize OFFSET $offset", $params);

        echo json_encode(['items' => $items, 'total' => (int)$total, 'page' => $page, 'page_size' => $pageSize]);
    }

    public function show($id) {
        $customer = $this->db->fetchOne("SELECT * FROM customers WHERE id = ?", [$id]);
        if (!$customer) { http_response_code(404); echo json_encode(['error' => '客户不存在']); return; }
        echo json_encode($customer);
    }

    public function store() {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $this->db->insert('customers', [
            'company_name' => $data['company_name'] ?? '', 'contact_person' => $data['contact_person'] ?? '',
            'phone' => $data['phone'] ?? '', 'email' => $data['email'] ?? '', 'address' => $data['address'] ?? '',
            'country' => $data['country'] ?? '', 'customer_type' => $data['customer_type'] ?? '',
            'currency' => $data['currency'] ?? 'USD', 'is_active' => true,
        ]);
        echo json_encode($this->db->fetchOne("SELECT * FROM customers WHERE id = ?", [$id]));
    }

    public function update($id) {
        $data = json_decode(file_get_contents('php://input'), true);
        $allowed = ['company_name', 'contact_person', 'phone', 'email', 'address', 'country', 'customer_type', 'customer_level', 'currency', 'is_active'];
        $update = [];
        foreach ($allowed as $f) { if (isset($data[$f])) $update[$f] = $data[$f]; }
        if ($update) $this->db->update('customers', $update, 'id = ?', [$id]);
        echo json_encode($this->db->fetchOne("SELECT * FROM customers WHERE id = ?", [$id]));
    }

    public function destroy($id) {
        $this->db->delete('customers', 'id = ?', [$id]);
        echo json_encode(['success' => true]);
    }

    public function toggle($id) {
        $customer = $this->db->fetchOne("SELECT * FROM customers WHERE id = ?", [$id]);
        if (!$customer) { http_response_code(404); echo json_encode(['error' => '客户不存在']); return; }
        $this->db->update('customers', ['is_active' => !$customer['is_active']], 'id = ?', [$id]);
        echo json_encode($this->db->fetchOne("SELECT * FROM customers WHERE id = ?", [$id]));
    }
}
