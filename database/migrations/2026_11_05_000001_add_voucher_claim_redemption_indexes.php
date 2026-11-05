<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes backing the Vouchers > Claims & Redemptions report.
     *
     * A claim is a row in `user_vouchers` and a redemption is a row in
     * `user_voucher_claims`. Neither table had any index beyond its primary key,
     * so the per-voucher period counts (and the detail user lists) fell back to
     * full table scans.
     *
     * @var array<int, array{table: string, name: string, columns: array<int, string>}>
     */
    private array $indexes = [
        [
            'table' => 'user_vouchers',
            'name' => 'idx_user_vouchers_voucher_created',
            'columns' => ['voucher_id', 'created_at'],
        ],
        [
            'table' => 'user_voucher_claims',
            'name' => 'idx_uvc_user_voucher_claimed',
            'columns' => ['user_voucher_id', 'claimed_at'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $index) {
            $table = $index['table'];
            $name = $index['name'];

            if (!Schema::hasTable($table) || Schema::hasIndex($table, $name)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($name, $index) {
                $blueprint->index($index['columns'], $name);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $index) {
            $table = $index['table'];
            $name = $index['name'];

            if (!Schema::hasTable($table) || !Schema::hasIndex($table, $name)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($name) {
                $blueprint->dropIndex($name);
            });
        }
    }
};
