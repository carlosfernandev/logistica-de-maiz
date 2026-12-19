import type { LucideIcon } from 'lucide-react';
import {
  ClipboardList,
  Coins,
  Compass,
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
    label: 'Panel de Control',
    key: 'dashboard',
    path: '/dashboard',
    icon: LayoutDashboard,
    roles: ['Jefe', 'Admin', 'Recolector', 'Conductor'],
  },
  {
    label: 'Abastecimiento',
    key: 'acopio',
    path: '/acopio',
    icon: Wheat,
    roles: ['Jefe', 'Recolector'],
  },
  {
    label: 'Logística y Acopio',
    key: 'viajes',
    path: '/viajes',
    icon: Truck,
    roles: ['Jefe', 'Admin', 'Conductor'],
  },
  {
    label: 'Ventas y Entregas',
    key: 'pedidos',
    path: '/pedidos',
    icon: ClipboardList,
    roles: ['Jefe', 'Admin'],
  },
  {
    label: 'Caja y Saldos',
    key: 'finanzas',
    path: '/finanzas',
    icon: Coins,
    roles: ['Jefe'],
  },
  {
    label: 'Configuración',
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
    label: 'Primeros pasos',
    key: 'primeros-pasos',
    path: '/primeros-pasos',
    icon: Compass,
    roles: ['Jefe', 'Admin', 'Recolector', 'Conductor'],
  },
];

export function allowedPath(path: string, role: UserRole): boolean {
  return NAVIGATION.some(
    (item) => item.path === path && item.roles.includes(role),
  );
}
