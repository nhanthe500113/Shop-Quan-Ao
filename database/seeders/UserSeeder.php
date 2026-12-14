<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Cột cuối: hồ sơ số đo [chiều cao cm, cân nặng kg, giới tính, kiểu mặc] dùng cho tư vấn chọn size (null = chưa nhập)
        $users = [
            ['Quản trị viên', 'admin@redcherry.vn', '0999999999', 'Trụ sở chính RedCherry, 1 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 'admin', null],
            ['Bùi Thị Kiều Ngân', 'ngan.bui@example.com', '0901234567', '123 Nguyễn Văn Linh, Phường 1, Quận Tân Bình, Hồ Chí Minh', 'customer', [158, 50, 'female', 'regular']],
            ['Trần Minh Khoa', 'khoa.tran@example.com', '0912345678', '45 Lý Thường Kiệt, Quận 10, TP. Hồ Chí Minh', 'customer', [172, 68, 'male', 'loose']],
            ['Lê Thu Hà', 'ha.le@example.com', '0987654321', '78 Trần Phú, Quận Hải Châu, Đà Nẵng', 'customer', null], // chưa có số đo: test trường hợp khách mới
        ];

        foreach ($users as [$name, $email, $phone, $address, $role, $body]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('123456'),
                'phone' => $phone,
                'address' => $address,
                'role' => $role,
                'height_cm' => $body[0] ?? null,
                'weight_kg' => $body[1] ?? null,
                'body_gender' => $body[2] ?? null,
                'body_fit' => $body[3] ?? null,
            ]);
        }
    }
}
