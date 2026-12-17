<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // role và status KHÔNG nằm trong $fillable nên phải gán tay -> đúng chủ đích bảo mật
        $accounts = [
            ['Quản trị viên',   'admin@shop.test',       'Admin@123', 'admin', 'active', '0901000001'],
            ['Nguyễn Minh Anh', 'user1@shop.test',       'User@123',  'user',  'active', '0901234567'],
            ['Trần Quốc Bảo',   'user2@shop.test',       'User@123',  'user',  'active', '0902345678'],
            ['Lê Thảo Vy',      'vy.le@example.test',    'User@123',  'user',  'active', '0903456789'],
            ['Phạm Hoàng Nam',  'nam.pham@example.test', 'User@123',  'user',  'active', '0904567890'],
            ['Đỗ Ngọc Hân',     'han.do@example.test',   'User@123',  'user',  'active', '0905678901'],
            ['Vũ Gia Huy',      'huy.vu@example.test',   'User@123',  'user',  'active', '0906789012'],
            ['Tài khoản Khóa',  'locked@shop.test',      'User@123',  'user',  'locked', '0909999999'],
        ];

        foreach ($accounts as [$name, $email, $pass, $role, $status, $phone]) {
            $u = User::firstOrNew(['email' => $email]);
            if (!$u->exists) {
                $u->full_name = $name;
                $u->password  = $pass;
                $u->phone     = $phone;
                $u->role      = $role;
                $u->status    = $status;
                $u->save();
            }
        }

        // Sổ địa chỉ mẫu (idempotent)
        $addresses = [
            'user1@shop.test' => [
                ['Nguyễn Minh Anh', '0901234567', '123 Lê Lợi, Phường Bến Nghé, Quận 1, TP.HCM', true],
                ['Nguyễn Minh Anh (Văn phòng)', '0901234567', '45 Nguyễn Huệ, Quận 1, TP.HCM', false],
            ],
            'user2@shop.test' => [
                ['Trần Quốc Bảo', '0902345678', '88 Hai Bà Trưng, Phường Đa Kao, Quận 1, TP.HCM', true],
            ],
            'vy.le@example.test' => [
                ['Lê Thảo Vy', '0903456789', '19 Võ Văn Tần, Quận 3, TP.HCM', true],
                ['Lê Thảo Vy (Nhà riêng)', '0903456789', '210 Cách Mạng Tháng 8, Quận 10, TP.HCM', false],
            ],
            'nam.pham@example.test' => [
                ['Phạm Hoàng Nam', '0904567890', '56 Phan Xích Long, Phú Nhuận, TP.HCM', true],
            ],
        ];

        foreach ($addresses as $email => $list) {
            $user = User::where('email', $email)->first();
            if (!$user || $user->addresses()->exists()) {
                continue;
            }
            foreach ($list as [$rName, $rPhone, $addr, $isDefault]) {
                UserAddress::create([
                    'user_id'        => $user->id,
                    'receiver_name'  => $rName,
                    'receiver_phone' => $rPhone,
                    'address'        => $addr,
                    'is_default'     => $isDefault,
                ]);
            }
        }
    }
}
