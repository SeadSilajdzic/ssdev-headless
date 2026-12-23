import { router } from '@inertiajs/vue3';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import ActivityItem from '@headless/components/crm/ActivityItem.vue';
import type { CrmActivity } from '@headless/types/crm';

enableAutoUnmount(afterEach);
afterEach(() => vi.restoreAllMocks());

function mountItem(activity: Partial<CrmActivity>, canEdit = true) {
    return mount(ActivityItem, {
        props: {
            activity: {
                id: 5,
                type: 'task',
                body: 'Call back',
                subject: { type: 'deal', id: 1, name: 'Website' },
                author: null,
                assignee: null,
                due_on: '2026-01-01',
                overdue: true,
                completed_at: null,
                can_delete: false,
                created_at: null,
                ...activity,
            },
            activitiesUrl: '/crm/activities',
            canEdit,
        },
    });
}

it('completes an open task and reopens a finished one', async () => {
    const put = vi.spyOn(router, 'put').mockImplementation(() => {});
    const remove = vi.spyOn(router, 'delete').mockImplementation(() => {});

    await mountItem({}).get('[data-test="toggle-task"]').trigger('click');
    await mountItem({ completed_at: '2026-01-02T10:00:00+00:00' }).get('[data-test="toggle-task"]').trigger('click');

    expect(put).toHaveBeenCalledWith('/crm/activities/5/completion', {}, expect.anything());
    expect(remove).toHaveBeenCalledWith('/crm/activities/5/completion', expect.anything());
});

it('offers only what the user may do', () => {
    expect(mountItem({ type: 'note' }).find('[data-test="toggle-task"]').exists()).toBe(false);
    expect(mountItem({}, false).find('[data-test="toggle-task"]').exists()).toBe(false);
    expect(mountItem({}).find('[data-test="delete-activity"]').exists()).toBe(false);
    expect(mountItem({ can_delete: true }).find('[data-test="delete-activity"]').exists()).toBe(true);
});
