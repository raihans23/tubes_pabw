<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

Artisan::command('transistock:about', function () {
    $this->info('TransiStock — Laravel 13 inventory and POS application.');
})->purpose('Display TransiStock application information');

Artisan::command('transistock:password {email} {password}', function () {
    $email = (string) $this->argument('email');
    $password = (string) $this->argument('password');

    if (strlen($password) < 8) {
        $this->error('Password minimal 8 karakter.');
        return 1;
    }

    $exists = DB::table('users')->where('email', $email)->exists();
    if (!$exists) {
        $this->error('Akun dengan email tersebut tidak ditemukan.');
        return 1;
    }

    DB::table('users')->where('email', $email)->update(['password' => Hash::make($password)]);
    $this->info('Password untuk '.$email.' berhasil diperbarui.');
    return 0;
})->purpose('Reset password akun TransiStock berdasarkan email');
