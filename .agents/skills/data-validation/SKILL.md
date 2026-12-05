---
name: data-validation
description: Reglas universales de doble validación (Frontend y Backend) gobernadas por el modelo de datos, independientes del lenguaje o framework.
---

# Skill: Doble Validación Gobernada por el Modelo de Datos

## 1. Principio Rector: Doble Validación y Fuente de Verdad Única

- **Fuente de verdad:** Todo contrato de validación nace exclusivamente de los tipos, longitudes, rangos y nulabilidad definidos en el **Modelo de Datos / Esquema Relacional** (`docs/02-modelos/modelo-de-dominio.md` y migraciones SQL). Ningún formulario ni endpoint inventa reglas distintas.
- **Doble validación obligatoria:**
  1. **Capa Frontend (Preventiva / UX):** Bloquea caracteres prohibidos en la entrada, restringe rangos en controles de formulario y muestra mensajes claros antes de enviar la petición HTTP.
  2. **Capa Backend (Autoritativa / Seguridad):** Re-valida el 100 % de los campos en el borde de entrada de la API (antes de tocar la base de datos), asumiendo que el cliente puede ser omitido. Si falla, rechaza la operación con error de validación estructurado (`HTTP 422`) y listado por campo.

---

## 2. Catálogo de Reglas por Tipo de Dato Semántico

Todo campo debe clasificarse en uno de estos tipos semánticos y aplicar **exactamente** su patrón de validación en ambas capas:

### A. Texto Alfabético Estricto (Nombres de personas, apellidos)
- **Propósito:** Evitar números, símbolos especiales o caracteres de control en nombres propios.
- **Regla:** Solo letras Unicode (incluyendo tildes y `ñ`/`Ñ`), espacios simples entre palabras y apóstrofes/guiones opcionales. Sin espacios al inicio o final (`trim`).
- **Patrón Regex:** `^[\p{L}]+(?:[ '\-][\p{L}]+)*$` (o equivalente compatible con Unicode en el lenguaje destino).
- **Longitud:** Mínimo `2`, máximo según columna del modelo (ej. `100` o `150` caracteres).

### B. Texto Alfanumérico Descriptivo (Nombres de fincas, nodos, conceptos, motivos)
- **Propósito:** Permitir identificaciones mixtas sin caracteres de inyección o control.
- **Regla:** Letras Unicode, dígitos (`0-9`), espacios y signos de puntuación básicos (`.`, `,`, `-`, `#`, `(`, `)`).
- **Patrón Regex:** `^[\p{L}0-9\s.,\-#()]+$`

### C. Identificadores Numéricos y Códigos (Cédula, RUC, códigos internos)
- **Propósito:** Garantizar cadenas estrictamente numéricas sin espacios, guiones ni letras.
- **Regla:** Solo dígitos ASCII (`0-9`) con longitud fija o acotada según el documento:
  - **Cédula (Ecuador):** Exactamente 10 dígitos (`^[0-9]{10}$`).
  - **RUC (Ecuador):** Exactamente 13 dígitos terminados en `001` (`^[0-9]{10}001$`).
  - **Código numérico genérico:** Solo dígitos (`^[0-9]+$`) con longitud exacta del esquema.
- **Nota de almacenamiento:** Tratar siempre como `string` (cadena) para preservar ceros a la izquierda, nunca como entero matemático.

### D. Teléfonos
- **Propósito:** Aceptar números locales o internacionales sin texto alfabético.
- **Regla:** Dígitos (`0-9`), opcionalmente prefijo `+` al inicio y espacios o guiones simples de separación. Sin letras.
- **Patrón Regex:** `^\+?[0-9]{7,15}$` (normalizado sin espacios antes de persistir) o `^\+?[0-9\s\-]{7,20}$` en entrada.

### E. Cantidades Físicas y Monetarias (Quintales, precios, montos)
- **Propósito:** Garantizar precisión decimal exacta sin valores negativos ni desbordamientos.
- **Regla:** Número decimal positivo (`>= 0` o `> 0` según regla de negocio), máximo 2 decimales (o la escala definida en la columna `DECIMAL(p, s)` del modelo).
- **Patrón Regex de entrada:** `^[0-9]+(\.[0-9]{1,2})?$`
- **Límites de dominio:** Respetar cotas mínimas y máximas del modelo (ej. bandas de precio `piso <= valor <= techo` o advertencia controlada).

### F. Porcentajes Acotados (Humedad, impurezas, descuentos)
- **Propósito:** Restringir valores porcentuales a intervalos válidos del dominio.
- **Regla:** Decimal dentro del rango definido por el modelo para ese atributo (por defecto `[0.00, 100.00]`, o el límite específico del caso como `[0.00, 50.00]` si el dominio lo acota).
- **Validación:** Tipo numérico decimal + comprobación explícita `min <= valor <= max` (nunca confiar solo en regex para rangos numéricos).

### G. Coordenadas Geográficas (Latitud, Longitud o Par `lat, lng`)
- **Propósito:** Permitir exclusivamente signos (`+`/`-`), dígitos y punto decimal, bloqueando cualquier letra del abecedario (`a-z`, `A-Z`) o símbolo extraño.
- **Modalidad 1 — Campos separados:**
  - **Latitud:** Decimal con signo opcional en rango `[-90.0, 90.0]`. Regex: `^[+-]?(?:90(?:\.0+)?|(?:[1-8]?[0-9])(?:\.[0-9]+)?)$`
  - **Longitud:** Decimal con signo opcional en rango `[-180.0, 180.0]`. Regex: `^[+-]?(?:180(?:\.0+)?|(?:1[0-7][0-9]|[1-9]?[0-9])(?:\.[0-9]+)?)$`
- **Modalidad 2 — Cadena única separada por coma (`latitud, longitud`):**
  - **Formato:** `<latitud>,<longitud>` con espacio opcional tras la coma. Prohibido cualquier carácter alfabético.
  - **Regex estricto:** `^[+-]?(?:90(?:\.0+)?|(?:[1-8]?[0-9])(?:\.[0-9]+)?),\s*[+-]?(?:180(?:\.0+)?|(?:1[0-7][0-9]|[1-9]?[0-9])(?:\.[0-9]+)?)$`

---

## 3. Reglas de Implementación por Capa

### En el Frontend (Agnóstico al Framework)
1. **Sanitización y bloqueo en entrada:**
   - En campos numéricos, teléfonos, identificaciones y coordenadas, filtrar en el evento de entrada (`onChange` / `onInput`) o mediante `inputMode="decimal"` / `inputMode="numeric"` para impedir escribir letras.
   - Normalizar espacios extremos (`trim()`) antes de enviar el payload.
2. **Validación previa al envío:**
   - Ejecutar un validador centralizado por entidad/esquema antes de disparar la petición HTTP.
   - Mostrar el error específico debajo de cada campo inválido y deshabilitar el envío duplicado mientras la petición está en curso.
3. **Sincronización con errores del Backend:**
   - Si el backend responde con errores de validación por campo (`422`), mapearlos directamente a los campos del formulario correspondiente.

### En el Backend (Agnóstico al Lenguaje)
1. **Objeto de Validación / Esquema de Entrada:**
   - Definir reglas declarativas en la capa de entrada (ej. *FormRequest*, *DTO Validator*, *Schema Validator*) alineadas 1 a 1 con los tipos y restricciones de la base de datos (`NOT NULL`, `UNIQUE`, `CHECK`, `FOREIGN KEY`).
2. **Integridad Referencial y Tenant:**
   - Toda llave foránea recibida debe validarse no solo por existencia en tabla, sino por pertenencia al contexto de seguridad activo (`tenant_id`).
3. **Respuesta Estandarizada:**
   - Ante cualquier fallo, devolver código de estado de entidad no procesable (`422`) con estructura homogénea `{ "message": "...", "errors": { "campo": ["motivo"] } }`.

---

## 4. Checklist de Revisión antes de Cerrar una Tarea
- [ ] ¿Los tipos, longitudes máximas y obligatoriedad coinciden exactamente con el modelo de datos?
- [ ] ¿Los campos de coordenadas rechazan letras y valores fuera de `[-90, 90]` / `[-180, 180]` tanto en UI como en API?
- [ ] ¿Los porcentajes y cantidades validan límites numéricos (`min`/`max`) además del formato?
- [ ] ¿Las identificaciones y teléfonos se validan y almacenan como cadenas numéricas sin perder ceros iniciales?
- [ ] ¿Existe prueba automatizada en backend verificando que entradas inválidas retornan `422`?
