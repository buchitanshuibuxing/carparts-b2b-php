<?php
class SystemController {
    private $db;
    public function __construct() { $this->db = Database::getInstance(); }

    public function health() {
        $cpuUsage = function_exists('sys_getloadavg') ? min(100, round(sys_getloadavg()[0] / shell_exec('nproc') * 100)) : 0;
        $totalMem = memory_get_usage(true);
        $usedMem = memory_get_usage(false);

        $dbStatus = 'connected';
        $dbResponseTime = 0;
        try {
            $start = microtime(true);
            $this->db->fetchOne("SELECT 1");
            $dbResponseTime = round((microtime(true) - $start) * 1000);
        } catch (Exception $e) { $dbStatus = 'disconnected'; }

        echo json_encode([
            'cpu' => ['usage' => $cpuUsage, 'cores' => (int)shell_exec('nproc')],
            'memory' => ['total' => round($totalMem / 1024 / 1024), 'used' => round($usedMem / 1024 / 1024), 'percent' => round(($usedMem / $totalMem) * 100)],
            'disk' => ['total' => $this->formatSize(disk_total_space('/')), 'used' => $this->formatSize(disk_total_space('/') - disk_free_space('/')), 'percent' => round((disk_total_space('/') - disk_free_space('/')) / disk_total_space('/') * 100)],
            'database' => ['status' => $dbStatus, 'responseTime' => $dbResponseTime],
            'server' => ['hostname' => gethostname(), 'php_version' => PHP_VERSION, 'uptime' => $this->getUptime()],
        ]);
    }

    public function logs() {
        $type = $_GET['type'] ?? 'out';
        $lines = min(500, max(1, intval($_GET['lines'] ?? 50)));

        $logFile = $type === 'error' ? '/var/log/nginx/error.log' : '/var/log/nginx/access.log';
        if (!file_exists($logFile)) { echo json_encode([]); return; }

        $content = shell_exec("tail -n $lines $logFile 2>/dev/null");
        echo json_encode(array_filter(explode("\n", $content)));
    }

    public function backup() {
        $config = require CONFIG_PATH . '/database.php';
        $backupDir = ROOT_PATH . '/backups';
        if (!is_dir($backupDir)) mkdir($backupDir, 0777, true);

        $filename = 'carparts_' . date('Ymd_His') . '.sql';
        $filepath = $backupDir . '/' . $filename;

        $cmd = sprintf('mysqldump -h %s -P %s -u %s -p%s %s > %s 2>&1',
            escapeshellarg($config['host']), escapeshellarg($config['port']),
            escapeshellarg($config['username']), escapeshellarg($config['password']),
            escapeshellarg($config['database']), escapeshellarg($filepath)
        );

        exec($cmd, $output, $returnCode);
        if ($returnCode !== 0) { http_response_code(500); echo json_encode(['error' => '备份失败']); return; }

        echo json_encode(['success' => true, 'message' => "备份成功: $filename", 'file' => $filename, 'size' => $this->formatSize(filesize($filepath))]);
    }

    private function getUptime() {
        if (PHP_OS_FAMILY === 'Linux') {
            $uptime = file_get_contents('/proc/uptime');
            $seconds = (int)explode(' ', $uptime)[0];
            return floor($seconds / 86400) . '天' . floor(($seconds % 86400) / 3600) . '小时';
        }
        return '未知';
    }

    private function formatSize($bytes) {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1024 * 1024) return round($bytes / 1024, 1) . ' KB';
        if ($bytes < 1024 * 1024 * 1024) return round($bytes / 1024 / 1024, 1) . ' MB';
        return round($bytes / 1024 / 1024 / 1024, 1) . ' GB';
    }
}
