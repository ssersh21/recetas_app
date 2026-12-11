# Pendientes de la propuesta y los requerimientos

Revisión del 10/12/2026 contra `PropuestaAppRecetas.docx` y `Requerimientos.docx`.
✅ = ya está · 🟡 = parcial · ❌ = falta · ❓ = el requerimiento es ambiguo (falta decidir)

## Requerimientos que faltan

### Módulo 1: Login
- ❌ **RQNF1.3** Token de sesión (id, rol, emisión, expiración a 30 días). Hoy el teléfono solo guarda el `id_usuario` y el servidor no verifica quién hace cada petición.

### Módulo 2: Gestión de recetas
- ❌ **RQF2.6** Tomar la foto con la cámara (hoy solo galería).
- ❌ **RQNF2.8 / 2.9** Comprimir la imagen a JPEG de máximo 2 MB en el teléfono antes de subirla.
- ❓ **RQNF2.5** Solo dice "(que muestra el listado y como se ordena)".

### Módulo 3: Personalización
- ❌ **RQNF3.3.1** Validar que el tiempo disponible sea de 10 a 300 minutos.
- ❌ **RQNF3.3.2** Usar el tiempo disponible como límite (no recomendar recetas más largas y que el plan del día no lo supere). Se guarda en el perfil, pero no se usa.

### Módulo 4: Recomendación de recetas (todo el módulo)
- ❌ **RQF4.1 / RQNF4.1** Lista de recomendaciones cruzando nivel, tiempo, alergias, utensilios y alacena, ordenada por % de alacena y luego por calificación (< 1.5 s).
- ❌ **RQF4.2** Recomendar según el tiempo disponible.
- ❌ **RQF4.3 / RQNF4.3** No sugerir recetas que pidan utensilios poco comunes que el usuario no tiene.
- ❌ **RQNF4.4 / 4.4.1** Excluir recetas con un ingrediente principal que sea alergia.
- ❌ **RQF4.5 / RQNF4.5.1–4.5.4** Alertas: amarillo si un complementario es alergia o aversión, rojo si un principal es alergia (fuera de recomendaciones), con ícono y contraste WCAG 2.1.
- ❌ **RQF4.6 / RQNF4.6** Modo Explorador: todas las recetas ordenadas de Principiante a Avanzado.
- ❌ **RQF4.7 / RQNF4.7** "Realizable" solo si la alacena tiene el 100 % de los principales.
- ❌ **RQF4.8 / RQNF4.8** Y al menos el 60 % de los complementarios.

### Módulo 5: Alacena y utensilios
- ❌ **RQF5.4 / RQNF5.4–5.4.2** Escalar porciones de 1 a 20 (cantidad nueva = original × solicitadas ÷ originales) y mostrar cuántas tandas se necesitan.

### Módulo 6: Planificación y calendario
- ✅ Programar recetas con fecha y hora, plan semanal, lista de compras con faltantes (rama `lista-compras`, sin commit todavía).
- ❌ **RQNF6.1.2** Copia local del calendario para consultarlo sin conexión.
- ✅ La lista de compras la llena solo el sistema con lo que falta para las recetas programadas; el usuario solo marca lo comprado (pasa a la alacena). ⚠️ **RQF6.3** del documento dice que el usuario agrega, edita y elimina artículos: hay que corregirlo para que diga esto.
- ❌ **RQNF6.4.1** Al marcar una receta como cocinada, restar de la alacena lo que se usó (sin dejar negativos).
- ❌ **RQF6.5 / RQNF6.5** Pantalla de historial de recetas preparadas, agrupada por día (de la más reciente a la más antigua).

### Módulo 7: Manos libres
- ❓ Palabra para activar los comandos de voz (nota "marcador rosa").
- ❓ **RQNF7.2.1 / 7.3.1** Cambiar de paso en menos de 1 s: no se ha medido.

### Módulo 8: Interacción social
- ❓ **RQNF8.1.1** "Calificar una sola vez": hoy el usuario puede cambiar su calificación (se reemplaza, no se suma).

### Módulo 9: Generador de dietas
- ❌ **RQNF9.3.1** El plan solo respeta el nivel de cocina; falta que no use utensilios que el usuario no tiene y que la suma de tiempos no pase de su tiempo disponible.
- ❌ **RQF9.4 / RQNF9.4 / RQNF9.4.1** Plato del Bien Comer cuando el objetivo es Comer Saludable: asignar a cada ingrediente su grupo en la BD y que el plan cumpla 50/22/15/13 % (±10).

### Módulo 10: Notificaciones y alertas
- ❌ **RQF10.1 / RQNF10.1.1–10.1.2** Recordatorio en el teléfono 30 minutos antes de cada receta agendada (nombre y hora).
- ❌ **RQF10.2 / RQNF10.2** Al agendar una receta con ingredientes de "Alergia": diálogo con ícono de advertencia, la lista de ingredientes y "Agendar de todos modos" / "Cancelar".
- 🟡 **RQF10.3 / RQNF10.3** Hoy, al agendar, sale un mensaje general, y al abrir la app hay un aviso si falta algo para hoy o mañana. Falta el aviso inmediato con el nombre de la receta y el número de artículos agregados.
- ❌ **RQF10.4 / RQNF10.4.1–10.4.2** Avisar al autor cuando otro usuario comenta o califica su receta (consulta cada 15 min con WorkManager; no por acciones propias).

### Módulo 11: Búsqueda y exploración
- ❌ **RQF11.2 / RQNF11.2.1–11.2.2** Filtros de dificultad y calificación mínima (hoy solo hay tiempo y "Saludable"), combinados con Y, con botones "Aplicar" y "Limpiar filtros".
- ❌ **RQF11.3** Filtro por ingredientes de la alacena. ❓ RQNF11.3 dice "que cumplan" sin decir qué.
- ❌ **RQF11.4 / RQNF11.4.1–11.4.2** Ocultar solas las recetas con un principal de alergia y marcar en amarillo las que tienen complementarios de alergia o aversiones.
- 🟡 **RQF11.5 / RQNF11.5** Explorar por etiqueta: hoy solo hay el filtro "Saludable"; faltan Principiante, Intermedio y Avanzado (las etiquetas ya existen en la BD).

### Módulo 12: Moderación de imágenes
- ❌ **RQNF12.3 / RQNF12.4.1** Carpeta temporal y de cuarentena no pública. Hoy todas las imágenes quedan en `uploads/` (protegida para no ejecutar código, pero accesible).
- ❌ **RQNF12.6** Al editar con imagen nueva en revisión, la receta sale de la vista pública; debería seguir publicada con la imagen anterior.
- ⚠️ Falta poner la clave de Google Vision en `config.local.php`; sin ella, toda imagen va a revisión del administrador.

### Módulo 13: Panel de administración
- 🟡 **RQNF13.6** El aviso al administrador sale al abrir la app; falta la consulta periódica (el texto del requerimiento está incompleto ❓).

## De la propuesta (sin requerimiento todavía)
- ❌ **Catálogo de 100 recetas** (25 fáciles, 25 intermedias, 25 difíciles y 25 altas en proteína). Hoy hay 10.
- ❌ **Preferencias alimentarias** (vegetariano, vegano, sin gluten) en el perfil y en el plan.
- ❌ **Temporizadores** en el calendario o al cocinar.
- ❌ **Activar o desactivar cada tipo de alerta.**
- ❌ **Advertencia visual** de alergias y disgustos en cualquier receta (es la misma que RQF4.5).

## Ambigüedades sin resolver
1. RQNF2.5: qué muestra el listado y cómo se ordena.
2. Palabra de activación para los comandos de voz.
3. Cuándo se revisa que una receta cumpla el Plato del Bien Comer (por receta o por el plan del día).
4. RQNF6.4: qué significa "vincular de manera permanente" la receta con sus ingredientes.
5. RQNF8.1.1: si el usuario puede cambiar su calificación.
6. RQF8.2: si el autor puede comentar su receta (hoy no puede).
7. RQNF11.3: el filtro de alacena muestra las recetas que "cumplan"… ¿el 100 % de principales y 60 % de complementarios?
8. RQNF13.6: el texto está incompleto.
9. RQNF4.5.1: si las aversiones también activan la alerta.
10. RQNF7.2.1: cómo medir "menos de 1 segundo".

## Errores del documento por corregir
- RQF3.6 y RQF3.7 se juntan (TMB por sexo).
- RQF3.10 cita RQF3.8.1, que no existe (debe ser RQF3.9).
- Los RQNF9.x citan RQF3.9 como la meta calórica (debe ser RQF3.10).
- RQNF9.5 cita RQNF9.3.2, que no existe.
- RQNF2.8 está repetido (confirmación al borrar y compresión JPEG).
- Falta RQF4.4 (solo hay RQNF4.4).
- RQNF5.6.2 está repetido en el Módulo 6 (borrarlo).
- Sobra la palabra "funcionales" a la mitad del Módulo 5.
- RQF6.1 no tiene texto: debe ser "Agendar en calendario".
