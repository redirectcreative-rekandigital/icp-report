<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Revisi 28 Nov 2026: F4 becomes the default paper, also for the layout already saved. */
return new class extends Migration
{
    public function up(): void
    {
        $this->setPaper('f4');
    }

    /** No-op: the earlier choice is not recorded, so a rollback keeps F4. */
    public function down(): void {}

    private function setPaper(string $paper): void
    {
        $row = DB::table('settings')->where('key', 'report_layout')->first();
        $layout = $row?->value ? json_decode($row->value, true) : null;

        if (! is_array($layout)) {
            return;
        }

        $layout['paper_default'] = $paper;
        DB::table('settings')->where('key', 'report_layout')->update(['value' => json_encode($layout)]);
        app(Settings::class)->flush();
    }
};
