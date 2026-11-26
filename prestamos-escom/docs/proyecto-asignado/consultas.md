# Proyecto asignado (sismos): tres consultas

Fork: https://github.com/hacmoni2/Seismic_Data_Geosciences

Las consultas se ejecutan en el **SQL integrado** de la aplicación (SQLite en el navegador, con las tablas `records` y `catalogs`) y, para los datos de la tabla `events`, en PostgreSQL con pgAdmin. Los árboles se leen de abajo hacia arriba.

> **Importante:** en el SQL integrado, `records` contiene solo la selección activa. Para reproducir estos resultados, selecciona los cuatro catálogos y quita los filtros. Los resultados de abajo vienen de una réplica en SQLite con los archivos `events.json` del repositorio; **confírmalos en tu pantalla antes de exponer.**

## Consulta 1: selección y proyección

**Pregunta:** ¿cuáles son los mayores sismos del catálogo de México (USGS) con magnitud de 7 o más?

- Álgebra: `π event_id, time, mag, place ( σ catalogue_id = 'usgs-mx-historical' ∧ mag ≥ 7 ( records ) )`
- Árbol:
  ```
  π event_id, time, mag, place
    └─ σ catalogue_id='usgs-mx-historical' ∧ mag ≥ 7
         └─ records
  ```
- Operador principal: **proyección (π)**.
- SQL (SQL integrado):
  ```sql
  SELECT event_id, time, mag, place
  FROM records
  WHERE catalogue_id = 'usgs-mx-historical' AND mag >= 7
  ORDER BY mag DESC LIMIT 10;
  ```
- SQL (PostgreSQL, tabla `events`):
  ```sql
  SELECT id, "time", mag, place
  FROM events
  WHERE catalog_id = 'usgs-mx-historical' AND mag >= 7
  ORDER BY mag DESC LIMIT 10;
  ```
- Resultado (primeras filas): us2000ahv0 (8.2, Tehuantepec 2017), iscgem906183 (8.1, Jalisco 1932), usp0002jwe (8.0, Michoacán 1985), usp00074vc (8.0, Colima-Jalisco 1995).
- Correspondencia: `WHERE` implementa σ y la lista del `SELECT` implementa π. `ORDER BY` y `LIMIT` no son álgebra relacional básica.

## Consulta 2: reunión y agrupación

**Pregunta:** ¿cuántos registros tiene cada catálogo?

- Álgebra: `γ label ; COUNT(*) → n ( records ⨝ catalogs )`
- Árbol:
  ```
  γ label ; COUNT(*)
    └─ ⨝ records.catalogue_id = catalogs.catalogue_id
         ├─ records
         └─ catalogs
  ```
- Operador principal: **agrupación (γ)**. Incluye una **reunión** (⨝).
- SQL (SQL integrado):
  ```sql
  SELECT c.label, COUNT(*) AS n
  FROM records r
  JOIN catalogs c ON c.catalogue_id = r.catalogue_id
  GROUP BY c.label ORDER BY n DESC;
  ```
- Resultado: México SSN directo 242 288 · México instantánea del artículo 24 994 · Norteamérica 2020–2025 14 041 · Canadá y alrededores 6 613.
- Correspondencia: `JOIN ... ON` es ⨝, `GROUP BY` con `COUNT` es γ.

## Consulta 3: selección y agrupación

**Pregunta:** ¿cuántos sismos de magnitud 5 o más hubo por año en el catálogo de Norteamérica 2020–2025?

- Álgebra: `γ year ; COUNT(*) → n, AVG(mag) → mag_media ( σ catalogue_id = 'usgs-na-2020-2025' ∧ mag ≥ 5 ( records ) )`
- Árbol:
  ```
  γ year ; COUNT(*), AVG(mag)
    └─ σ catalogue_id='usgs-na-2020-2025' ∧ mag ≥ 5
         └─ records
  ```
- Operador principal: **agrupación (γ)**.
- SQL (SQL integrado):
  ```sql
  SELECT year, COUNT(*) AS n, ROUND(AVG(mag), 2) AS mag_media
  FROM records
  WHERE catalogue_id = 'usgs-na-2020-2025' AND mag >= 5
  GROUP BY year ORDER BY year;
  ```
- SQL (PostgreSQL):
  ```sql
  SET TIME ZONE 'UTC';
  SELECT EXTRACT(YEAR FROM "time")::int AS year, COUNT(*) AS n,
         ROUND(AVG(mag)::numeric, 2) AS mag_media
  FROM events
  WHERE catalog_id = 'usgs-na-2020-2025' AND mag >= 5
  GROUP BY 1 ORDER BY 1;
  ```
- Resultado: 2020: 152 · 2021: 124 · 2022: 98 · 2023: 81 · 2024: 106 · 2025: 116 (magnitud media entre 5.40 y 5.45).
- Advertencia: son registros archivados, no tasas de ocurrencia.

## Cubre los requisitos

Selección: consultas 1 y 3. Proyección: consulta 1. Reunión: consulta 2. Agrupación: consultas 2 y 3.

*Estado de las pruebas:* probé las versiones SQL de `records` en una réplica SQLite. Las versiones PostgreSQL sobre `events` **no las ejecuté**. Reemplaza estas tres consultas por las que realmente trabajaste en tu práctica integrada si son otras.
