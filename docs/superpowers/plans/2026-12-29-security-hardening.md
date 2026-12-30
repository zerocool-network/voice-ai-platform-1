# Plan: seguridad y deuda detectada (2026-12-29)

Estado: **tareas 1, 2, 8 y 10 hechas; resto pendiente**. Sale del cierre del [refactor IVR](2026-12-29-ivr-architect-refactor.md) (Task 12).
Método por tarea: test en rojo → arreglo → suite completa → marcar casilla y anotar en "Registro".

## Orden

| # | Problema | Prioridad | Necesita de ti |
|---|---|---|---|
| 1 | El registro de actividad muestra datos de otros clientes | Crítica | — |
| 2 | Token de Twilio en texto plano | Crítica | — |
| 3 | Avisos de seguridad en dependencias | Alta | — |
| 4 | `.env` dentro de la imagen Docker | Alta | Saber si la imagen se publicó |
| 5 | Bucle de IA sin límite cuando el cliente calla | Media | Confirmar el límite (propuesta: 3 silencios) |
| 6 | Lo que dice el cliente puede romper el JSON de las herramientas MCP | Media | — |
| 7 | HubSpot sin probar con datos reales | Media | Token del sandbox |
| 8 | `node_modules` del worker en git | Baja | Permiso para commit |
| 9 | `ExecuteFlow` solo lo usan los tests | Baja | Decidir si se borra |
| 10 | `/twilio/sms/inbound` acepta SMS sin comprobar la firma de Twilio | Alta | — |
| 12 | Las llamadas de clientes con cuenta propia de Twilio se rechazan | Media | Saber si algún cliente usa cuenta propia |
| 11 | Cada login, logout y fallo de login se registra dos veces | Baja | — |

## Tareas

### 1. Aislar el registro de actividad por cliente
`ActivityLogController::index` consulta `Activity::query()` sin filtro. `TenantModel` registra `settings` completo.
- [x] Test: el administrador del cliente A no ve actividad del cliente B, tampoco con búsqueda o filtros.
- [x] Migración: `tenant_id` con índice en `activity_log`; rellenar desde el autor o el objeto. Lo que no se pueda atribuir queda oculto.
- [x] Guardar `tenant_id` en cada registro nuevo y filtrar en el controlador.
- [x] Quitar `settings` de `logOnly` en `TenantModel` y limpiar los secretos ya registrados.

Hecho cuando: el test de aislamiento pasa y ninguna fila contiene `twilio_auth_token` ni `elevenlabs_api_key`.

### 2. Cifrar el token de Twilio
Se guarda en `TenantSettingsController` y se lee directo de `settings` en 8 archivos: dos `SmsController`, `SmsCampaignController`, `SendSmsCampaign`, `DownloadAndEncryptRecording`, `TranscribeRecording`, `TwilioPhoneService` y `ExecuteScheduledCalls`.
- [x] Accessor `twilio_auth_token` en `TenantModel`, igual que `elevenlabs_api_key`.
- [x] Cambiar todas las lecturas al accessor **antes** de cifrar al guardar.
- [x] Migración idempotente, con el patrón de `2026_12_29_150000_encrypt_plaintext_elevenlabs_api_keys`.
- [x] Revisar si `twilio_oauth` guarda sus tokens cifrados.

Hecho cuando: SMS, grabaciones y llamadas programadas pasan sus tests con el token cifrado. Si hubo exposición real, rotar el token en Twilio.

### 3. Actualizar dependencias
PHP: 107 avisos en 17 paquetes. `laravel/framework` 34 (1 crítico), `league/commonmark` 17, `symfony/http-foundation` 14. JavaScript: 21 (14 altos).
- [x] Actualizar solo versiones menores y parches, PHP y JS por separado.
- [x] Suite, PHPStan, build y repaso visual tras cada bloque.
- [x] Añadir `composer audit` y `pnpm audit` a CI.
- [x] Subir `vitest` del worker de la 2 a una versión corregida (cambio de versión mayor).

Hecho cuando: 0 avisos críticos o altos, o cada excepción queda justificada aquí.

### 4. Sacar `.env` de la imagen del worker
`media-stream-worker/Dockerfile` hace `COPY .env ./`. También ejecuta `npm ci` sin copiar el lockfile.
- [x] Quitar la copia, pasar variables al arrancar, añadir `.dockerignore`.
- [x] Copiar el lockfile y construir la imagen para comprobarlo.
- [x] Si se publicó alguna imagen, rotar todas sus claves. No se publicó ninguna (confirmado el 2026-12-30).

### 5. Limitar silencios seguidos
En AI Assistant el silencio vuelve a `ai_loop` y cada vuelta llama a la IA.
- [x] Contar silencios en el contexto de la llamada; reiniciar al recibir respuesta.
- [x] Al llegar al límite: despedida traducida y colgar. Mismo comportamiento en el simulador.

### 6. Variables seguras en herramientas MCP
`mcpToolStep` mete el texto en el JSON antes de decodificar; unas comillas dejan los argumentos en `[]` sin avisar.
- [x] Decodificar primero y sustituir variables después, valor a valor.
- [x] Si el JSON es inválido, registrar el error y no llamar a la herramienta.
- [x] Revisar el mismo patrón en `webhookStep` y `n8nTriggerStep`.

### 7. Probar HubSpot contra el sandbox
Hoy ningún cliente local tiene HubSpot conectado. Los tests usan respuestas simuladas.
- [x] Conectar el portal **sandbox** por OAuth o token privado, y comprobar el portal antes de escribir.
- [x] `php artisan hubspot:diagnose-scopes`.
- [x] Crear contactos de prueba marcados, sincronizar una llamada y comprobar contacto, actividad y ticket en HubSpot.
- [x] Repetir la sincronización para ver si duplica. Borrar los datos de prueba.

### 8. Limpiar git
- [x] `git rm -r --cached media-stream-worker/node_modules` e ignorarlo, en un commit separado (28.480 archivos).

### 9. Decidir sobre `ExecuteFlow`
- [x] Borrarlo con sus tests o unificarlo con `FlowExecutor`.

### 10. Validar la firma en los SMS entrantes
Es la única ruta de Twilio sin `twilio.verify`: cualquiera puede simular un SMS y disparar respuestas automáticas de pago.
- [x] Validar con el token del cliente dueño del número. `ValidateTwilioRequest` solo usa el token global, así que añadirlo sin más rechazaría a clientes con cuenta propia.
- [x] Comprobar el mismo límite en las rutas de voz. Existe: pasa a la tarea 12.

### 11. Duplicados de sesión en el registro
- [x] `UserActivitySubscriber` parece registrarse por `Event::subscribe` y por autodescubrimiento. Dejar una sola vía.

### 12. Llamadas de clientes con cuenta propia de Twilio
Las rutas de voz solo aceptan la firma del token global. Una llamada firmada por la cuenta de un cliente recibe 403.
- [x] Aceptar solo el token del dueño del flujo que se ejecuta. No basta con el número de origen: un cliente podría firmar llamadas hacia el flujo de otro.
- [x] Incluir ConversationRelay, que también usa el token global.

### 13. Rescatar lo útil de la PR #2 (rendimiento de llamadas)
- [x] Comparar con la rama actual y rehacer solo lo que sigue haciendo falta.
- [x] Decidir si se cobran las llamadas con consentimiento: `consentCallback` no registra uso en Stripe y `inbound` sí.
- [x] El editor ofrece varias acciones de HubSpot (negocio, ticket, tarea…), pero el paso ignora la elegida y siempre sincroniza el contacto.

### 14. Opciones de HubSpot que no hacen nada
- [x] El asistente de sincronización de voz deja activar empresa, lead, negocio, tarea y eventos, y mapear propiedades, pero `HubSpotSyncService` solo usa contacto, nota y ticket.
- [x] «Crear ticket al transferir» nunca se cumple: ningún paso marca la llamada como transferida.

## Fuera de este plan
Renovar la clave de Zen y certificar 500 llamadas simultáneas.

## Registro
- 2026-12-29 — Pantalla en blanco con Vite encendido: `SecurityHeaders` bloqueaba los scripts de `:5173`. Ahora permite ese origen solo con `APP_ENV=local` y Vite en marcha. Cubierto por `SecurityHeadersTest`.
- 2026-12-29 — Segunda causa de la pantalla en blanco: `tests/js/flowConfig.test.mjs` borraba la caché del Vite en marcha (504 Outdated Optimize Dep). Ahora usa una caché propia. Si reaparece un 504, reiniciar `pnpm run dev`.
- 2026-12-29 — Tarea 1: `ActivityModel` asigna `tenant_id` a cada registro (propiedad explícita, objeto o autor) y `ActivityLogController` filtra por cliente. `PrivacyController` tenía el mismo fallo con los consentimientos, también corregido. Los registros sin cliente no se muestran a nadie. `settings` ya no se registra; en su lugar queda `settings_updated` con los nombres de los campos, sin valores. Las migraciones `160000` y `160100` atribuyen lo antiguo y borran los ajustes registrados.
- 2026-12-29 — Tarea 2: `twilio_auth_token` se guarda cifrado y se lee por el accessor de `TenantModel`. `twilio_oauth` ya estaba cifrado. La migración `160200` cifra lo existente y no tiene vuelta atrás a propósito. Al desplegar, ejecutar las migraciones junto con el código: hasta entonces los tokens antiguos en texto plano no se leen.
- 2026-12-29 — Tarea 10: `/twilio/sms/inbound` exige firma válida del token global o del cliente dueño del número de destino. Un token vacío ya no valida en ninguna ruta de Twilio.
- 2026-12-29 — Tarea 8: `media-stream-worker/node_modules` fuera de git, en commit separado.
- 2026-12-29 — Tarea 3: PHP pasa de 107 avisos a 0 y el JavaScript principal a 0, solo con versiones menores y parches. Se retuvieron `brick/math`, `guzzlehttp/uri-template`, `hamcrest` (saltos mayores) y `textalk/websocket` 1.6 (obligaba a bajar `psr/http-message`); un `composer update` sin restricciones los subirá. El worker queda a 0 en producción. Excepción: `vitest` 2 y sus dependencias conservan avisos, 4 críticos, solo en desarrollo; no entran en la imagen. CI audita las dependencias y usa Node 22, que piden algunas herramientas nuevas. `phpunit.xml` fija 512 MB: la suite ya usaba 127 de 128.
- 2026-12-30 — Tarea 3 cerrada: `vitest` pasa a la 5 y el worker queda a 0 avisos, también en desarrollo.
- 2026-12-30 — Tarea 4: la imagen del worker ya no contiene `.env`, usa el lockfile y corre sin root. Las variables se pasan con `docker run --env-file`. Comprobado sin Docker: instalación limpia, compilación y arranque. La imagen se construye en CI (job `worker`). Pendiente: saber si se publicó alguna imagen antigua.
- 2026-12-30 — Tarea 5: tres silencios seguidos en la misma pregunta terminan la llamada con despedida traducida (`FLOW_MAX_UNANSWERED_PROMPTS`). Se cuenta por pregunta para no cortar flujos que derivan a un operador tras varios silencios. El simulador hace lo mismo.
- 2026-12-30 — Tarea 6: `JsonTemplate` inserta las variables escapadas en parámetros MCP y cuerpos de webhook. Un JSON inválido se registra y no se envía; antes se enviaba vacío. `n8nTriggerStep` no tenía el problema.
- 2026-12-30 — Tarea 11: los eventos de sesión se registran una vez, por autodescubrimiento.
- 2026-12-30 — Tarea 4: la imagen del worker se construye correctamente en CI.
- 2026-12-30 — Tarea 9: `ExecuteFlow` borrado con su test; `FlowExecutor` es el único motor. `StepResult` queda sin uso salvo en su propio test.
- 2026-12-30 — Tarea 12: las llamadas aceptan la firma de la cuenta de Twilio del dueño del flujo (`TwilioRequestOwner`) y, una vez creadas, la del dueño de la llamada. Un cliente no puede iniciar, avanzar ni cargar a otro una llamada. El consentimiento y el uso siguen al dueño del flujo. Solo se descargan grabaciones de `https://*.twilio.com`. Las llamadas programadas usan `TWILIO_WEBHOOK_BASE_URL`, la misma URL con la que se valida la firma. ConversationRelay sigue solo con el token global a propósito: ningún paso genera esas llamadas.
- 2026-12-30 — Tarea 13: la IA tiene 9 segundos en total, reintentos incluidos (`FLOW_AI_TIMEOUT`); antes podía pasar de los 15 en los que Twilio corta. También se acortan memoria, búsqueda de conocimiento y n8n. El uso de Stripe y el paso de HubSpot van por cola. El paso de HubSpot solo asegura el contacto: la nota y el ticket se crean una vez, al terminar. Índices nuevos para el flujo por número y los listados. `retry_after` sube a 660 y Horizon a 630: con 90 y 60, una campaña de SMS larga se daba por fallida a medias. Descartado de la PR #2: `tries: 3` (repetiría SMS), `fast_termination`, silenciar trabajos, bajar a 4 procesos y la caché de memoria (la clave no separaba cuentas).
- 2026-12-30 — PR #3 y #4 fusionadas en `main`; la #2, cerrada.
- 2026-12-30 — Tarea 14 cerrada. El paso `transfer` marca la llamada como transferida (`status` y `context.transferred`) solo si hay destino; el callback posterior la pasa a `completed` pero el contexto se conserva y el ticket al transferir ya se crea. El asistente de sincronización de voz queda en reglas (contacto, engagement, ticket al transferir) y prueba; se quitan empresa, lead, negocio, tarea, eventos, mapa de propiedades y destinos, junto con su validación y traducciones. Falta la prueba real del sandbox (tarea 7).
- 2026-12-30 — Tarea 13 cerrada. El paso de HubSpot ejecuta la acción elegida por cola: contacto, empresa, negocio, ticket, lead, nota o tarea, enlazada al contacto de quien llama y una sola vez por paso y llamada. Se quitan del editor los eventos de línea de tiempo y de aplicación (exigen plantillas propias de la app), asociar registros (ya es automático) y registrar llamada (lo hace la sincronización final). `{{from_number}}`, `{{to_number}}` y `{{call_sid}}` funcionan en todos los pasos; el editor sugería la primera y no existía. Las llamadas con consentimiento se cobran cuando la persona acepta. Falta probarlo contra el sandbox (tarea 7).
- 2026-12-30 — Tarea 7: probado contra el portal de prueba 149028747 (`DEVELOPER_TEST`), conectado a Acme Corp en local. Funcionan contacto, empresa, negocio, ticket, nota, tarea, la sincronización final y el ticket al transferir. Datos de prueba borrados. **Lead sin validar:** HubSpot responde 403 en esa cuenta aunque el token tiene los permisos de leads. La prueba destapó dos fallos, ya corregidos: contactos y empresas duplicados porque el buscador de HubSpot tarda segundos en ver lo nuevo (`HubSpotRecordDirectory`), y notas y tickets repetidos al sincronizar dos veces (`calls.hubspot_records`). `hubspot:import-private-token` lee ya los permisos reales. Sin probar: la conexión por OAuth.
