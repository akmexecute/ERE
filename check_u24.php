<?php

use App\Domains\User\Models\User;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$u = User::find(24);
if ($u) {
    echo "User 24:\n";
    echo "Name: {$u->name}\n";
    echo "Email: {$u->email}\n";
    echo "Phone: {$u->phone}\n";
    echo "Status: {$u->status}\n";
    echo "Roles:\n";
    foreach ($u->roles as $r) {
        echo " - {$r->slug} ({$r->name})\n";
    }
} else {
    echo "User 24 not found.\n";
}

$u4 = User::find(4);
if ($u4) {
    echo "\nUser 4:\n";
    echo "Name: {$u4->name}\n";
    echo "Email: {$u4->email}\n";
    echo "Phone: {$u4->phone}\n";
    echo "Status: {$u4->status}\n";
    echo "Roles:\n";
    foreach ($u4->roles as $r) {
        echo " - {$r->slug} ({$r->name})\n";
    }
}

echo "\nLogin histories for 24 or 4:\n";
$histories = DB::table('login_histories')
    ->orderByDesc('id')
    ->limit(10)
    ->get();
foreach ($histories as $h) {
    echo "ID: {$h->id} | User: {$h->user_id} | Identifier: {$h->phone_or_email} | Auth: {$h->auth_method} | Succeeded: ".($h->succeeded ? 'YES' : 'NO').' | Suspicious: '.($h->is_suspicious ? 'YES' : 'NO')." | Created: {$h->created_at}\n";
}
