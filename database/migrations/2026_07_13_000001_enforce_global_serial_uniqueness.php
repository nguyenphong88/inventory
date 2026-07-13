<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const INDEX = 'serial_numbers_serial_unique';

    public function up(): void
    {
        if ($this->globalUniqueIndexExists()) {
            return;
        }

        $duplicates = DB::table('serial_numbers')
            ->select('serial')
            ->selectRaw('COUNT(*) AS duplicate_count')
            ->groupBy('serial')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('serial')
            ->limit(10)
            ->get();

        if ($duplicates->isNotEmpty()) {
            $samples = $duplicates
                ->map(fn ($row): string => (string) $row->serial.' ('.(int) $row->duplicate_count.')')
                ->implode(', ');

            throw new \RuntimeException(
                'Không thể áp dụng ràng buộc serial duy nhất toàn hệ thống vì đang có dữ liệu trùng. '
                .'Hãy xử lý các serial trùng rồi chạy cập nhật lại. Ví dụ: '.$samples
            );
        }

        Schema::table('serial_numbers', function (Blueprint $table): void {
            $table->unique('serial', self::INDEX);
        });
    }

    public function down(): void
    {
        if (! $this->globalUniqueIndexExists()) {
            return;
        }

        Schema::table('serial_numbers', function (Blueprint $table): void {
            $table->dropUnique(self::INDEX);
        });
    }

    private function globalUniqueIndexExists(): bool
    {
        return collect(DB::select('SHOW INDEX FROM serial_numbers WHERE Key_name = ?', [self::INDEX]))
            ->contains(fn ($index): bool => (int) $index->Non_unique === 0);
    }
};
