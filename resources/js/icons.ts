import {
    BriefcaseBusiness,
    Building2,
    Calendar,
    CalendarCheck,
    CalendarOff,
    Circle,
    Contact,
    FileText,
    Image,
    Key,
    LayoutDashboard,
    List,
    ListTodo,
    Newspaper,
    Package,
    Shield,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Smartphone,
    SquareKanban,
    Tag,
    Truck,
    User,
    UserCog,
    UserRound,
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
    calendar: Calendar,
    'calendar-check': CalendarCheck,
    'calendar-off': CalendarOff,
    list: List,
    'user-round': UserRound,
    'shopping-bag': ShoppingBag,
    package: Package,
    tag: Tag,
    truck: Truck,
    'file-text': FileText,
    newspaper: Newspaper,
    image: Image,
};

export function registerNavigationIcon(name: string, icon: Component): void {
    icons[name] = icon;
}

export function resolveNavigationIcon(name: string): Component {
    return icons[name] ?? Circle;
}
