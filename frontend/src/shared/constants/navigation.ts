import type { LucideIcon } from 'lucide-react';
import {
  ClipboardList,
  Coins,
  LayoutDashboard,
  MapPinned,
  Truck,
  UserRoundCog,
  Wheat,
} from 'lucide-react';
import type { UserRole } from '../types/api.types';

export interface NavigationItem {
  label: string;
  key: string;
  path: string;
  icon: LucideIcon;
  roles: UserRole[];
}

export const NAVIGATION: NavigationItem[] = [
  {
    label: 'Resumen',
    key: 'dashboard',
    path: '/dashboard',
    icon: LayoutDashboard,
    roles: ['Jefe', 'Admin', 'Recolector', 'Conductor'],
  },
  {
    label: 'Acopio',
    key: 'acopio',
    path: '/acopio',
    icon: Wheat,
    roles: ['Jefe', 'Recolector'],
  },
  {
    label: 'Viajes',
    key: 'viajes',
    path: '/viajes',
    icon: Truck,
    roles: ['Jefe', 'Admin', 'Conductor'],
  },
  {
    label: 'Catálogos',
    key: 'catalogos',
    path: '/catalogos',
    icon: MapPinned,
    roles: ['Jefe', 'Admin'],
  },
  {
    label: 'Administración',
    key: 'administracion',
    path: '/administracion',
    icon: UserRoundCog,
    roles: ['Admin'],
  },
  {
    label: 'Pedidos',
    key: 'pedidos',
    path: '/pedidos',
    icon: ClipboardList,
    roles: ['Jefe', 'Admin'],
  },
  {
    label: 'Finanzas',
    key: 'finanzas',
    path: '/finanzas',
    icon: Coins,
    roles: ['Jefe'],
  },
];

export function allowedPath(path: string, role: UserRole): boolean {
  return NAVIGATION.some(
    (item) => item.path === path && item.roles.includes(role),
  );
}
