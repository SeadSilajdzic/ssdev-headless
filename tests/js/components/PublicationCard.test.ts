import { enableAutoUnmount, mount } from '@vue/test-utils';
import PublicationCard from '@headless/components/cms/PublicationCard.vue';
import type { CmsEntry } from '@headless/types/cms';

enableAutoUnmount(afterEach);

const draft: CmsEntry = { id: 1, title: 'A', slug: 'a', status: 'draft', published_at: null, menu_position: null, author: null, updated_at: null, excerpt: null, body: null, cover: null };
const mountCard = (entry: Partial<CmsEntry> = {}, props = {}) => mount(PublicationCard, { props: { entry: { ...draft, ...entry }, url: '/x', canPublish: true, hasChanges: false, ...props } });

it('offers publishing a saved draft only', () => {
    expect(mountCard().get('[data-test="publish"]').attributes('disabled')).toBeUndefined();
    expect(mountCard({}, { hasChanges: true }).get('[data-test="publish"]').attributes('disabled')).toBeDefined();
    expect(mountCard().find('[data-test="unpublish"]').exists()).toBe(false);
});

it('offers only taking back what is published', () => {
    const wrapper = mountCard({ status: 'published', published_at: '2026-01-01T10:00:00Z' });

    expect(wrapper.find('[data-test="publish"]').exists()).toBe(false);
    expect(wrapper.find('[data-test="unpublish"]').exists()).toBe(true);
});

it('offers nothing without the permission', () => {
    expect(mountCard({}, { canPublish: false }).find('button').exists()).toBe(false);
});
