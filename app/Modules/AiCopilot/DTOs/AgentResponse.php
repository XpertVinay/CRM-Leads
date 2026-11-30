<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\DTOs;

final class AgentResponse
{
    public function __construct(
        public readonly string $message,
        public readonly string $type = 'text',       // text | navigate | create_form | data_table | checklist | confirmation | error
        public readonly ?array $action = null,        // structured action payload
        public readonly ?array $quickActions = null,  // suggested follow-up chips
        public readonly string $agentName = '',
        public readonly bool $success = true,
    ) {}

    /** Navigate the user to a CRM page. */
    public static function navigate(
        string $message,
        string $routeName,
        string $url,
        array $params = [],
        ?string $highlightSelector = null,
        array $quickActions = [],
        string $agentName = 'Navigation Agent',
    ): self {
        return new self(
            message: $message,
            type: 'navigate',
            action: [
                'type'      => 'navigate',
                'route'     => $routeName,
                'url'       => $url,
                'params'    => $params,
                'highlight' => $highlightSelector,
            ],
            quickActions: $quickActions,
            agentName: $agentName,
        );
    }

    /** Display a data preview table (leads, analytics, etc.). */
    public static function dataTable(
        string $message,
        array $columns,
        array $rows,
        ?array $viewAction = null,
        string $agentName = '',
    ): self {
        return new self(
            message: $message,
            type: 'data_table',
            action: [
                'type'       => 'data_table',
                'columns'    => $columns,
                'rows'       => $rows,
                'viewAction' => $viewAction,
            ],
            agentName: $agentName,
        );
    }

    /** Step-by-step checklist response. */
    public static function checklist(
        string $message,
        array $steps,
        string $agentName = 'Onboarding Agent',
    ): self {
        return new self(
            message: $message,
            type: 'checklist',
            action: ['type' => 'checklist', 'steps' => $steps],
            agentName: $agentName,
        );
    }

    /** Permission denied. */
    public static function forbidden(string $message): self
    {
        return new self(
            message: $message,
            type: 'error',
            success: false,
        );
    }

    /** Simple text reply. */
    public static function text(string $message, string $agentName = '', array $quickActions = []): self
    {
        return new self(
            message: $message,
            type: 'text',
            quickActions: $quickActions,
            agentName: $agentName,
        );
    }

    /** Inline mini-form for creating records. */
    public static function createForm(
        string $message,
        string $formType,
        array $fields,
        string $submitLabel = 'Create',
        string $agentName = '',
    ): self {
        return new self(
            message: $message,
            type: 'create_form',
            action: [
                'type'        => 'create_form',
                'formType'    => $formType,
                'fields'      => $fields,
                'submitLabel' => $submitLabel,
            ],
            agentName: $agentName,
        );
    }

    public function toArray(): array
    {
        return [
            'message'      => $this->message,
            'type'         => $this->type,
            'action'       => $this->action,
            'quickActions' => $this->quickActions,
            'agentName'    => $this->agentName,
            'success'      => $this->success,
        ];
    }
}
