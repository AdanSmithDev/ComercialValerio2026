# Pruebas de aceptación

Los escenarios son ejecutables a nivel funcional con independencia de la tecnología. Cada uno requiere también variantes negativas, autorización y atomicidad cuando corresponda.

## Acceso, empleados y clientes

| ID | Dado / Cuando / Entonces |
|---|---|
| AT-RF-001 | Dado un Administrador Activo, cuando usa credenciales válidas, entonces accede al menú administrativo; con inválidas no accede. |
| AT-RF-002 | Dado un Empleado Activo, cuando inicia correctamente, entonces solo ve/ejecuta funciones de su rol. |
| AT-RF-003 | Dados `X` y `Y`, cuando ocurren `X` fallos consecutivos, entonces la cuenta queda bloqueada `Y`; un éxito anterior reinicia y un cambio de parámetros aplica sin reinicio. |
| AT-RF-004 | Cuando ocurre cualquier intento conocido exitoso/fallido, entonces existe exactamente un evento con fecha, empleado y resultado que ningún usuario puede alterar. |
| AT-RF-005 | Dado un Administrador, cuando combina filtros, entonces ve solo eventos coincidentes; un Empleado recibe acceso denegado. |
| AT-RF-006 | Cuando un Administrador registra datos válidos, entonces se crea Empleado Activo con rol Empleado, usuario único y clave visible una vez pero solo hasheada en persistencia. |
| AT-RF-007 | Cuando un Administrador edita a un subordinado, entonces cambian sus datos y se conservan relaciones; sobre par/superior se rechaza. |
| AT-RF-008 | Cuando se desactiva un subordinado, entonces no inicia sesión y conserva historia; al reactivar recupera permisos. |
| AT-RF-009 | Cuando se cambia usuario/clave, entonces se valida unicidad, la clave se muestra una vez, queda hasheada y permite el siguiente acceso. |
| AT-RF-010 | Cuando se registra cliente completo con DNI único, entonces queda Activo y seleccionable; obligatorios ausentes o DNI repetido se rechazan. |
| AT-RF-011 | Cuando se edita cliente con datos válidos, entonces el listado cambia y sus transacciones permanecen vinculadas. |
| AT-RF-012 | Cuando se desactiva cliente, entonces desaparece de nuevas ventas/pedidos, sigue consultable y vuelve al reactivarlo. |
| AT-RF-013 | Dados fragmentos de nombre o teléfono con distinta capitalización, cuando se busca, entonces aparecen todas y solo las coincidencias parciales con nombre/teléfono/DNI. |

## Categorías, productos e inventario

| ID | Dado / Cuando / Entonces |
|---|---|
| AT-RF-014 | Cuando se crea categoría con nombre único, entonces queda Activa y seleccionable; vacío/duplicado se rechaza. |
| AT-RF-015 | Cuando se edita categoría, entonces se reflejan cambios en todos los selectores sin permitir nombre vacío/duplicado. |
| AT-RF-016 | Cuando Administrador desactiva categoría, entonces ella y sus productos quedan inactivos/ocultos; un error revierte todo. |
| AT-RF-017 | Cuando se registra unidad fija válida, entonces solo persiste sus campos, aparece Activa y el stock inicial crea movimiento. |
| AT-RF-018 | Cuando se registra vestimenta con tallas únicas, entonces el stock global iguala la suma y una venta exige talla; sin tallas/duplicadas se rechaza. |
| AT-RF-019 | Cuando se registra fraccionable con presentaciones válidas, entonces solo ellas son vendibles; sin presentación o con cantidad repetida se rechaza. |
| AT-RF-020 | Cuando se edita unidad fija, entonces precio/umbral/banderas cambian, modalidad y stock no; negativos/duplicado se rechazan. |
| AT-RF-021 | Cuando se editan tallas, entonces se agregan con cero o eliminan sin stock y queda al menos una; modalidad no cambia. |
| AT-RF-022 | Cuando se editan presentaciones, entonces quedan únicas, positivas y al menos una; formularios muestran valores actualizados. |
| AT-RF-023 | Cuando se combinan categoría y fragmento de nombre, entonces la lista se actualiza en tiempo real y respeta ambos filtros. |
| AT-RF-024 | Cuando se filtra tipo/abre detalle, entonces Tipo siempre es correcto y se muestran talla-stock o presentación-precio en solo lectura. |
| AT-RF-025 | Cuando Administrador desactiva producto, entonces producto/variantes quedan inactivos, catálogos lo ocultan y stock/historia no cambian. |
| AT-RF-026 | Dada una entidad sin dependencias, cuando Administrador confirma, entonces se elimina atómicamente; con dependencias se listan impedimentos y no cambia nada. |
| AT-RF-027 | Cuando se ingresa cantidad entera válida, entonces aumenta la unidad/talla o equivalencia base exacta y se registra Entrada con usuario/fecha. |
| AT-RF-028 | Cuando Administrador ajusta con motivo/cantidad válida, entonces descuenta y registra Ajuste; sin motivo, no positivo o superior al stock se rechaza. |
| AT-RF-029 | Cuando se combinan filtros válidos, entonces la tabla y columnas coinciden, actualiza < 1 s con ≤ 1000; rango inválido se rechaza. |
| AT-RF-039 | Cuando stock cruza bajo/alto el umbral, entonces estado/alerta cambian automáticamente; procesar manualmente permite vender hasta cero y todos los cambios se auditan. |

## Ventas, pedidos y documentos

| ID | Dado / Cuando / Entonces |
|---|---|
| AT-RF-030 | Cuando se confirma venta con ítems, stock y pagos exactos, entonces queda Completada con detalle/pagos/salidas; cualquier validación fallida deja todo sin cambios. |
| AT-RF-031 | Dada Venta Completada o Pedido Entregado, cuando se emite, entonces PDF contiene datos/totales/pagos; WhatsApp solo se intenta con confirmación y número válido. |
| AT-RF-032 | Cuando se combinan fechas/categoría/producto, entonces se listan solo ventas o pedidos coincidentes con campos mínimos. |
| AT-RF-033 | Cuando se cancela una Venta Completada con motivo, entonces queda Cancelada y todo stock vuelve exactamente una vez; repetir se rechaza. |
| AT-RF-034 | Cuando se registra pedido con cliente real e ítems Para pedido, entonces queda En proceso, reserva stock y crea orden completa; faltantes bloquean todo. |
| AT-RF-035 | Dado Pedido En proceso, cuando se cambia detalle, entonces se liberan reservas anteriores, se aplican nuevas y orden/totales quedan sincronizados atómicamente. |
| AT-RF-036 | Dado Pedido En proceso y pagos exactos, cuando se entrega, entonces guarda fecha/empleado, queda Entregado y genera comprobante; especial sin stock se rechaza. |
| AT-RF-037 | Cuando pedido especial contiene solo ovillos y supera mínimo, entonces usa mayorista, queda En proceso, no mueve stock y crea orden; otro producto/mínimo insuficiente se rechaza. |
| AT-RF-038 | Cuando se cancela Pedido En proceso con motivo, entonces queda Cancelado; domicilio revierte reserva y especial no mueve stock; repetir se rechaza. |
| AT-RF-040 | Dada transacción final con comprobante, cuando se imprime/descarga, entonces el PDF coincide con el original y no cambia datos. |
| AT-RF-041 | Dado pedido con orden, cuando se imprime/descarga, entonces coincide con la versión sincronizada y no cambia pedido/inventario. |
| AT-RF-042 | Cuando se abre detalle desde venta/pedido, entonces cabecera, ítems, variantes, totales y pagos coinciden y no existen controles de edición. |

## Reportes, configuración y precios

| ID | Dado / Cuando / Entonces |
|---|---|
| AT-RF-043 | Dado rango y Top N, cuando se consulta rotación, entonces unidades/importe están sumados y ordenados, N limita y PDF reproduce tabla. |
| AT-RF-044 | Dado cliente existente, cuando se abre historial, entonces lista cronológica distingue Venta/Pedido con fecha/monto/estado o muestra ausencia. |
| AT-RF-045 | Cuando Administrador cambia valor válido, entonces aplica sin reinicio; Empleado, valor inválido o crear/renombrar/eliminar se rechaza. |
| AT-RF-046 | Dada una fecha, cuando se genera diario, entonces solo Completadas/Entregados y pagos suman exactamente, PDF coincide y ≤ 1000 tarda ≤ 5 s. |
| AT-RF-047 | Dado mes, cuando se genera mensual, entonces días/modalidades/categorías y gráfico coinciden, PDF conserva todo y ≤ 10000 tarda ≤ 10 s. |
| AT-RF-048 | Dado producto mayorista, cuando cantidad cruza el mínimo, entonces precio cambia/revierte en tiempo real, no es editable y mezcla de líneas totaliza bien; no aplica a Especial. |

## Requisitos no funcionales

| ID | Escenario de aceptación |
|---|---|
| AT-RNF-001 | Medir media, máximo y p95 con 1 y 3 usuarios/5000 registros: ≥ 95 % ≤ 1 s; verificar progreso a 1 s, Cancelar+WARN a 4 s y ERROR a 6 s. |
| AT-RNF-002 | Simular corte, restaurar última transacción sin pérdida en ≤ 10 min y demostrar backup diario/restauración mensual. |
| AT-RNF-003 | Verificar `HASH_DRIVER=argon2id`, mensaje genérico, sesión regenerada, CSRF, Policies de ambos roles, rate limiting, bloqueo configurable y cero vulnerabilidades críticas. |
| AT-RNF-004 | Con 5 usuarios sin capacitación, obtener SUS ≥ 75 y ≥ 90 % completando venta en ≤ 5 pasos; fuente base ≥ 16 px, teclado y Playwright verde en chromium/firefox/webkit. |
| AT-RNF-005 | Coverage ≥ 75 %, Type Coverage 100 %, Pest/Pint/Larastan-PHPStan/build sin fallos, Rector dry-run y PHP Metrics revisados; logs rotan y retienen 90 días. |
| AT-RNF-006 | Consumir correctamente los tres endpoints que se seleccionen en el futuro contrato OpenAPI y ejecutar la UI en los tres motores Playwright; esta prueba no fija rutas ausentes del PDF. |

## Criterio de cierre

Una función solo se acepta cuando su escenario positivo, negativos, permisos, persistencia, auditoría y efectos de stock pasan en conjunto. Los vacíos marcados en trazabilidad no pueden cerrarse por suposición.
