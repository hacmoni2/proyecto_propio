# Evidencia del registro

Guarda aquí las capturas (PNG) y ordénalas con estos nombres:

1. `01-formulario-llenado.png`: formulario de registro con los datos de prueba.
2. `02-respuesta-api.png`: mensaje de la página o la pestaña Red del navegador con la respuesta de `/api/registrar.php`.
3. `03-registro-pendiente.png`: fila en `registro_pendiente` antes de verificar.
4. `04-correo-verificacion.png`: correo recibido con el enlace.
5. `05-select-usuario.png`: resultado del SELECT de abajo.

```sql
SELECT u.id_usuario, u.nombre_completo, u.correo, u.activo,
       e.boleta, e.carrera, e.semestre
FROM usuario u
JOIN estudiante e USING (id_usuario)
WHERE e.boleta = '[boleta de prueba]';
```

Datos capturados en el formulario: `[nombre, correo, boleta, carrera, semestre]`.
Los datos del SELECT coinciden con los capturados: `[sí / no]`.
(La contraseña no se compara: se guarda como hash bcrypt en `usuario.password_hash`.)
