import type { UserRole } from '../../../shared/types/api.types';
import type { BusinessConcept, RoleGuide } from '../types/onboarding.types';

export const BUSINESS_CONCEPTS: BusinessConcept[] = [
  {
    id: 'acopio',
    term: 'Acopio',
    summary:
      'Recepción y pesaje del maíz en finca o centro de acopio, registrando humedad e impurezas del lote.',
  },
  {
    id: 'quintal',
    term: 'Quintal (qq)',
    summary:
      'Unidad de peso estándar del grano para órdenes, inventario en bodega, carga de camión y ventas.',
  },
  {
    id: 'merma',
    term: 'Merma',
    summary:
      'Diferencia entre la carga salida en viaje y el peso real entregado en destino al cerrar el traslado.',
  },
  {
    id: 'cuentas',
    term: 'Cuenta por pagar / cobrar',
    summary:
      'Deuda con el finquero al confirmar precio de recepción, o saldo pendiente del comprador al entregar pedido.',
  },
];

export const ROLE_GUIDES: Record<UserRole, RoleGuide> = {
  Jefe: {
    role: 'Jefe',
    headline: 'Gobierna precios, aprobaciones y dinero',
    summary:
      'Es el único rol que confirma precios finales y mueve dinero. Los movimientos financieros no se borran: se reversan con motivo.',
    steps: [
      {
        id: 'jefe-precios',
        number: '01',
        title: 'Configurar precios base, piso y techo',
        does: 'Define la banda de precios por quintal para alertar si una compra sale del rango esperado.',
        cannotDo: 'No delega la confirmación final de precio a otros roles.',
        moduleLabel: 'Ir a Abastecimiento',
        moduleKey: 'acopio',
        modulePath: '/acopio',
        preview: 'prices',
      },
      {
        id: 'jefe-orden',
        number: '02',
        title: 'Crear orden y revisar recepción física',
        does: 'Emite la orden de recolección en finca y verifica qq reales, humedad e impurezas capturados.',
        cannotDo:
          'No edita el stock a mano; el inventario se deriva de movimientos.',
        moduleLabel: 'Ir a Abastecimiento',
        moduleKey: 'acopio',
        modulePath: '/acopio',
        preview: 'order',
      },
      {
        id: 'jefe-aprobar',
        number: '03',
        title: 'Confirmar precio final y cuenta por pagar',
        does: 'Aprueba el precio por quintal y genera automáticamente la cuenta por pagar al finquero.',
        cannotDo:
          'No se reconfirma un precio ya aprobado ni se borra la cuenta.',
        moduleLabel: 'Ir a Abastecimiento',
        moduleKey: 'acopio',
        modulePath: '/acopio',
        preview: 'approval',
      },
      {
        id: 'jefe-viaje',
        number: '04',
        title: 'Armar el viaje y cerrarlo con merma',
        does: 'Asigna recepciones a un camión, controla capacidad y registra el peso entregado para calcular merma.',
        cannotDo: 'No deja viajes sin cierre si ya entregaron la carga.',
        moduleLabel: 'Ir a Logística y Acopio',
        moduleKey: 'viajes',
        modulePath: '/viajes',
        preview: 'trip',
      },
      {
        id: 'jefe-ventas-finanzas',
        number: '05',
        title: 'Despachar pedidos y registrar cobros',
        does: 'Avanza pedidos según stock disponible y registra pagos o cobros en Caja y Saldos.',
        cannotDo:
          'No elimina movimientos financieros; ante error, aplica reversa con motivo.',
        moduleLabel: 'Ir a Ventas y Entregas',
        moduleKey: 'pedidos',
        modulePath: '/pedidos',
        preview: 'finance',
      },
    ],
  },
  Admin: {
    role: 'Admin',
    headline: 'Habilita la operación y los catálogos',
    summary:
      'Mantiene la estructura de la asociación lista para operar. No confirma precios ni registra pagos o cobros.',
    steps: [
      {
        id: 'admin-usuarios',
        number: '01',
        title: 'Crear usuarios operativos',
        does: 'Da de alta cuentas de Recolector y Conductor, y controla accesos activos de la asociación.',
        cannotDo: 'No puede crear usuarios con rol Jefe ni Admin.',
        moduleLabel: 'Ir a Administración',
        moduleKey: 'administracion',
        modulePath: '/administracion',
        preview: 'users',
      },
      {
        id: 'admin-catalogos',
        number: '02',
        title: 'Mantener catálogos de nodos, finqueros y clientes',
        does: 'Registra fincas, centros de acopio, puntos de venta, finqueros y compradores en su territorio.',
        cannotDo:
          'No confirma precios de recepción ni genera cuentas por pagar.',
        moduleLabel: 'Ir a Configuración',
        moduleKey: 'catalogos',
        modulePath: '/catalogos',
        preview: 'catalogs',
      },
      {
        id: 'admin-camiones',
        number: '03',
        title: 'Registrar camiones y apoyar seguimiento',
        does: 'Mantiene la flota con placa y capacidad en quintales, y consulta viajes y pedidos operativos.',
        cannotDo: 'No registra abonos, cobros ni reversas financieras.',
        moduleLabel: 'Ir a Logística y Acopio',
        moduleKey: 'viajes',
        modulePath: '/viajes',
        preview: 'capacity',
      },
    ],
  },
  Recolector: {
    role: 'Recolector',
    headline: 'Captura física rápida en campo',
    summary:
      'Registra el pesaje real en finca desde el móvil en menos de 60 segundos. No ve precios ni dinero.',
    steps: [
      {
        id: 'recolector-orden',
        number: '01',
        title: 'Abrir la orden de recolección asignada',
        does: 'Ubica la orden pendiente de la finca y verifica el finquero antes de iniciar la carga.',
        cannotDo: 'No crea órdenes nuevas ni consulta bandas de precios.',
        moduleLabel: 'Ir a Abastecimiento',
        moduleKey: 'acopio',
        modulePath: '/acopio',
        preview: 'order',
      },
      {
        id: 'recolector-captura',
        number: '02',
        title: 'Registrar qq reales, humedad e impurezas',
        does: 'Ingresa quintales reales, porcentaje de humedad, impurezas, fecha/hora real y observaciones.',
        cannotDo: 'No define ni confirma precios finales ni registra pagos.',
        moduleLabel: 'Ir a Abastecimiento',
        moduleKey: 'acopio',
        modulePath: '/acopio',
        preview: 'reception',
      },
      {
        id: 'recolector-guardar',
        number: '03',
        title: 'Guardar la recepción en menos de 60 segundos',
        does: 'Confirma el registro físico para generar la entrada de inventario y dejarla lista para aprobación del Jefe.',
        cannotDo: 'No puede registrar dos recepciones para la misma orden.',
        moduleLabel: 'Ir a Abastecimiento',
        moduleKey: 'acopio',
        modulePath: '/acopio',
        preview: 'approval',
      },
    ],
  },
  Conductor: {
    role: 'Conductor',
    headline: 'Traslado seguro y entrega en destino',
    summary:
      'Controla la carga asignada al camión y cierra el viaje con el peso real entregado. No gestiona finanzas ni catálogos.',
    steps: [
      {
        id: 'conductor-viaje',
        number: '01',
        title: 'Consultar el viaje asignado',
        does: 'Revisa el detalle del viaje por su código para conocer recepciones, camión y destino.',
        cannotDo: 'No edita catálogos de fincas, compradores ni camiones.',
        moduleLabel: 'Ir a Logística y Acopio',
        moduleKey: 'viajes',
        modulePath: '/viajes',
        preview: 'trip',
      },
      {
        id: 'conductor-capacidad',
        number: '02',
        title: 'Verificar carga acumulada vs. capacidad',
        does: 'Comprueba los quintales cargados frente a la capacidad del camión antes de salir a ruta.',
        cannotDo: 'No aprueba precios ni registra cuentas por pagar o cobrar.',
        moduleLabel: 'Ir a Logística y Acopio',
        moduleKey: 'viajes',
        modulePath: '/viajes',
        preview: 'capacity',
      },
      {
        id: 'conductor-cierre',
        number: '03',
        title: 'Cerrar viaje con peso entregado y merma',
        does: 'Ingresa el peso real entregado en destino para que el sistema calcule la merma del traslado.',
        cannotDo: 'No puede reabrir ni modificar un viaje ya cerrado.',
        moduleLabel: 'Ir a Logística y Acopio',
        moduleKey: 'viajes',
        modulePath: '/viajes',
        preview: 'close-trip',
      },
    ],
  },
};
