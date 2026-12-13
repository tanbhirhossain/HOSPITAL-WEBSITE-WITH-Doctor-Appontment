import {
    Banknote,
    Building2,
    CalendarCheck,
    CalendarOff,
    CalendarDays,
    FileText,
    Globe,
    Home,
    ImagePlus,
    Phone,
    Settings,
    HeartPulse,
    History,
    KeyRound,
    Receipt,
    LayoutDashboard,
    Search,
    ShieldCheck,
    Stethoscope,
    Tags,
    Users,
} from 'lucide-vue-next';
import type { NavGroup } from '../Types';

/**
 * Sidebar definition for the whole panel.
 *
 * Items are filtered at render time against the permissions shared by
 * `HandleInertiaRequests`, so a user only ever sees what they can open.
 */
export const adminNav: NavGroup[] = [
    {
        label: 'Overview',
        items: [{ title: 'Dashboard', href: '/admin', icon: LayoutDashboard, permission: 'dashboard.view' }],
    },
    {
        label: 'Doctor Management',
        items: [
            { title: 'Doctors', href: '/admin/doctors', icon: Stethoscope, permission: 'doctor.view' },
            { title: 'Departments', href: '/admin/doctors/departments', icon: Building2, permission: 'department.view' },
            { title: 'Categories', href: '/admin/doctors/categories', icon: Tags, permission: 'department.view' },
            { title: 'Symptoms', href: '/admin/doctors/symptoms', icon: HeartPulse, permission: 'symptom.view' },
            { title: 'Schedules', href: '/admin/doctors/schedules', icon: CalendarDays, permission: 'schedule.view' },
            { title: 'Time Off', href: '/admin/doctors/time-off', icon: CalendarOff, permission: 'doctor-leave.view' },
        ],
    },
    {
        label: 'Content',
        items: [
            {
                title: 'Centres of Excellence',
                href: '/admin/centres',
                icon: Building2,
                permission: 'centre.view',
            },
            {
                title: 'Critical Care',
                href: '/admin/critical-care',
                icon: HeartPulse,
                permission: 'critical-care.view',
            },
            {
                title: 'Page copy',
                href: '/admin/pages/about',
                icon: FileText,
                permission: 'page-section.view',
            },
            {
                title: 'Blog & News',
                href: '/admin/articles',
                icon: CalendarDays,
                permission: 'article.view',
            },
            {
                title: 'Health packages',
                href: '/admin/health-packages',
                icon: HeartPulse,
                permission: 'health-package.view',
            },
            {
                title: 'Patient stories',
                href: '/admin/testimonials',
                icon: Users,
                permission: 'testimonial.view',
            },
            {
                title: 'Corporate clients',
                href: '/admin/partners',
                icon: Building2,
                permission: 'partner.view',
            },
            {
                title: 'Statistics',
                href: '/admin/stats',
                icon: FileText,
                permission: 'stat.view',
            },
            {
                title: 'Emergency',
                href: '/admin/emergency',
                icon: Phone,
                permission: 'emergency.view',
            },
            {
                title: 'Header menu',
                href: '/admin/menu',
                icon: Globe,
                permission: 'menu.view',
            },
        ],
    },
    {
        label: 'Appointments',
        items: [
            {
                title: 'Appointments',
                href: '/admin/appointments',
                icon: CalendarCheck,
                permission: 'appointment.view',
            },
            {
                title: 'Home collections',
                href: '/admin/home-collections',
                icon: Home,
                permission: 'home-collection.view',
            },
            {
                title: 'Doctor reports',
                href: '/admin/appointments/reports',
                icon: CalendarDays,
                permission: 'appointment.report',
            },
            {
                title: 'Fee collection',
                href: '/admin/appointments/collections',
                icon: Banknote,
                permission: 'fee.view',
            },
            {
                title: 'User collection',
                href: '/admin/appointments/collections/users',
                icon: Users,
                permission: 'fee.view',
            },
            {
                title: 'Daily collection',
                href: '/admin/appointments/collections/daily',
                icon: Receipt,
                permission: 'fee.view',
            },
            {
                title: 'Doctor ledger',
                href: '/admin/appointments/ledger',
                icon: Receipt,
                permission: 'fee.view',
            },
            {
                title: 'Desk settings',
                href: '/admin/appointments/settings',
                icon: Settings,
                permission: 'appointment.update',
            },
        ],
    },
    {
        label: 'Site',
        items: [
            {
                title: 'Hero Slider',
                href: '/admin/site/hero-slides',
                icon: ImagePlus,
                permission: 'setting.view',
            },
            {
                title: 'Social Media',
                href: '/admin/site/social-links',
                icon: Globe,
                permission: 'setting.view',
            },
            {
                title: 'Settings',
                href: '/admin/site/settings',
                icon: Settings,
                permission: 'setting.view',
            },
        ],
    },
    {
        label: 'System',
        items: [
            { title: 'Roles', href: '/admin/access-control/roles', icon: ShieldCheck, permission: 'role.view' },
            { title: 'Permissions', href: '/admin/access-control/permissions', icon: KeyRound, permission: 'permission.view' },
            { title: 'Users', href: '/admin/access-control/users', icon: Users, permission: 'user.view' },
            { title: 'SEO Meta Data', href: '/admin/seo', icon: Search, permission: 'seo.view' },
            { title: 'Audit Trail', href: '/admin/audit-trail', icon: History, permission: 'audit.view' },
        ],
    },
];
