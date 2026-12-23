<?php

namespace Ssdev\Headless\Features\Crm\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Ssdev\Headless\Features\Crm\ActivitySubject;
use Ssdev\Headless\Features\Crm\ActivityType;
use Ssdev\Headless\Features\Crm\CrmPermission;
use Ssdev\Headless\Permissions\ActiveMembers;
use Ssdev\Headless\Support\Records\AssignableMember;

final class SaveActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(ActiveMembers $members): array
    {
        return [
            'subject_type' => ['required', Rule::enum(ActivitySubject::class)],
            'subject_id' => ['required', 'integer'],
            'type' => ['required', Rule::enum(ActivityType::class)],
            'body' => ['required', 'string', 'max:5000'],
            'due_on' => ['nullable', 'prohibited_unless:type,'.ActivityType::Task->value, 'date_format:Y-m-d'],
            'assignee_id' => ['nullable', 'prohibited_unless:type,'.ActivityType::Task->value, new AssignableMember($members, CrmPermission::View, $this->user())],
        ];
    }

    public function subjectType(): ActivitySubject
    {
        return ActivitySubject::from($this->validated('subject_type'));
    }

    public function subjectId(): int
    {
        return (int) $this->validated('subject_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function fields(): array
    {
        return [
            'type' => ActivityType::from($this->validated('type')),
            'body' => $this->validated('body'),
            'due_on' => $this->validated('due_on'),
            'assignee_id' => $this->validated('assignee_id'),
        ];
    }
}
