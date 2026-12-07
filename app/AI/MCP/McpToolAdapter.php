<?php

namespace App\AI\MCP;

use App\AI\Exceptions\AiException;
use App\AI\Tools\ToolContext;
use App\AI\Tools\ToolDefinition;
use App\AI\Tools\ToolExecutor;
use App\AI\Tools\ToolRegistry;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * پل بین تعریف ابزار داخلی و پروتکل MCP — همه فراخوانی‌ها از ToolExecutor عبور می‌کنند
 * (مجوز، Scope، اعتبارسنجی، تأیید عملیات حساس و ثبت لاگ).
 */
class McpToolAdapter extends Tool
{
    public function __construct(protected ToolDefinition $definition)
    {
        $this->name = $definition->name;
        $this->title = $definition->title;
        $this->description = app(ToolRegistry::class)->description($definition);
    }

    public function definition(): ToolDefinition
    {
        return $this->definition;
    }

    public function annotations(): array
    {
        return [
            'readOnlyHint'    => $this->definition->readOnly,
            'destructiveHint' => $this->definition->destructive,
            'idempotentHint'  => $this->definition->readOnly,
            'openWorldHint'   => false,
        ];
    }

    public function toArray(): array
    {
        return [
            'name'        => $this->name(),
            'title'       => $this->title(),
            'description' => $this->description(),
            'inputSchema' => $this->definition->inputSchema(),
            'annotations' => ['title' => $this->title()] + $this->annotations(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $httpRequest = request();
        $user = $request->user();
        if (! $user) {
            return Response::error('Unauthenticated.');
        }

        $ctx = new ToolContext(
            user: $user,
            channel: ToolContext::CHANNEL_MCP,
            traceId: AiException::newTraceId(),
            connection: $httpRequest->attributes->get('ai_connection'),
            ip: $httpRequest->ip(),
        );

        $result = app(ToolExecutor::class)->execute($this->definition->name, $request->all(), $ctx);
        $payload = $result->toArray();

        if ($result->isError()) {
            return Response::error(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return Response::structured($payload);
    }
}
