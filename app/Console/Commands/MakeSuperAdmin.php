<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeSuperAdmin extends Command
{
    protected $signature = 'dms:make-super-admin {email?}';
    protected $description = 'إنشاء سوبر ادمن جديد أو ترقية مستخدم موجود';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('الإيميل');

        if ($user = User::where('email', $email)->first()) {
            $user->role = User::ROLE_SUPER;
            $user->is_active = true;
            $user->save();
            $this->info("تمت ترقية {$email} لسوبر ادمن.");
            return self::SUCCESS;
        }

        $name     = $this->ask('الاسم');
        $password = (string) $this->secret('كلمة السر (8 أحرف على الأقل)');

        if (strlen($password) < 8) {
            $this->error('كلمة السر قصيرة.');
            return self::FAILURE;
        }

        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;          // بيتعمله hash تلقائياً (cast)
        $user->role = User::ROLE_SUPER;
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        $this->info("تم إنشاء السوبر ادمن {$email}.");
        return self::SUCCESS;
    }
}
