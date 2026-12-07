<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Models\Product;

class SetProductPublished extends ToolDefinition
{
    public string $name = 'set_product_published';
    public string $title = 'انتشار / لغو انتشار محصول';
    public string $description = 'انتشار محصول در سایت عمومی یا خارج کردن آن از سایت. عملیات حساس: نیازمند تأیید مدیر.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.product.edit'];
    public bool $readOnly = false;
    public bool $sensitive = true;

    public function properties(): array
    {
        return [
            'id'        => ['type' => 'integer', 'description' => 'شناسه محصول'],
            'published' => ['type' => 'boolean', 'description' => 'true = انتشار، false = لغو انتشار'],
        ];
    }

    public function required(): array
    {
        return ['id', 'published'];
    }

    public function rules(): array
    {
        return ['id' => ['required', 'integer', 'exists:products,id'], 'published' => ['required', 'boolean']];
    }

    public function precheck(array $args, ToolContext $ctx): void
    {
        $p = Product::findOrFail($args['id']);
        if ((bool) $p->is_published === (bool) $args['published']) {
            throw new ToolException('وضعیت انتشار محصول همین حالا نیز همین است؛ تغییری لازم نیست.', 'no_change');
        }
    }

    public function summarize(array $args, ToolContext $ctx): string
    {
        $p = Product::find($args['id']);

        return ($args['published'] ? 'انتشار' : 'لغو انتشار').' محصول «'.($p?->name ?? '#'.$args['id']).'» در سایت عمومی';
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $p = Product::findOrFail($args['id']);
        $from = (bool) $p->is_published;
        $p->update(['is_published' => (bool) $args['published']]);
        audit('product.status_changed', 'catalog', $p, ['is_published' => $from ? 1 : 0], ['is_published' => $args['published'] ? 1 : 0, 'via' => 'ai']);

        return ['message' => $args['published'] ? "محصول «{$p->name}» منتشر شد." : "محصول «{$p->name}» از سایت خارج شد.", 'id' => $p->id];
    }
}
