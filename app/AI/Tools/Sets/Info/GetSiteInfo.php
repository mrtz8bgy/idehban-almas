<?php

namespace App\AI\Tools\Sets\Info;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;

class GetSiteInfo extends ToolDefinition
{
    public string $name = 'get_site_info';
    public string $title = 'اطلاعات سایت';
    public string $description = 'اطلاعات پایه سایت ایده‌بان الماس: نام، شعار، تلفن و ایمیل عمومی، آدرس سایت، منطقه زمانی و واحد پول نمایش.';
    public string $group = 'info';
    public string|array $permission = 'ai.mcp.access';

    public function handle(array $args, ToolContext $ctx): array
    {
        return [
            'site_name'     => setting('site_name', config('app.name')),
            'tagline'       => setting('site_tagline'),
            'phone'         => setting('site_phone'),
            'email'         => setting('site_email'),
            'url'           => route('public.home'),
            'locale'        => app()->getLocale(),
            'timezone'      => config('app.timezone'),
            'calendar'      => 'jalali',
            'currency'      => ['display' => 'تومان', 'storage' => 'ریال'],
            'environment'   => app()->environment(),
        ];
    }
}
