<?php
// includes/log_activity.php

class ActivityLogger {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Log activity ke database
     */
    public function log($id_user, $activity_type, $description, $additional_data = null) {
        // Dapatkan IP address user
        $ip_address = $this->getClientIP();
        
        // Dapatkan user agent
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? 
                     mysqli_real_escape_string($this->conn, $_SERVER['HTTP_USER_AGENT']) : '';
        
        // Jika ada additional data, tambahkan ke description
        if ($additional_data) {
            if (is_array($additional_data)) {
                $additional_data = json_encode($additional_data, JSON_UNESCAPED_UNICODE);
            }
            $description .= " | Data: " . $additional_data;
        }
        
        $description = mysqli_real_escape_string($this->conn, $description);
        
        // Insert log ke database - sesuaikan dengan struktur tabel Anda
        $query = "INSERT INTO tb_log_activity 
                  (id_user, activity_type, activity_description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "issss", $id_user, $activity_type, $description, $ip_address, $user_agent);
        
        return mysqli_stmt_execute($stmt);
    }
    
    /**
     * Get client IP address
     */
    private function getClientIP() {
        $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
                   'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (isset($_SERVER[$key]) && !empty($_SERVER[$key])) {
                $ip_list = explode(',', $_SERVER[$key]);
                $ip = trim(end($ip_list));
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return 'UNKNOWN';
    }
    
    /**
     * Get recent activities
     */
    public function getRecentActivities($limit = 50, $user_id = null, $activity_type = null) {
        $where = [];
        $params = [];
        $types = "";
        
        if ($user_id) {
            $where[] = "l.id_user = ?";
            $params[] = $user_id;
            $types .= "i";
        }
        
        if ($activity_type) {
            $where[] = "l.activity_type = ?";
            $params[] = $activity_type;
            $types .= "s";
        }
        
        $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        $query = "SELECT 
                    l.*,
                    u.nama_lengkap,
                    u.username,
                    u.role
                  FROM tb_log_activity l
                  JOIN tb_user u ON l.id_user = u.id_user
                  $where_clause
                  ORDER BY l.created_at DESC 
                  LIMIT ?";
        
        $params[] = $limit;
        $types .= "i";
        
        $stmt = mysqli_prepare($this->conn, $query);
        
        if ($params) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $activities = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $activities[] = $row;
        }
        
        return $activities;
    }
    
    /**
     * Get activity statistics
     */
    public function getStatistics($start_date = null, $end_date = null) {
        $where = [];
        $params = [];
        $types = "";
        
        if ($start_date) {
            $where[] = "DATE(created_at) >= ?";
            $params[] = $start_date;
            $types .= "s";
        }
        
        if ($end_date) {
            $where[] = "DATE(created_at) <= ?";
            $params[] = $end_date;
            $types .= "s";
        }
        
        $where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";
        
        // Query untuk statistik
        $query = "SELECT 
                    COUNT(*) as total_activities,
                    COUNT(DISTINCT id_user) as total_users,
                    IFNULL(activity_type, 'unknown') as activity_type,
                    COUNT(*) as count,
                    DATE(created_at) as date,
                    HOUR(created_at) as hour
                  FROM tb_log_activity
                  $where_clause
                  GROUP BY activity_type, DATE(created_at), HOUR(created_at)
                  ORDER BY date DESC, hour DESC";
        
        $stmt = mysqli_prepare($this->conn, $query);
        
        if ($params) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $stats = [
            'total_activities' => 0,
            'total_users' => 0,
            'by_type' => [],
            'by_date' => [],
            'by_hour' => []
        ];
        
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['total_activities']) {
                $stats['total_activities'] = $row['total_activities'];
                $stats['total_users'] = $row['total_users'];
            }
            
            // Group by activity type
            $stats['by_type'][$row['activity_type']] = $row['count'];
            
            // Group by date
            if (!isset($stats['by_date'][$row['date']])) {
                $stats['by_date'][$row['date']] = 0;
            }
            $stats['by_date'][$row['date']] += $row['count'];
            
            // Group by hour
            if (!isset($stats['by_hour'][$row['hour']])) {
                $stats['by_hour'][$row['hour']] = 0;
            }
            $stats['by_hour'][$row['hour']] += $row['count'];
        }
        
        return $stats;
    }
    
    /**
     * Clean old logs (older than 90 days)
     */
    public function cleanOldLogs($days = 90) {
        $query = "DELETE FROM tb_log_activity 
                  WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $days);
        
        return mysqli_stmt_execute($stmt);
    }
}
?>