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
            ['Đinh Võ Gia Huy', '24520656@gm.uit.edu.vn',       'Giahuy123', 'admin', 'active', '0901000001'],
            ['Đinh Võ Gia Huy', 'dvghuy2911@gmail.com',         'Giahuy123', 'user',  'active', '0901433975'],
            ['Nguyễn Minh Anh', 'minhanh.nguyen@paperclub.vn',  'User@123',  'user',  'active', '0901234567'],
            ['Trần Quốc Bảo',   'quocbao.tran@paperclub.vn',    'User@123',  'user',  'active', '0902345678'],
            ['Lê Thảo Vy',      'thaovy.le@paperclub.vn',       'User@123',  'user',  'active', '0903456789'],
            ['Phạm Hoàng Nam',  'hoangnam.pham@paperclub.vn',   'User@123',  'user',  'active', '0904567890'],
            ['Đỗ Ngọc Hân',     'ngochan.do@paperclub.vn',      'User@123',  'user',  'active', '0905678901'],
            ['Trần Văn Minh',   'vanminh.tran@paperclub.vn',    'User@123',  'user',  'locked', '0909999999'],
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

        // Sổ địa chỉ (idempotent)
        $addresses = [
            'dvghuy2911@gmail.com' => [
                ['Đinh Võ Gia Huy', '0901433975', 'Khu phố 6, Phường Linh Trung, TP. Thủ Đức, TP.HCM', true],
                ['Đinh Võ Gia Huy (Văn phòng)', '0901433975', '227 Nguyễn Văn Cừ, Phường 4, Quận 5, TP.HCM', false],
            ],
            'minhanh.nguyen@paperclub.vn' => [
                ['Nguyễn Minh Anh', '0901234567', '123 Lê Lợi, Phường Bến Nghé, Quận 1, TP.HCM', true],
                ['Nguyễn Minh Anh (Văn phòng)', '0901234567', '45 Nguyễn Huệ, Quận 1, TP.HCM', false],
            ],
            'quocbao.tran@paperclub.vn' => [
                ['Trần Quốc Bảo', '0902345678', '88 Hai Bà Trưng, Phường Đa Kao, Quận 1, TP.HCM', true],
            ],
            'thaovy.le@paperclub.vn' => [
                ['Lê Thảo Vy', '0903456789', '19 Võ Văn Tần, Quận 3, TP.HCM', true],
                ['Lê Thảo Vy (Nhà riêng)', '0903456789', '210 Cách Mạng Tháng 8, Quận 10, TP.HCM', false],
            ],
            'hoangnam.pham@paperclub.vn' => [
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
