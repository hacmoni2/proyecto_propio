# Montaje del proyecto asignado

Fork: https://github.com/hacmoni2/Seismic_Data_Geosciences
Versión publicada: `[enlace de tu GitHub Pages, si lo publicaste]` (el sitio original está en https://gabrielhuav.github.io/Seismic_Data_Geosciences/)

## Pasos

```bash
git clone https://github.com/hacmoni2/Seismic_Data_Geosciences
cd Seismic_Data_Geosciences
podman compose up -d --build web db loader pgadmin
```

| Servicio | Dirección | Para qué |
|---|---|---|
| web | http://127.0.0.1:8787 | Observatorio sísmico (nginx) |
| pgadmin | http://127.0.0.1:5050 | Gestor de la base (usuario admin@example.com, contraseña admin) |
| db | 127.0.0.1:5432 | PostgreSQL 16 (usuario, base y contraseña `seismic`) |

El servicio `loader` crea la tabla `events` y carga los cuatro catálogos desde `system/dist/data`. Verifica:

```sql
SELECT catalog_id, COUNT(*) FROM events GROUP BY catalog_id;
```

## Incidencia del montaje

- Qué falló: `[describe]`
- Mensaje exacto: `[copia el mensaje]`
- Cómo se resolvió, o qué se intentó si quedó pendiente: `[describe]`
