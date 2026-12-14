<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - Code review of controller wrapper return type declarations.
 *
 * Independently developed:
 * - Controller abstraction layer for registration, login, and admin checks.
 * - Integration between account actions and CustomerClass.
 */

require_once(__DIR__ . '/../classes/CustomerClass.php');

function check_admin_exists_ctr(): bool {
    $cust = new CustomerClass();
    return $cust->adminExists();
}

function check_email_exists_ctr(string $email): bool {
    $cust = new CustomerClass();
    return $cust->emailExists($email);
}

function register_customer_ctr(string $name, string $email, string $password, string $country, string $city, string $contact, int $role = 2): bool {
    $cust = new CustomerClass();
    return $cust->registerUser($name, $email, $password, $country, $city, $contact, $role);
}

function login_customer_ctr(string $email, string $password): ?array {
    $cust = new CustomerClass();
    return $cust->loginUser($email, $password);
}

function get_table_row_count_ctr(string $table): int {
    $cust = new CustomerClass();
    return $cust->getTableCount($table);
}

function get_user_profile_ctr(int $customerId): ?array {
    $cust = new CustomerClass();
    return $cust->getUserById($customerId);
}
?>