<?php

namespace Ssdev\Headless\Features\Crm\Http;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Ssdev\Headless\Features\Crm\ActivityRepository;
use Ssdev\Headless\Features\Crm\ActivitySubject;
use Ssdev\Headless\Features\Crm\ActivityType;
use Ssdev\Headless\Features\Crm\Company;
use Ssdev\Headless\Features\Crm\Contact;
use Ssdev\Headless\Features\Crm\CrmPermission;
use Ssdev\Headless\Features\Crm\Deal;
use Ssdev\Headless\Features\Crm\Http\Resources\ActivityResource;
use Ssdev\Headless\Permissions\ActiveMembers;

/**
 * Props the pages of companies, contacts and deals share.
 */
final class RecordPageProps
{
    public function __construct(
        private ActivityRepository $activities,
        private ActiveMembers $members,
    ) {}

    /**
     * What the form of a new or existing record needs.
     *
     * @return array<string, mixed>
     */
    public function form(User $actor): array
    {
        return [
            'members' => $this->members->options(CrmPermission::View, $actor),
            'suggestUrls' => [
                ActivitySubject::Company->value => route('headless.crm.companies.suggest'),
                ActivitySubject::Contact->value => route('headless.crm.contacts.suggest'),
            ],
        ];
    }

    /**
     * @return array{edit: bool, delete: bool}
     */
    public function can(User $actor): array
    {
        return ['edit' => $actor->can(CrmPermission::Edit->value), 'delete' => $actor->can(CrmPermission::Delete->value)];
    }

    /**
     * @return array<string, mixed>
     */
    public function activities(Request $request, Company|Contact|Deal $subject): array
    {
        return [
            'activities' => ActivityResource::collection($this->activities->of($subject)->withQueryString())->response($request)->getData(true),
            'activityTypes' => array_column(ActivityType::cases(), 'value'),
            'activitiesUrl' => route('headless.crm.activities.store'),
        ];
    }
}
