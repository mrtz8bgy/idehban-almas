<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('settings.flat') as $key => $def) {
            SystemSetting::firstOrCreate(
                ['key' => $key],
                [
                    'value' => match ($def['type']) {
                        'bool'  => $def['default'] ? '1' : '0',
                        'int'   => (string) $def['default'],
                        default => $def['default'],
                    },
                    'group' => $def['group'],
                    'type'  => $def['type'],
                ],
            );
        }
    }
}
