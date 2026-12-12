<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function supportsViews(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    public function up(): void
    {
        if (!$this->supportsViews()) {
            return;
        }

        DB::statement("
            CREATE OR REPLACE VIEW view_invoice_history AS
            SELECT i.id AS id,
                   i.invoice_number AS invoice_number,
                   u.name AS customer_name,
                   o.id AS order_id,
                   p.payment_method AS payment_method,
                   p.payment_status AS payment_status,
                   p.amount AS amount,
                   i.issued_date AS issued_date
            FROM invoices i
            JOIN payments p ON i.payment_id = p.id
            JOIN orders o ON p.order_id = o.id
            JOIN users u ON o.user_id = u.id
        ");

        DB::statement("
            CREATE OR REPLACE VIEW view_products_category AS
            SELECT p.id AS id,
                   p.name AS name,
                   c.name AS category_name,
                   p.price AS price,
                   p.quantity AS quantity
            FROM products p
            JOIN categories c ON p.category_id = c.id
        ");
    }

    public function down(): void
    {
        if (!$this->supportsViews()) {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS view_products_category');
        DB::statement('DROP VIEW IF EXISTS view_invoice_history');
    }
};
