<?php
class QuotationsController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function index() {
        $page = max(1, intval($_GET['page'] ?? 1));
        $pageSize = min(100, max(1, intval($_GET['page_size'] ?? 20)));
        $status = $_GET['status'] ?? '';
        $keyword = $_GET['keyword'] ?? '';

        $where = ['1=1'];
        $params = [];
        if ($status) { $where[] = 'q.status = ?'; $params[] = $status; }
        if ($keyword) { $where[] = '(q.quotation_number LIKE ? OR q.buyer_company LIKE ?)'; $params[] = "%$keyword%"; $params[] = "%$keyword%"; }

        $whereClause = implode(' AND ', $where);
        $total = $this->db->fetchOne("SELECT COUNT(*) as c FROM quotations q WHERE $whereClause", $params)['c'];
        $offset = ($page - 1) * $pageSize;
        $items = $this->db->fetchAll("SELECT q.* FROM quotations q WHERE $whereClause ORDER BY q.created_at DESC LIMIT $pageSize OFFSET $offset", $params);

        echo json_encode(['items' => $items, 'total' => (int)$total, 'page' => $page, 'page_size' => $pageSize]);
    }

    public function show($id) {
        $quotation = $this->db->fetchOne("SELECT * FROM quotations WHERE id = ?", [$id]);
        if (!$quotation) { http_response_code(404); echo json_encode(['error' => '报价单不存在']); return; }
        $items = $this->db->fetchAll("SELECT * FROM quotation_items WHERE quotation_id = ?", [$id]);
        echo json_encode(['quotation' => $quotation, 'items' => $items]);
    }

    public function store() {
        $data = json_decode(file_get_contents('php://input'), true);
        $quotationNumber = 'QT' . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

        $quotationId = $this->db->insert('quotations', [
            'quotation_number' => $quotationNumber, 'customer_id' => $data['customer_id'] ?? null,
            'currency' => $data['currency'] ?? 'USD', 'status' => 'draft',
            'seller_company' => $data['seller_company'] ?? '', 'buyer_company' => $data['buyer_company'] ?? '',
            'trade_terms' => $data['trade_terms'] ?? '', 'port_loading' => $data['port_loading'] ?? '',
            'port_dest' => $data['port_dest'] ?? '', 'delivery_time' => $data['delivery_time'] ?? '',
            'discount_pct' => $data['discount_pct'] ?? 0, 'shipping_cost' => $data['shipping_cost'] ?? 0,
            'notes' => $data['notes'] ?? '',
        ]);

        $subtotal = 0;
        if (!empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $itemSubtotal = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
                $this->db->insert('quotation_items', [
                    'quotation_id' => $quotationId, 'oe_number' => $item['oe_number'] ?? '',
                    'part_name' => $item['part_name'] ?? '', 'brand' => $item['brand'] ?? '',
                    'package_name' => $item['package_name'] ?? '', 'quantity' => $item['quantity'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? 0, 'subtotal' => $itemSubtotal,
                ]);
                $subtotal += $itemSubtotal;
            }
        }

        $totalAmount = $subtotal * (1 - ($data['discount_pct'] ?? 0) / 100) + ($data['shipping_cost'] ?? 0);
        $this->db->update('quotations', ['total_amount' => $totalAmount], 'id = ?', [$quotationId]);
        $this->show($quotationId);
    }

    public function update($id) {
        $data = json_decode(file_get_contents('php://input'), true);
        $allowed = ['customer_id', 'currency', 'status', 'seller_company', 'buyer_company', 'trade_terms', 'port_loading', 'port_dest', 'delivery_time', 'discount_pct', 'shipping_cost', 'notes'];
        $update = [];
        foreach ($allowed as $f) { if (isset($data[$f])) $update[$f] = $data[$f]; }
        if ($update) $this->db->update('quotations', $update, 'id = ?', [$id]);

        if (!empty($data['items'])) {
            $this->db->delete('quotation_items', 'quotation_id = ?', [$id]);
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $itemSubtotal = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
                $this->db->insert('quotation_items', [
                    'quotation_id' => $id, 'oe_number' => $item['oe_number'] ?? '',
                    'part_name' => $item['part_name'] ?? '', 'brand' => $item['brand'] ?? '',
                    'package_name' => $item['package_name'] ?? '', 'quantity' => $item['quantity'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? 0, 'subtotal' => $itemSubtotal,
                ]);
                $subtotal += $itemSubtotal;
            }
            $quotation = $this->db->fetchOne("SELECT * FROM quotations WHERE id = ?", [$id]);
            $totalAmount = $subtotal * (1 - ($quotation['discount_pct'] ?? 0) / 100) + ($quotation['shipping_cost'] ?? 0);
            $this->db->update('quotations', ['total_amount' => $totalAmount], 'id = ?', [$id]);
        }
        $this->show($id);
    }

    public function destroy($id) {
        $this->db->delete('quotation_items', 'quotation_id = ?', [$id]);
        $this->db->delete('quotations', 'id = ?', [$id]);
        echo json_encode(['success' => true]);
    }
}
