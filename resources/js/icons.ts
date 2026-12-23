import {
    BriefcaseBusiness,
    Building2,
    Circle,
    Contact,
    Key,
    LayoutDashboard,
    ListTodo,
    Shield,
    ShieldCheck,
    SlidersHorizontal,
    Smartphone,
    SquareKanban,
    User,
    UserCog,
    Users,
} from '@lucide/vue';
import type { Component } from 'vue';

const icons: Record<string, Component> = {
    'layout-dashboard': LayoutDashboard,
    user: User,
    shield: Shield,
    key: Key,
    smartphone: Smartphone,
    users: Users,
    'shield-check': ShieldCheck,
    'building-2': Building2,
    'user-cog': UserCog,
    kanban: SquareKanban,
    contact: Contact,
    briefcase: BriefcaseBusiness,
    'list-todo': ListTodo,
    sliders: SlidersHorizontal,
};

export function registerNavigationIcon(name: string, icon: Component): void {
    icons[name] = icon;
}

export function resolveNavigationIcon(name: string): Component {
    return icons[name] ?? Circle;
}
