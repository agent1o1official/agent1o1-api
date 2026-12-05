<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A custom node's colour used to be any string up to 20 characters, and the
 * workflow editor wrote it into HTML, so a crafted value could run script in
 * a colleague's session. Requests now only accept `#rrggbb`; this clears any
 * stored value that is not, so the node falls back to its default colour.
 */
return new class extends Migration
{
    private const string HEX_COLOR = '/^#[0-9a-fA-F]{6}$/';

    public function up(): void
    {
        DB::table('custom_nodes')
            ->whereNotNull('color')
            ->orderBy('id')
            ->chunkById(200, function ($nodes): void {
                $invalidIds = $nodes
                    ->reject(fn (object $node): bool => preg_match(self::HEX_COLOR, (string) $node->color) === 1)
                    ->pluck('id');

                if ($invalidIds->isNotEmpty()) {
                    DB::table('custom_nodes')->whereIn('id', $invalidIds)->update(['color' => null]);
                }
            });
    }

    public function down(): void
    {
        // The cleared values were unsafe, so there is nothing worth restoring.
    }
};
