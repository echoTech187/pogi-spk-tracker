<?php
/**
 * Script untuk memastikan 100% dokter hanya memiliki PIC Admin ber-role ADMIN_POGI.
 * Menghilangkan peran SUPER_ADMIN / ADMIN_PUSAT / ADMIN_CABANG dari penugasan PIC dokter.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$adminPogiUsers = DB::table('users')
    ->where('role', 'ADMIN_POGI')
    ->where('is_active', true)
    ->orderBy('full_name')
    ->get();

echo "Admin POGI yang aktif (" . $adminPogiUsers->count() . " orang):\n";
foreach ($adminPogiUsers as $u) {
    echo "- {$u->full_name} ({$u->id})\n";
}

$adminPogiIds = $adminPogiUsers->pluck('id')->all();

$allDocs = DB::table('doctors')->orderBy('id')->get();
$reassignedCount = 0;

foreach ($allDocs as $idx => $doc) {
    if (!$doc->assigned_pic_id || !in_array($doc->assigned_pic_id, $adminPogiIds)) {
        // Reassign to one of the 5 ADMIN_POGI users evenly
        $targetAdmin = $adminPogiUsers[$idx % count($adminPogiUsers)];
        DB::table('doctors')->where('id', $doc->id)->update([
            'assigned_pic_id' => $targetAdmin->id,
            'updated_at' => now(),
        ]);
        $reassignedCount++;
    }
}

echo "\nBerhasil memperbarui penugasan PIC:\n";
echo "- Total dokter diperiksa: " . $allDocs->count() . "\n";
echo "- Dokter dialihkan ke ADMIN_POGI: {$reassignedCount}\n";

$picCounts = DB::table('doctors')
    ->join('users', 'doctors.assigned_pic_id', '=', 'users.id')
    ->select('users.full_name', 'users.role', DB::raw('count(*) as total'))
    ->groupBy('users.full_name', 'users.role')
    ->get();

echo "\nDistribusi Dokter per PIC Admin:\n";
foreach ($picCounts as $pc) {
    echo "- {$pc->full_name} ({$pc->role}): {$pc->total} dokter\n";
}
