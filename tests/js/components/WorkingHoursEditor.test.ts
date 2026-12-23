import { mount } from '@vue/test-utils';
import WorkingHoursEditor from '@headless/components/booking/WorkingHoursEditor.vue';
import type { WorkingHours } from '@headless/types/booking';

function mountEditor(hours: WorkingHours[], errors = {}) {
    return mount(WorkingHoursEditor, { props: { modelValue: hours, errors } });
}

it('adds and removes a stretch of the right day', async () => {
    const monday = { weekday: 1, starts_at: '08:00', ends_at: '12:00' };
    const wrapper = mountEditor([monday]);

    await wrapper.get('[data-test="weekday-2"] [data-test="add-hours"]').trigger('click');
    expect(wrapper.emitted('update:modelValue')![0][0]).toEqual([monday, { weekday: 2, starts_at: '09:00', ends_at: '17:00' }]);

    await wrapper.findAll('[data-test="weekday-1"] button')[0].trigger('click');
    expect(wrapper.emitted('update:modelValue')![1][0]).toEqual([{ weekday: 2, starts_at: '09:00', ends_at: '17:00' }]);
});

it('shows the server message at the entry it is about', () => {
    const wrapper = mountEditor([{ weekday: 3, starts_at: '12:00', ends_at: '08:00' }], { 'hours.0.ends_at': 'Too early.' });

    expect(wrapper.get('[data-test="weekday-3"]').text()).toContain('Too early.');
});
