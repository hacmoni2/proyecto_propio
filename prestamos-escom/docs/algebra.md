# Álgebra relacional y SQL (práctica integrada)

Los ejercicios cubren **selección, proyección, conjuntos, producto, reuniones, agrupación y división**. Se pueden ejecutar en [RelaX](https://dbis-uibk.github.io/relax/) cargando el grupo de `docs/relax/grupo-relax.txt` (ver instrucciones allí), y comparar con el SQL equivalente en PostgreSQL (con `sql/demo/datos_demo.sql` cargado).

> Escribe en RelaX con la sintaxis de texto (`pi`, `sigma`, `natural join`, `gamma`). Las expresiones de abajo están en símbolos y en texto; si alguna no se acepta tal cual, ajusta los paréntesis o los nombres. **Comprueba cada una antes de exponer.**

El álgebra trabaja con **conjuntos** (sin duplicados) y SQL con **bolsas**; por eso el SQL lleva `DISTINCT` cuando hace falta para que coincidan los resultados.

## 1. Selección y proyección

*Títulos de los recursos de la categoría 3 (Material Deportivo).*

- Álgebra: `π titulo ( σ id_categoria = 3 ( recurso ) )`
- RelaX: `pi titulo (sigma id_categoria = 3 (recurso))`
- SQL: `SELECT DISTINCT titulo FROM recurso WHERE id_categoria = 3;`
- Resultado con los datos del grupo: `Balon de Basquetbol No. 7`
- Operador principal: proyección (π).

## 2. Reunión natural

*Nombre y boleta de los estudiantes con préstamo activo.*

- Álgebra: `π nombre_completo, boleta ( σ estado = 'Activo' ( usuario ⨝ estudiante ⨝ prestamo ) )`
- RelaX: `pi nombre_completo, boleta (sigma estado = 'Activo' (usuario natural join estudiante natural join prestamo))`
- SQL:
  ```sql
  SELECT DISTINCT u.nombre_completo, e.boleta
  FROM usuario u
  JOIN estudiante e ON e.id_usuario = u.id_usuario
  JOIN prestamo   p ON p.id_usuario = u.id_usuario
  WHERE p.estado = 'Activo';
  ```
- Resultado: `Ana Prueba, 2024630001`
- Operador principal: proyección (π); la reunión es el operador que más trabajo hace.

## 3. Diferencia

*Estudiantes que nunca han pedido un préstamo.*

- Álgebra: `π id_usuario ( estudiante ) − π id_usuario ( prestamo )`
- RelaX: `pi id_usuario (estudiante) - pi id_usuario (prestamo)`
- SQL: `SELECT id_usuario FROM estudiante EXCEPT SELECT id_usuario FROM prestamo;`
- Resultado: `103` (Marta)

## 4. Unión

*Usuarios con préstamo activo o en espera.*

- Álgebra: `π id_usuario ( σ estado = 'Activo' ( prestamo ) ) ∪ π id_usuario ( σ estado = 'En espera' ( prestamo ) )`
- RelaX: `pi id_usuario (sigma estado = 'Activo' (prestamo)) union pi id_usuario (sigma estado = 'En espera' (prestamo))`
- SQL:
  ```sql
  SELECT id_usuario FROM prestamo WHERE estado = 'Activo'
  UNION
  SELECT id_usuario FROM prestamo WHERE estado = 'En espera';
  ```
- Resultado: `101, 102`

## 5. Intersección

*Usuarios que tienen un préstamo devuelto y otro activo.*

- Álgebra: `π id_usuario ( σ estado = 'Devuelto' ( prestamo ) ) ∩ π id_usuario ( σ estado = 'Activo' ( prestamo ) )`
- RelaX: `pi id_usuario (sigma estado = 'Devuelto' (prestamo)) intersect pi id_usuario (sigma estado = 'Activo' (prestamo))`
- SQL: `SELECT id_usuario FROM prestamo WHERE estado='Devuelto' INTERSECT SELECT id_usuario FROM prestamo WHERE estado='Activo';`
- Resultado: `101`

## 6. Producto cartesiano

*Cada recurso emparejado con su categoría (producto + selección = reunión theta).*

- Álgebra: `σ recurso.id_categoria = categoria.id_categoria ( recurso × categoria )`
- RelaX: `sigma recurso.id_categoria = categoria.id_categoria (recurso cross join categoria)`
- SQL: `SELECT * FROM recurso, categoria WHERE recurso.id_categoria = categoria.id_categoria;`
- Resultado: 4 filas (una por recurso del grupo). Sin la selección, el producto daría 4 × 3 = 12 filas.

## 7. Agrupación

*Cuántos ejemplares hay por estado físico.*

- Álgebra: `γ estado_fisico ; COUNT(id_ejemplar) → n ( ejemplar )`
- RelaX: `gamma estado_fisico; count(id_ejemplar)->n (ejemplar)`
- SQL: `SELECT estado_fisico, COUNT(id_ejemplar) AS n FROM ejemplar GROUP BY estado_fisico;`
- Resultado (grupo): `Disponible 2, Prestado 1, Reservado 1`
- Operador principal: agrupación (γ).

## 8. División

*Estudiantes que han pedido préstamos de recursos de **todas** las categorías.*

- Álgebra:
  `π id_usuario, id_categoria ( prestamo ⨝ detalle_prestamo ⨝ ejemplar ⨝ recurso ) ÷ π id_categoria ( categoria )`
- RelaX: `pi id_usuario, id_categoria (prestamo natural join detalle_prestamo natural join ejemplar natural join recurso) / pi id_categoria (categoria)`
- SQL (no existe categoría para la cual no exista un préstamo del estudiante):
  ```sql
  SELECT e.id_usuario
  FROM estudiante e
  WHERE NOT EXISTS (
    SELECT 1 FROM categoria c
    WHERE NOT EXISTS (
      SELECT 1
      FROM prestamo p
      JOIN detalle_prestamo d ON d.id_prestamo = p.id_prestamo
      JOIN ejemplar ej        ON ej.id_ejemplar = d.id_ejemplar
      JOIN recurso r          ON r.id_recurso  = ej.id_recurso
      WHERE p.id_usuario = e.id_usuario AND r.id_categoria = c.id_categoria));
  ```
- Resultado: `101` (Ana pidió de Biblioteca, Deportivo y Escolar)
- Operador principal: división (÷).

---
*Estado de las pruebas:* los resultados son los esperados a mano con los datos del grupo de RelaX; no los ejecuté en RelaX ni en PostgreSQL. Verifícalos y deja capturas en `docs/relax/`.
