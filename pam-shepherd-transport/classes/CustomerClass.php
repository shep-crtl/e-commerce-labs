<?php
require_once __DIR__ . '/../core/db_class.php';

class CustomerClass extends Database
{
    public function adminExists(): bool
    {
        $stmt = $this->conn->prepare('SELECT customer_id FROM customer WHERE user_role = 1 LIMIT 1');
        if (!$stmt) return false;
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->conn->prepare('SELECT customer_id FROM customer WHERE customer_email = ? LIMIT 1');
        if (!$stmt) return false;
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function registerUser(string $name, string $email, string $password, string $country, string $city, string $contact, int $role = 2): bool
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $roleInt = ($role === 1) ? 1 : 2;
        $stmt = $this->conn->prepare(
            'INSERT INTO customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) return false;
        $stmt->bind_param('ssssssi', $name, $email, $hash, $country, $city, $contact, $roleInt);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function loginUser(string $email, string $password): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM customer WHERE customer_email = ? LIMIT 1');
        if (!$stmt) return null;
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row && password_verify($password, $row['customer_pass'])) {
            return $row;
        }
        return null;
    }

    public function getTableCount(string $table): int
    {
        $allowed = [
            'customer', 'system_settings', 'routes', 'ticket_classes',
            'route_class_prices', 'bus_seat_config', 'bus_allocations',
            'schedules', 'bookings', 'booking_seats', 'private_rentals',
            'payments', 'enquiries'
        ];
        if (!in_array($table, $allowed, true)) return -1;
        $res = $this->conn->query("SELECT COUNT(*) AS cnt FROM `$table`");
        return $res ? (int)$res->fetch_assoc()['cnt'] : -1;
    }
}
?>