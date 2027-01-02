import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    Building2,
    ClipboardList,
    LayoutGrid,
    MessageSquare,
    Presentation,
    Scale,
    Users,
    type LucideIcon,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { adminNavGroups, isPathInGroup } from '@/lib/admin-navigation';
import { dashboard } from '@/routes';
import type { Auth, NavItem } from '@/types';

// One sidebar entry per admin nav group (Step C revision); the tabs
// themselves live in lib/admin-navigation.ts.
const groupIcons: Record<string, LucideIcon> = {
    People: Users,
    'School Setup': Building2,
    Classes: Presentation,
    'Grading Rules': Scale,
    System: MessageSquare,
};

export function AppSidebar() {
    const { auth, unread_notifications } = usePage<{ auth: Auth }>().props;
    const { currentUrl } = useCurrentUrl();

    const navItems: NavItem[] =
        auth.user.role === 'admin'
            ? [
                  // The admin's home is /admin, so link there to highlight it.
                  { title: 'Dashboard', href: '/admin', icon: LayoutGrid },
                  ...adminNavGroups.map((group): NavItem => ({
                      title: group.title,
                      href: group.href,
                      icon: groupIcons[group.title] ?? null,
                      // Highlighted for any tab of the group.
                      isActive: isPathInGroup(currentUrl, group),
                  })),
              ]
            : auth.user.role === 'teacher'
              ? [
                    { title: 'My Classes', href: '/teacher', icon: LayoutGrid },
                    {
                        title: 'My Advisory',
                        href: '/teacher/advisory',
                        icon: Users,
                    },
                    {
                        title: 'Audit Log',
                        href: '/teacher/audit-log',
                        icon: ClipboardList,
                    },
                ]
              : [
                    auth.user.role === 'student'
                        ? {
                              title: 'My Grades',
                              href: '/student',
                              icon: LayoutGrid,
                          }
                        : {
                              title: 'My Children',
                              href: '/guardian',
                              icon: LayoutGrid,
                          },
                    {
                        title: 'Mobile Number',
                        href: '/settings/mobile',
                        icon: MessageSquare,
                    },
                ];

    navItems.push({
        // ASSUMPTION: admins see "My Notifications", because their menu also has a "Notifications" management group.
        title:
            auth.user.role === 'admin' ? 'My Notifications' : 'Notifications',
        href: '/notifications',
        icon: Bell,
        unread: unread_notifications,
    });

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
