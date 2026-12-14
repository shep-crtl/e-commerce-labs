<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of password_hash and password_verify usage.
 *
 * Independently developed:
 * - Customer and administrator database persistence and authentication queries.
 * - Role enforcement and account lookup methods.
 */

require_once __DIR__ . '/../core/db_class.php';

class CustomerClass extends Database
{
    public function adminExists(): bool
    {
        $stmt = $this->conn->prepare('SELECT customer_id FROM pst_customer WHERE user_role = 1 LIMIT 1');
        if (!$stmt) return false;
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->conn->prepare('SELECT customer_id FROM pst_customer WHERE customer_email = ? LIMIT 1');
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
            'INSERT INTO pst_customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, user_role)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) return false;
        $stmt->bind_param('ssssssi', $name, $email, $hash, $country, $city, $contact, $roleInt);
        try {
            $ok = $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            error_log('registerUser error: ' . $e->getMessage());
            $ok = false;
        }
        $stmt->close();
        return $ok;
    }

    public function getUserById(int $customerId): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT customer_id, customer_name, customer_email, customer_country, customer_city, customer_contact, user_role, created_at
             FROM pst_customer WHERE customer_id = ? LIMIT 1'
        );
        if (!$stmt) return null;
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function loginUser(string $email, string $password): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM pst_customer WHERE customer_email = ? LIMIT 1');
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
        $res = $this->conn->query("SELECT COUNT(*) AS cnt FROM `pst_$table`");
        return $res ? (int)$res->fetch_assoc()['cnt'] : -1;
    }
}
?>