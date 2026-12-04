# Historias de usuario y criterios de aceptación

> Versión 0.1 (borrador) · 03/12/2026 · Parte del [SRS](../srs.md), sección 6

Criterios redactados en formato **Given / When / Then** para guiar las pruebas de aceptación.

## HU-01: Consulta de saldo pendiente por finquero

- **RF asociados:** `RF-060`, `RF-062`, `RF-063`
- **Necesidad:** `N-02` (Control del dinero)

**Narrativa:**
> **Como** Jefe de la asociación,  
> **quiero** consultar cuánto dinero se le debe a cada finquero,  
> **para** planificar el efectivo o las transferencias que necesito cada semana.

**Criterio de aceptación:**
- **Given** que el finquero X tiene dos recepciones aprobadas sin pagar, una por $300 y otra por $200,
- **When** el Jefe consulta el estado de cuenta o saldo del finquero X,
- **Then** el sistema muestra un saldo pendiente por pagar de **$500**.