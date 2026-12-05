<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $database = env('DB_DATABASE');
        if (empty($database) || app()->environment('testing') || $database === ':memory:') {
            return;
        }

        // Đã loại bỏ các dấu ngoặc đơn thừa thãi ở phần FROM và JOIN
        DB::statement("
            CREATE VIEW `view_invoice_history` AS 
            SELECT 
                `i`.`id` AS `id`,
                `i`.`invoice_number` AS `invoice_number`,
                `u`.`name` AS `customer_name`,
                `o`.`id` AS `order_id`,
                `p`.`payment_method` AS `payment_method`,
                `p`.`payment_status` AS `payment_status`,
                `p`.`amount` AS `amount`,
                `i`.`issued_date` AS `issued_date` 
            FROM `$database`.`invoices` `i`
            JOIN `$database`.`payments` `p` ON `i`.`payment_id` = `p`.`id`
            JOIN `$database`.`orders` `o` ON `p`.`order_id` = `o`.`id`
            JOIN `$database`.`users` `u` ON `o`.`user_id` = `u`.`id`
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS `view_invoice_history`");
    }
};