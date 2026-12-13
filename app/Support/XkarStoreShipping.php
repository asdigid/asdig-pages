<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class XkarStoreShipping
{
    public static function methods(): Builder
    {
        return DB::table('xkar_store_shipping_methods');
    }

    public static function options(array $settings): array
    {
        $options = [];
        if (($settings['store_pickup'] ?? '') === '1') {
            $options['pickup'] = ['name' => 'Pickup', 'fee' => 0, 'estimate' => null];
        }
        if (filled($settings['store_shipping'] ?? null)) {
            $options['shipping'] = ['name' => 'Standard shipping', 'fee' => (int) $settings['store_shipping'], 'estimate' => null];
        }
        foreach (self::methods()->where('active', true)->orderBy('name')->orderBy('id')->get() as $method) {
            $options['shipping:'.$method->id] = ['name' => $method->name, 'fee' => (int) $method->fee, 'estimate' => $method->estimate];
        }

        return $options;
    }
}
