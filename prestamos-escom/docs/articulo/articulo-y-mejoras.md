# Artículo y mejoras

## Referencia (APA 7)

Villa Vargas, J. M., y Hurtado Avilés, G. (2026). *A browser-based seismic data observatory for detecting and comparing earthquake sequences across North American catalogues* [Manuscrito R4]. GitHub. https://github.com/hacmoni2/Seismic_Data_Geosciences/blob/main/paper/manuscript/out/Seismic_CG_manuscript_R4.pdf

Archivo de código y datos (referencia aparte): https://doi.org/10.5281/zenodo.24361244

> El manuscrito no tiene DOI propio, el DOI es del archivo de código y datos. Si prefieres el enlace del repositorio original que pide el PDF, cámbialo (ahí el enlace era del R3).

## Resumen

- **Problema:** dos catálogos pueden reportar el mismo sismo y un algoritmo de secuencias aun así asignar padres distintos.
- **Datos y método:** 170 880 registros del Servicio Sismológico Nacional y 3 945 de ComCat (México), 3 630 de ComCat en Alaska; búsqueda de padres ponderada por magnitud con árbol KD, verificada contra la búsqueda exhaustiva.
- **Resultado principal:** la mediana del tiempo bajó de 524.04 s a 5.92 s con las mismas salidas; 772 de 889 pares candidatos tuvieron el mismo rol, pero solo 41 % de coincidencia entre representantes (Jaccard 0.41).
- **Avance respecto al primer parcial:** `[ajusta a lo que revisaste]`. El repositorio conserva un manuscrito histórico de 20 páginas y ahora el manuscrito está centrado en secuencias, con sistema web, paquete de reproducción y archivo en Zenodo.

## Mejora 1: margen de búsqueda en los límites de la región

- **Limitación observada:** un evento al sur de 14° N no puede ser padre en la configuración original; al ampliar el rango, la familia de Tehuantepec pasa de 292 a 955 registros (sección de discusión).
- **Qué cambiaría:** agregar en el observatorio un margen configurable alrededor de la región seleccionada y mostrar las dos corridas lado a lado.
- **Cómo comprobar que funciona:** con márgenes de 0, 2 y 5 grados, medir el porcentaje de roles que cambian y el tamaño de las familias. La mejora funciona si el resultado deja de depender del recorte arbitrario (la diferencia entre márgenes consecutivos se reduce).

## Mejora 2: tabla de coincidencias entre catálogos

- **Limitación observada:** las observaciones de un mismo sismo en varias agencias no se concilian, lo que complica comparar roles entre catálogos.
- **Qué cambiaría:** generar en la base una tabla `event_match` con una reunión por tolerancias de tiempo y distancia entre el SSN y ComCat, y usarla para marcar los pares candidatos.
- **Cómo comprobar que funciona:** comparar la tabla contra los 889 pares candidatos del artículo, midiendo cuántos recupera y cuántos pares nuevos propone para revisar. Variar las tolerancias y reportar el efecto.

## Presentación y aportaciones

- Presentación: `docs/presentacion.pdf` (exporta la presentación y colócala aquí).
- Aportaciones por integrante: ver tabla en el README principal.
