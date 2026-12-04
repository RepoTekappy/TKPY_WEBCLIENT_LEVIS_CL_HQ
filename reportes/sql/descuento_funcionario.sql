-- Descuento Funcionario (cupos de descuento de funcionarios)
-- Origen: vyv_rptDescuentoFuncionario.rpt -> VYV_REPORT_GENERIC.SP_REPORTE_DESCUENTO_FUNC
-- Requiere la tabla opcional TABLA_DCTO_FUNCIONARIO (si no existe en la tienda, el reporte no se lista).
SELECT df.id_funcionario                   AS RUT,
       df.nombre                           AS EMPLEADO,
       df.cupo                             AS CUPO_TOTAL,
       df.cupo - df.disponible             AS CUPO_UTILIZADO,
       df.disponible                       AS CUPO_DISPONIBLE
  FROM #TABLA_DCTO_FUNCIONARIO# df
 WHERE df.activo = 'S'
   {{RUT: AND df.id_funcionario = UPPER(:RUT)}}
 ORDER BY df.nombre
