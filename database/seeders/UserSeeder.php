<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Quản trị viên', 'admin@redcherry.vn', '0999999999', 'Trụ sở chính RedCherry, 1 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 'admin'],
            ['Bùi Thị Kiều Ngân', 'ngan.bui@example.com', '0901234567', '123 Nguyễn Văn Linh, Phường 1, Quận Tân Bình, Hồ Chí Minh', 'customer'],
            ['Trần Minh Khoa', 'khoa.tran@example.com', '0912345678', '45 Lý Thường Kiệt, Quận 10, TP. Hồ Chí Minh', 'customer'],
            ['Lê Thu Hà', 'ha.le@example.com', '0987654321', '78 Trần Phú, Quận Hải Châu, Đà Nẵng', 'customer'],
        ];

        foreach ($users as [$name, $email, $phone, $address, $role]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('123456'),
                'phone' => $phone,
                'address' => $address,
                'role' => $role,
            ]);
        }
    }
}
