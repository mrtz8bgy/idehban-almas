<?php

namespace App\AI\Tools\Sets\Catalog;

use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolException;
use App\Models\Product;

class DeleteProduct extends ToolDefinition
{
    public string $name = 'delete_product';
    public string $title = 'حذف محصول';
    public string $description = 'حذف محصولی که در هیچ سفارشی استفاده نشده است. عملیات حساس و مخرب: نیازمند تأیید مدیر.';
    public string $group = 'catalog';
    public string|array $permission = ['ai.mcp.access', 'catalog.product.delete'];
    public bool $readOnly = false;
    public bool $destructive = true;
    public bool $sensitive = true;

    public function properties(): array
    {
        return ['id' => ['type' => 'integer', 'description' => 'شناسه محصول']];
    }

    public function required(): array
    {
        return ['id'];
    }

    public function rules(): array
    {
        return ['id' => ['required', 'integer', 'exists:products,id']];
    }

    public function precheck(array $args, ToolContext $ctx): void
    {
        if (Product::findOrFail($args['id'])->orders()->exists()) {
            throw new ToolException('این محصول در سفارش‌ها استفاده شده و حذف آن ممکن نیست؛ می‌توانید آن را از انتشار خارج کنید.', 'has_orders');
        }
    }

    public function summarize(array $args, ToolContext $ctx): string
    {
        $p = Product::find($args['id']);

        return 'حذف محصول «'.($p?->name ?? '#'.$args['id']).'» (کد '.($p?->code ?? '—').')';
    }

    public function handle(array $args, ToolContext $ctx): array
    {
        $this->precheck($args, $ctx);
        $p = Product::findOrFail($args['id']);
        $name = $p->name;
        $p->delete();
        audit('product.deleted', 'catalog', $p, ['name' => $name], ['via' => 'ai']);

        return ['message' => "محصول «{$name}» حذف شد."];
    }
}
