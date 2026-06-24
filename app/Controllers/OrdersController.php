<?php
class OrdersController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function index() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = min(100, max(1, intval($_GET['page_size'] ?? 20)));
        $status = $_GET['status'] ?? '';
        $keyword = $_GET['keyword'] ?? '';

        $where = ['1=1'];
        $params = [];
        if ($status) { $where[] = 'o.status = ?'; $params[] = $status; }
        if ($keyword) { $where[] = '(o.order_number LIKE ? OR c.company_name LIKE ?)'; $params[] = "%$keyword%"; $params[] = "%$keyword%"; }

        $whereClause = implode(' AND ', $where);
        $total = $this->db->fetchOne("SELECT COUNT(*) as c FROM orders o LEFT JOIN customers c ON o.customer_id = c.id WHERE $whereClause", $params)['c'];
        $offset = ($page - 1) * $pageSize;
        $items = $this->db->fetchAll("SELECT o.*, c.company_name as customer_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id WHERE $whereClause ORDER BY o.created_at DESC LIMIT $pageSize OFFSET $offset", $params);

        echo json_encode(['items' => $items, 'total' => (int)$total, 'page' => $page, 'page_size' => $pageSize]);
    }

    public function stats() {
        $stats = $this->db->fetchOne("SELECT COUNT(*) as total, SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending, SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) as completed, SUM(total_amount) as amount FROM orders");
        echo json_encode(['total_orders' => (int)$stats['total'], 'pending_orders' => (int)$stats['pending'], 'completed_orders' => (int)$stats['completed'], 'total_amount' => (float)$stats['amount']]);
    }

    public function show($id) {
        $order = $this->db->fetchOne("SELECT o.*, c.company_name as customer_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id WHERE o.id = ?", [$id]);
        if (!$order) { http_response_code(404); echo json_encode(['error' => '订单不存在']); return; }
        $items = $this->db->fetchAll("SELECT * FROM order_items WHERE order_id = ?", [$id]);
        echo json_encode(['order' => $order, 'items' => $items]);
    }

    public function store() {
        $data = json_decode(file_get_contents('php://input'), true);
        $orderNumber = 'ORD' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $orderId = $this->db->insert('orders', [
            'order_number' => $orderNumber, 'customer_id' => $data['customer_id'] ?? null,
            'currency' => $data['currency'] ?? 'USD', 'status' => 'pending',
            'total_amount' => $data['total_amount'] ?? 0, 'shipping_cost' => $data['shipping_cost'] ?? 0,
            'notes' => $data['notes'] ?? '',
        ]);
        if (!empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $this->db->insert('order_items', [
                    'order_id' => $orderId, 'part_id' => $item['part_id'] ?? null,
                    'oe_number' => $item['oe_number'] ?? '', 'part_name' => $item['part_name'] ?? '',
                    'quantity' => $item['quantity'] ?? 1, 'unit_price' => $item['unit_price'] ?? 0,
                    'subtotal' => ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0),
                ]);
            }
        }
        $this->show($orderId);
    }

    public function update($id) {
        $data = json_decode(file_get_contents('php://input'), true);
        $allowed = ['customer_id', 'status', 'shipping_cost', 'notes'];
        $update = [];
        foreach ($allowed as $f) { if (isset($data[$f])) $update[$f] = $data[$f]; }
        if ($update) $this->db->update('orders', $update, 'id = ?', [$id]);
        $this->show($id);
    }

    public function destroy($id) {
        $this->db->delete('order_items', 'order_id = ?', [$id]);
        $this->db->delete('orders', 'id = ?', [$id]);
        echo json_encode(['success' => true]);
    }
}
