/**
 * ButtonHook corre antes de Print/Update de Voucher
 * Procesa de forma especial los voucher Return
 * Para enviar DTE 52 a FEBOS
 */
ButtonHooksManager.addHandler(['before_recvUpdateOnly', 'before_recvPrintUpdate'],
    function ($q, $uibModal, SharedData, alertService, ModelService, $http, FuncionesService) {
        var deferred = $q.defer();
        var DocType = '';
        var secWaitBeforCloseMessage = 2000;
        // Declare variables for future use
        var sharedData = SharedData;

        function getDTEtxt(DocType, FEGeneralConfig, EncFactura, DetalleFactura, storeInfo, TaxPerc) {
            var dataDTE = '';

            var createdDate = new Date(EncFactura.postdate);
            try {
                var RutEmisor = FEGeneralConfig.split(';')[4].split('=')[1].trim();
                var RazonSocial = FEGeneralConfig.split(';')[5].split('=')[1].trim();
                var GiroEmisor = FEGeneralConfig.split(';')[6].split('=')[1].trim();
                //var Direccion = FEGeneralConfig.split(';')[7].split('=')[1].trim();
                //var Comuna = FEGeneralConfig.split(';')[8].split('=')[1].trim();
                //var Ciudad = FEGeneralConfig.split(';')[9].split('=')[1].trim();
                //var CodSucursal = FEGeneralConfig.split(';')[10].split('=')[1].trim();
                var ACTECO = FEGeneralConfig.split(';')[11].split('=')[1].trim();

                var CondicionPago = '';

                var blnClienteExtranjero = false;

                //var neto=(EncFactura.vousubtotal);
                //var total = EncFactura.voutotal;
                //var montoIVA = 0;
                var IVAPerc = TaxPerc;



                //var montoIVA = EncFactura.transaction_total_tax_amt; 


                dataDTE += 'XXX INICIO DOCUMENTO' + String.fromCharCode(10);
                dataDTE += '========== AREA IDENTIFICACION DEL DOCUMENTO' + String.fromCharCode(10);
                dataDTE += 'Tipo Documento Tributario Electronico            : ' + rpad(DocType, 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Folio Documento                                  : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                //dataDTE += 'Folio Documento                                  : ' + String.fromCharCode(10);
                dataDTE += 'Fecha de Emision                                 : ' + createdDate.getFullYear() + '-' + lpad(createdDate.getMonth() + 1, 2, '0') + '-' + lpad(createdDate.getDate(), 2, '0') + String.fromCharCode(10);
                dataDTE += 'Indicador de No Rebaja                           : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo de despacho                                 : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de traslado                            : ' + rpad('6', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo Impresion                                   : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de servicio                            : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de Montos Brutos                       : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de Montos Netos                        : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Forma de Pago                                    : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Forma de Pago Exportacion                        : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha de Cancelacion                             : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Cancelado                                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Saldo Insoluto                                   : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Periodo Desde                                    : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Periodo Hasta                                    : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Medio de Pago                                    : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo de Cuenta de Pago                           : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Numero de Cuenta de Pago                         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Banco de Pago                                    : ' + rpad('', 40, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Terminos de Pago                          : ' + rpad('', 4, ' ') + String.fromCharCode(10);
                dataDTE += 'Glosa del Termino de Pago                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Dias del Termino de Pago                         : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha de Vencimiento                             : ' + createdDate.getFullYear() + '-' + lpad(createdDate.getMonth() + 1, 2, '0') + '-' + lpad(createdDate.getDate(), 2, '0') + String.fromCharCode(10);

                dataDTE += '========== AREA EMISOR' + String.fromCharCode(10);
                dataDTE += 'Rut emisor                                       : ' + rpad(RutEmisor, 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Razon Social Emisor                              : ' + rpad(RazonSocial, 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Giro Emisor                                      : ' + rpad(GiroEmisor, 80, ' ') + String.fromCharCode(10);
                dataDTE += 'Telefono                                         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Correo Emisor                                    : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'ACTECO                                           : ' + rpad(ACTECO, 27, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Emisor Traslado Excepcional               : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Folio Autorizacion                               : ' + rpad('', 5, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Autorizacion                               : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion de origen emisor                       : ' + rpad(storeInfo[0].address1 + '  ' + storeInfo[0].address2, 60, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna de Origen Emisor                          : ' + rpad(storeInfo[0].address3, 20, ' ').toUpperCase() + String.fromCharCode(10);
                dataDTE += 'Ciudad de Origen Emisor                          : ' + rpad(storeInfo[0].address4, 20, ' ').toUpperCase() + String.fromCharCode(10);
                dataDTE += 'Nombre Sucursal                                  : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Sucursal                                  : ' + rpad(storeInfo[0].udf4_string, 9, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Adicional Sucursal                        : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Vendedor                                  : ' + rpad('', 60, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional del Emisor               : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Mandante                                     : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += '========== AREA RECEPTOR' + String.fromCharCode(10);
                dataDTE += 'Rut Receptor                                     : ' + rpad(RutEmisor, 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo interno Receptor                          : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre o Razon Social Receptor                   : ' + rpad(EncFactura.vendname, 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Numero Identificador Receptor Extranjero         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Nacionalidad del Receptor Extranjero             : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional Receptor Extranjero      : ' + rpad('', 21, ' ') + String.fromCharCode(10);
                dataDTE += 'Giro del negocio del receptor                    : ' + rpad(GiroEmisor, 40, ' ') + String.fromCharCode(10);
                dataDTE += 'Contacto                                         : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'Correo Receptor                                  : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion Receptor                               : ' + rpad(EncFactura.vendoraddress1, 70, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna Receptor                                  : ' + rpad(EncFactura.vendoraddress2, 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Ciudad Receptor                                  : ' + rpad(EncFactura.vendoraddress3, 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion Postal Receptor                        : ' + rpad('', 70, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna Postal Receptor                           : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Ciudad Postal Receptor                           : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Solicitante de Factura                       : ' + rpad('', 10, ' ') + String.fromCharCode(10);

                dataDTE += '========== AREA TRANSPORTES' + String.fromCharCode(10);
                dataDTE += 'Patente                                          : ' + rpad('', 8, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Transportista                                : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Chofer                                       : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre Chofer                                    : ' + rpad('', 30, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion Destino                                : ' + rpad('', 70, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna Destino                                   : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Ciudad Destino                                   : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Modalidad De Ventas                              : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Clausula de Venta Exportacion                    : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Clausula de Venta Exportacion              : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Via de Transporte                                : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre del Medio de Transporte                   : ' + rpad('', 40, ' ') + String.fromCharCode(10);
                dataDTE += 'RUT Compania de Transporte                       : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre Compania de Transporte                    : ' + rpad('', 40, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificacion Adicional Compania de Transporte  : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Booking                                          : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Operador                                         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Puerto de Embarque                               : ' + rpad('', 4, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional Puerto de Embarque       : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Puerto Desembarque                               : ' + rpad('', 4, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional Puerto de Desembarque    : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Tara                                             : ' + rpad('', 7, ' ') + String.fromCharCode(10);
                dataDTE += 'Unidad de Medida Tara                            : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Peso Bruto                                 : ' + rpad('', 12, ' ') + String.fromCharCode(10);
                dataDTE += 'Unidad de Peso Bruto                             : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Peso Neto                                  : ' + rpad('', 12, ' ') + String.fromCharCode(10);
                dataDTE += 'Unidad de Peso Neto                              : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Items                                      : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Bultos                                     : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Flete                                            : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Seguro                                           : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Pais Receptor                             : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Pais Destino                              : ' + rpad('', 3, ' ') + String.fromCharCode(10);

                var TotalPrecioSinIVA = 0;
                var TotalIVA = 0;

                var detalleDTE = '';
                var contadorDetalle = 0;
                angular.forEach(DetalleFactura, function (value, key) {
                    contadorDetalle += 1;
                    detalleDTE += rpad('', 1, ' ');
                    detalleDTE += rpad('', 3, ' ');
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO MINERA
                    detalleDTE += rpad('', 35, ' ');
                    detalleDTE += rpad('ALU', 10, ' '); //TIPO CODIGO
                    detalleDTE += rpad(value.alu, 35, ' ');
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO
                    detalleDTE += rpad('', 35, ' ');
                    detalleDTE += rpad('', 2, ' ');//ITEM ESPECTACULO
                    detalleDTE += rpad('', 10, ' ');//RUT MANDANTE
                    detalleDTE += rpad('', 6, ' ');//FOLIO TCKET
                    detalleDTE += rpad('', 10, ' ');//FECHA TCKET
                    detalleDTE += rpad('', 80, ' ');//NOMBRE EVENTO
                    detalleDTE += rpad('', 10, ' ');//TIPO TICKET
                    detalleDTE += rpad('', 5, ' ');//CODIGO EVENTO
                    detalleDTE += rpad('', 16, ' ');//FECHA Y HORA DE EVENTO
                    detalleDTE += rpad('', 80, ' ');//LUGAR DEL EVENTO
                    detalleDTE += rpad('', 20, ' ');//UBICACION DEL EVENTO
                    detalleDTE += rpad('', 3, ' ');//FILA UBICACION
                    detalleDTE += rpad('', 3, ' ');//ASIENTO UBICACION
                    detalleDTE += rpad('', 1, ' ');//INDICADOR AGENTE RETENEDOR
                    detalleDTE += rpad('', 18, ' ');//MONTO BASE FAENAMIENTO
                    detalleDTE += rpad('', 18, ' ');//MONTO BASE MARGENES
                    detalleDTE += rpad('', 18, ' ');//PRECIO UNITARIO NETO CONSUMIDOR FINAL
                    try {
                        if (value.description3!= null)
                            if (value.description3.trim()!= "")
                                detalleDTE += rpad(value.description3, 80, ' ');//NOMBRE ITEM
                            else
                                detalleDTE += rpad(value.alu, 80, ' ');//NOMBRE ITEM
                        else
                            detalleDTE += rpad(value.alu, 80, ' ');//NOMBRE ITEM
                    } catch (e) {
                        detalleDTE += rpad(value.alu, 80, ' ');//NOMBRE ITEM
                    }
                    try {
                        detalleDTE += rpad(value.description4, 1000, ' ');//DESCRIPCION ITEM
                    } catch (e) {
                        detalleDTE += rpad('', 1000, ' ');//NOMBRE ITEM
                    }
                    detalleDTE += rpad('', 18, ' ');//CANTIDAD DE REFERENCIA
                    detalleDTE += rpad('', 4, ' ');//UNIDAD DE REFERENCIA
                    detalleDTE += rpad('', 18, ' ');//PRECIO DE REFERENCIA
                    detalleDTE += rpad(FuncionesService.formatDecimal(value.qty, 4), 18, ' ');//CANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad(FuncionesService.formatDecimalWithOutRound(value.price - (value.price * (value.taxperc / 100)), 4), 18, ' ');//PRECIO UNITARIO  PRECIO SIN IVA
                    detalleDTE += rpad('', 10, ' ');//FECHA ELABORACION DEL ITEM
                    detalleDTE += rpad('', 10, ' ');//FECHA DE VENCIMIENTO
                    detalleDTE += rpad('', 4, ' ');//UNIDAD DE MEDIDA
                    detalleDTE += rpad('', 18, ' ');//PRECIO OTRA MONEDA 
                    detalleDTE += rpad('', 3, ' ');//MONEDA
                    detalleDTE += rpad('', 10, ' ');//FACTOR DE CONVERSION
                    detalleDTE += rpad('', 18, ' ');//DESCUENTO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//RECARGO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//VALOR ITEM OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//PRECIO OTRA MONEDA
                    detalleDTE += rpad('', 3, ' ');//MONEDA
                    detalleDTE += rpad('', 10, ' ');//FACTOR DE CONVERSION
                    detalleDTE += rpad('', 18, ' ');//DESCUENTO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//RECARGO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//VALOR ITEM OTRA MONEDA
                    detalleDTE += rpad('', 5, ' ');//PORCENTAJE DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//MONTO DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 5, ' ');//PORCENTAJE DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//MONTO DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 6, ' ');//CODIGO IMPUESTO ADICIONAL
                    detalleDTE += rpad('', 6, ' ');//CODIGO IMPUESTO ADICIONAL
                    detalleDTE += rpad(Math.round((value.price - (value.price * (value.taxperc / 100))) * value.qty), 18, ' ');//MONTO ITEM  - NO PERMITE DECIMALES
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 5000, ' ');//DESCRIPCION EXTENDIDA
                    detalleDTE += String.fromCharCode(10);
                    TotalPrecioSinIVA += (value.price - (value.price * (value.taxperc / 100))) * value.qty;
                    TotalIVA += value.price * (value.taxperc / 100) * value.qty;
                });
                for (i = contadorDetalle; i < 30; i++) {
                    detalleDTE += String.fromCharCode(10);
                }


                dataDTE += '========== AREA TOTALES' + String.fromCharCode(10);
                dataDTE += 'Tipo Moneda Transaccion                          : ' + rpad('', 15, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Neto                                       : ' + rpad(Math.round(TotalPrecioSinIVA), 18, ' ') + String.fromCharCode(10); //TOTAL SIN IVA
                dataDTE += 'Monto Exento                                     : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Base Faenamiento de Carne                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Base de Margen de  Comercializacion        : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Tasa IVA                                         : ' + rpad(IVAPerc, 5, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA                                              : ' + rpad(Math.round(TotalIVA), 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Iva Propio                                       : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Iva terceros                                     : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA no Retenido                                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Credito Especial Emp. Constructoras              : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Garantia Deposito Envases                        : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor Neto Comisiones                            : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor Exento Comisiones                          : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA Comisiones                                   : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Total                                      : ' + rpad(Math.round(TotalPrecioSinIVA + TotalIVA), 18, ' ') + String.fromCharCode(10);//TOTAL CON IVA
                dataDTE += 'Monto No Facturable                              : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Periodo                                    : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Saldo Anterior                                   : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor a Pagar                                    : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += '========== OTRA MONEDA' + String.fromCharCode(10);
                dataDTE += 'Tipo Moneda                                      : ' + rpad('', 15, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo Cambio                                      : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Neto Otra Moneda                           : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Exento Otra Moneda                         : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Base Faenamiento de Carne Otra Moneda      : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Margen Comerc. Otra Moneda                 : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA Otra Moneda                                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo Imp. Otra Moneda                            : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Tasa Imp. Otra Moneda                            : ' + rpad('', 5, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor Imp. Otra Moneda                           : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA No Retenido Otra Moneda                      : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Total Otra Moneda                          : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += '========== DETALLE DE PRODUCTOS Y SERVICIOS' + String.fromCharCode(10);

                // AGREGANO DETTALE AL DTE          
                dataDTE += detalleDTE;
                dataDTE += '========== FIN DETALLE' + String.fromCharCode(10);
                //FIN DETALLE DTE

                dataDTE += '========== SUB TOTALES INFORMATIVO' + String.fromCharCode(10);

                var subTotalesInformativo = '';
                subTotalesInformativo += rpad('', 2, ' ');//NUMERO SUB TOTAL INFORMATIVO
                subTotalesInformativo += rpad('', 40, ' ');//GLOSA
                subTotalesInformativo += rpad('', 2, ' ');//ORDEN
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL NETO
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL IVA
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL IMP ADICIONAL
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL EXENTO
                subTotalesInformativo += rpad('', 18, ' ');//VALOR SUBTOTAL
                subTotalesInformativo += rpad('', 2, ' ');//LINEAS
                for (i = 1; i <= 20; i++) {
                    subTotalesInformativo += String.fromCharCode(10);
                }

                dataDTE += subTotalesInformativo;
                dataDTE += '========== DESCUENTOS Y RECARGOS' + String.fromCharCode(10);

                var descuentoGlobal = '';
                if (EncFactura.discamt > 0) {
                    descuentoGlobal += 'D';//TIPO MOVIMIENTO;
                    descuentoGlobal += rpad('DESCUENTO', 45, ' ');//GLOSA MOVIMIENTO;
                    descuentoGlobal += '$';//TIPO VALOR;
                    descuentoGlobal += rpad(EncFactura.discamt, 18, ' ');//VALOR;
                    descuentoGlobal += rpad('', 1, ' ');//INDICADOR EXENCION;
                }
                for (i = 1; i <= 20; i++) {
                    descuentoGlobal += String.fromCharCode(10);
                }
                dataDTE += descuentoGlobal;
                dataDTE += '========== INFORMACION DE REFERENCIA' + String.fromCharCode(10);

                var infoReferencia = ''; //DEVOLUCIONES

                for (i = 1; i <= 40; i++) {
                    infoReferencia += String.fromCharCode(10);
                }
                dataDTE += infoReferencia;
                dataDTE += '========== COMISIONES Y OTROS CARGOS' + String.fromCharCode(10);
                for (i = 1; i <= 20; i++) {
                    dataDTE += String.fromCharCode(10);
                }
                dataDTE += '========== CAMPOS PERSONALIZADOS' + String.fromCharCode(10);
                dataDTE += 'Monto Palabras                                   : ' + rpad(FuncionesService.numeroALetras((TotalPrecioSinIVA + TotalIVA)), 200, ' ') + String.fromCharCode(10);
                dataDTE += 'FolioSAP                                         : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Condicion de Pago                                : ' + rpad(CondicionPago, 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesSII-Acepta                         : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesSII-Reparo                         : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesSII-Rechazo                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesCliente-Acepta                     : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesCliente-Rechaza                    : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesReboteCorreo                       : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'PlantillaEnivioCorreoCliente                     : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'PlantillaEnvioCorreoInterno                      : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'CorreoPDF                                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'CorreoXML                                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'COLUMNAS_DETALLE                                 : 5' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_1                                : CODIGO ART.' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_1                                  : 4.0cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_1                                   : D6        ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_1                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_2                                : DESCRIPCION' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_2                                  : 11.1cm ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_2                                   : D26       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_2                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_3                                : CANTIDAD  ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_3                                  : 1.7cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_3                                   : D30       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_3                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_4                                : PRECIO UNIT.' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_4                                  : 1.8cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_4                                   : D46       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_4                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_5                                : VALOR TOTAL' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_5                                  : 2.0cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_5                                   : D88       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_5                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_6                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_6                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_6                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_6                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_7                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_7                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_7                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_7                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_8                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_8                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_8                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_8                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_9                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_9                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_9                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_9                             :  ' + String.fromCharCode(10);

                dataDTE += 'COLUMNA_DETALLE_10                               :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_10                                 :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_10                                  :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_10                            :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_11                               :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_11                                 :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_11                                  :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_11                            :  ' + String.fromCharCode(10);
                dataDTE += 'Imagen                                           : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'ImpresoraRemota                                  : ' + rpad('', 50, ' ') + String.fromCharCode(10);
                dataDTE += 'CopiasNormal                                     : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'CopiasCedibles                                   : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'OficinaSII                                       : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'TipoDetalle                                      : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Personalizado General                            : ' + rpad('', 80, ' ') + String.fromCharCode(10);

                dataDTE += 'XXX FIN DOCUMENTO' + String.fromCharCode(10);

            } catch (err) {

            }
            return dataDTE;



        }

        function lpad(input, length, padding) {
            while ((input = input.toString()).length + (padding = padding.toString()).length < length) {
                padding += padding;
            }
            return padding.substr(0, length - input.length) + input;
        }

        function rpad(input, length, padding) {
            while ((input = input.toString()).length + (padding = padding.toString()).length < length) {
                padding += padding;
            }
            return input + padding.substr(0, length - input.length);
        }

        function BuildDTEtxt(sharedData, $q, DocType, FEGeneralConfig) {
            var dataDTE = '';
            var deferred = $q.defer();
            var promise = deferred.promise;
            ModelService.get('Store', {
                sid: sharedData.receiving.voucher.info.storesid,
                cols: 'global_store_code,address1,address2,address3,address4,address5,phone1,phone2,store_name,store_code,store_number,udf4_string' // specify the columns to return from the DB
            }).then(function (dataStore) {
                var storeInfo = dataStore;

                var TaxPerc = 0;

                var ItemsInfo = sharedData.receiving.voucher.recvitem;
                angular.forEach(ItemsInfo, function (value, key) {
                    TaxPerc = value.taxperc;
                });
                dataDTE = getDTEtxt(DocType, FEGeneralConfig, sharedData.receiving.voucher.info, ItemsInfo, storeInfo, TaxPerc);

                deferred.resolve(dataDTE);




            },
                function () { deferred.reject('Error obteniendo la informaci\u00F3n de la Tienda'); });
            return promise;
        }


        if (SharedData.receiving.voucher.info.voutype == 1) //ES UN VOUCHER RETURN ENVIA A FEBOS
        {
            DocType = '52';
            waitingDialog.show('Documento requiere Autorizaci\u00F3n. Iniciando Proceso de Notificaci\u00F3n de  Documento Electr\u00F3nico');


            //BUSCANDO PARAMETROS GENERALES PARAEL PROCESO DE FACTURACION ELECTRONICA
            var FEGeneralConfig = '';
            ModelService.get('Customization', {
                filter: 'name,eq,VyVProxy',
                cols: 'configuration'
            }).then(function (config) {
                if (config.length > 0) {
                    FEGeneralConfig = config[0].configuration;
                    var URLUploadProcess = FEGeneralConfig.split(';')[3].split('=')[1].trim();
                    //LLAMAR AL SERVICIO DE LOGIN DE FEBOS
                    var reqSettings = {
                        url: "/v1/rest/callfebosfeLogin",
                        method: "GET",
                        dataType: "json",
                        params: { "value": DocType },
                        headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
                    };
                    $http(reqSettings).then(function (responseLogin) {
                        //var response = angular.fromJson(data.data);
                        if (responseLogin.status == 200) {
                            var data = responseLogin.data;
                            var febosLoginStatus = data.split(String.fromCharCode(165))[0].split(':')[1];

                            if (febosLoginStatus == "0") {
                                var token = data.split(String.fromCharCode(165))[1].split(':')[1];
                                var ui = data.split(String.fromCharCode(165))[2].split(':')[1];

                                //CONSTRUYENDO EL DTE
                                waitingDialog.show('Construyendo Documento Tributario Electr\u00F3nico . . .');

                                BuildDTEtxt(sharedData, $q, DocType, FEGeneralConfig)
                                    .then(function (dataDTE) {
                                        var reqUploadSettings = {
                                            url: "/v1/rest/callfebosfeUploadTxtDTE",
                                            method: "POST",
                                            dataType: "json",
                                            data: { "token": token, "uid": ui, "data": FuncionesService.b64EncodeUnicode(dataDTE), "internalID": SharedData.receiving.voucher.info.sid },
                                            headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
                                        };
                                        $http(reqUploadSettings).then(function (responseUpload) {
                                            if (responseUpload.status == 200) {
                                                var dataUpload = responseUpload.data;
                                                var febosUploadStatus = dataUpload.split(String.fromCharCode(165))[0].split(':')[1];
                                                if (febosUploadStatus == "0") {
                                                    var febosID = dataUpload.split(String.fromCharCode(165))[1].split(':')[1];
                                                    var FolioNo = dataUpload.split(String.fromCharCode(165))[2].split(':')[1];
                                                    var TED = "";
                                                    try {
                                                        TED = dataUpload.substring(dataUpload.indexOf("ted:") + 4).replace(/"/g, '""');
                                                    } catch{ }

                                                    waitingDialog.show('Documento electr\u00F3nico autorizado Folio: ' + FolioNo);
                                                    setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                                                    //HACER UPDATE EN PRISM
                                                    SharedData.receiving.voucher.info.trackingno = FolioNo;
                                                    deferred.resolve();
                                                }
                                                else {
                                                    var Error1 = '';
                                                    var Error2 = '';

                                                    try {
                                                        Error1 = 'Documento no autorizado: ' + dataUpload.split(String.fromCharCode(165))[1].split(':')[1];
                                                        Error2 = dataUpload.split(String.fromCharCode(165))[2].split(':')[1].replace(String.fromCharCode(163), ". (*) ");
                                                    } catch (error) { }

                                                    var modalOptions = {
                                                        closeButtonText: 'Cerrar',
                                                        headerText: 'Error',
                                                        bodyText1: Error1,
                                                        bodyText2: Error2
                                                    };
                                                    setTimeout(function () { waitingDialog.hide(); }, 0);
                                                    alertService.showModal({}, modalOptions)
                                                        .then(function (result) {
                                                            deferred.reject();
                                                        });
                                                    //waitingDialog.changetext('Documento no autorizado Error: ' + dataUpload.split('¥')[1].split(':')[1] + String.fromCharCode(10) + dataUpload.split('¥')[2].split(':')[1]);  



                                                }

                                            }
                                            else//estatuscode != 200
                                            {
                                                var modalOptions = {
                                                    closeButtonText: 'Cerrar',
                                                    headerText: 'Error',
                                                    bodyText1: 'Documento no autorizado: ' + dataUpload.split(String.fromCharCode(165))[1].split(':')[1],
                                                    bodyText2: ''
                                                };
                                                setTimeout(function () { waitingDialog.hide(); }, 0);
                                                alertService.showModal({}, modalOptions)
                                                    .then(function (result) {
                                                        deferred.reject();
                                                    });


                                            }


                                        }, function (errorLogin) {
                                            if (errorLogin.status == "555")//ERROR DEL PROXYAPP
                                            {
                                                setTimeout(function () { waitingDialog.hide(); }, 0);

                                                var modalOptions555 = {
                                                    closeButtonText: 'Cerrar',
                                                    headerText: 'Error',
                                                    bodyText1: 'Error: ' + errorLogin.data,
                                                    bodyText2: ''
                                                };
                                                setTimeout(function () { waitingDialog.hide(); }, 0);
                                                alertService.showModal({}, modalOptions555)
                                                    .then(function (result) {
                                                        deferred.reject();
                                                    });
                                            }
                                            else if (errorLogin.status == "501")//ERROR DEL PROXYAPP
                                            {
                                                setTimeout(function () { waitingDialog.hide(); }, 0);

                                                var modalOptions555 = {
                                                    closeButtonText: 'Cerrar',
                                                    headerText: 'Error',
                                                    bodyText1: 'Error: No hay comunicacion con la aplicacion Proxy. Por favor cierre el PRISM Proxy y la aplicacion UA PRISM Proxy y vuelva a iniciar.',
                                                    bodyText2: ''
                                                };
                                                setTimeout(function () { waitingDialog.hide(); }, 0);
                                                alertService.showModal({}, modalOptions555)
                                                    .then(function (result) {
                                                        deferred.reject();
                                                    });
                                            }
                                            else {
                                                setTimeout(function () { waitingDialog.hide(); }, 0);
                                                var modalOptions555 = {
                                                    closeButtonText: 'Cerrar',
                                                    headerText: 'Error',
                                                    bodyText1: 'Error: ' + errorLogin.statusTex,
                                                    bodyText2: ''
                                                };
                                                setTimeout(function () { waitingDialog.hide(); }, 0);
                                                alertService.showModal({}, modalOptions555)
                                                    .then(function (result) {
                                                        deferred.reject();
                                                    });
                                            }
                                        });


                                        setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                                    })
                                    .catch(function (err) {
                                        var modalOptions = {
                                            closeButtonText: 'Cerrar',
                                            headerText: 'Error',
                                            bodyText1: 'Error: ' + err,
                                            bodyText2: ''
                                        };
                                        setTimeout(function () { waitingDialog.hide(); }, 0);
                                        alertService.showModal({}, modalOptions)
                                            .then(function (result) {
                                                deferred.reject();
                                            });

                                    })

                            }
                            else {
                                waitingDialog.changetext('Error: ' + data.split(String.fromCharCode(165))[1].split(':')[1]);
                                setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);

                                deferred.reject();
                            }
                        }
                        else {
                            waitingDialog.changetext('Error: ' + responseLogin.data[0].errormsg + "(callfebosfeLogin). Verifique que este usando PRISM con Proxy");
                            setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);

                            deferred.reject();
                        }
                    }, function (errorLogin) {
                        if (errorLogin.status == "555")//ERROR DEL PROXYAPP
                        {
                            setTimeout(function () { waitingDialog.hide(); }, 0);

                            var modalOptions555 = {
                                closeButtonText: 'Cerrar',
                                headerText: 'Error',
                                bodyText1: 'Error: ' + errorLogin.data,
                                bodyText2: ''
                            };
                            setTimeout(function () { waitingDialog.hide(); }, 0);
                            alertService.showModal({}, modalOptions555)
                                .then(function (result) {
                                    deferred.reject();
                                });

                        }
                        else if (errorLogin.status == "501")//ERROR DEL PROXYAPP
                        {
                            setTimeout(function () { waitingDialog.hide(); }, 0);

                            var modalOptions555 = {
                                closeButtonText: 'Cerrar',
                                headerText: 'Error',
                                bodyText1: 'Error: No hay comunicacion con la aplicacion Proxy. Por favor cierre el PRISM Proxy y la aplicacion UA PRISM Proxy y vuelva a iniciar.',
                                bodyText2: ''
                            };
                            setTimeout(function () { waitingDialog.hide(); }, 0);
                            alertService.showModal({}, modalOptions555)
                                .then(function (result) {
                                    deferred.reject();
                                });
                        }
                        else {
                            setTimeout(function () { waitingDialog.hide(); }, 0);
                            var modalOptions555 = {
                                closeButtonText: 'Cerrar',
                                headerText: 'Error',
                                bodyText1: 'Error: ' + errorLogin.statusTex,
                                bodyText2: ''
                            };
                            setTimeout(function () { waitingDialog.hide(); }, 0);
                            alertService.showModal({}, modalOptions555)
                                .then(function (result) {
                                    deferred.reject();
                                });
                        }
                    });//FIN DE LLAMADA A LOGIN FEBOS




                } else {
                    setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                    alert('No ha podido encontrarse la configuraci\u00F3n para el Plugin de Facturaci\u00F3n Electr\u00F3nica');
                }
            });




        }
        else
            deferred.resolve(); //PROCESA EL VOUCHER DE FORMA NORMAL


        return deferred.promise;
    }

);

/**
 * ButtonHook corre antes de Print/Update de SLIP
 * Para enviar DTE 52 a FEBOS
 */
ButtonHooksManager.addHandler(['before_slipUpdateOnly', 'before_slipPrintUpdate'],
    function ($q, $uibModal, TransferSlip, alertService, ModelService2, ModelService, $http, FuncionesService) {
        var deferredSlip = $q.defer();
        var DocType = '';
        var secWaitBeforCloseMessage = 2000;
        // Declare variables for future use
        var transferSlip = TransferSlip;

        function getDTEtxt(DocType, FEGeneralConfig, EncFactura, DetalleFactura, storeInfo, TaxPerc, storeInfoDestino) {
            var dataDTE = '';

            var createdDate = new Date(EncFactura.postdate);
            try {
                var RutEmisor = FEGeneralConfig.split(';')[4].split('=')[1].trim();
                var RazonSocial = FEGeneralConfig.split(';')[5].split('=')[1].trim();
                var GiroEmisor = FEGeneralConfig.split(';')[6].split('=')[1].trim();
                //var Direccion = FEGeneralConfig.split(';')[7].split('=')[1].trim();
                //var Comuna = FEGeneralConfig.split(';')[8].split('=')[1].trim();
                //var Ciudad = FEGeneralConfig.split(';')[9].split('=')[1].trim();
                //var CodSucursal = FEGeneralConfig.split(';')[10].split('=')[1].trim();
                var ACTECO = FEGeneralConfig.split(';')[11].split('=')[1].trim();

                var CondicionPago = '';

                var blnClienteExtranjero = false;

                //var neto=(EncFactura.vousubtotal);
                //var total = EncFactura.voutotal;
                //var montoIVA = 0;
                var IVAPerc = TaxPerc;



                //var montoIVA = EncFactura.transaction_total_tax_amt; 


                dataDTE += 'XXX INICIO DOCUMENTO' + String.fromCharCode(10);
                dataDTE += '========== AREA IDENTIFICACION DEL DOCUMENTO' + String.fromCharCode(10);
                dataDTE += 'Tipo Documento Tributario Electronico            : ' + rpad(DocType, 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Folio Documento                                  : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                //dataDTE += 'Folio Documento                                  : ' + String.fromCharCode(10);
                dataDTE += 'Fecha de Emision                                 : ' + createdDate.getFullYear() + '-' + lpad(createdDate.getMonth() + 1, 2, '0') + '-' + lpad(createdDate.getDate(), 2, '0') + String.fromCharCode(10);
                dataDTE += 'Indicador de No Rebaja                           : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo de despacho                                 : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de traslado                            : ' + rpad('5', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo Impresion                                   : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de servicio                            : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de Montos Brutos                       : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Indicador de Montos Netos                        : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Forma de Pago                                    : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Forma de Pago Exportacion                        : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha de Cancelacion                             : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Cancelado                                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Saldo Insoluto                                   : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('', 68, ' ') + String.fromCharCode(10);
                dataDTE += 'Periodo Desde                                    : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Periodo Hasta                                    : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Medio de Pago                                    : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo de Cuenta de Pago                           : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Numero de Cuenta de Pago                         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Banco de Pago                                    : ' + rpad('', 40, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Terminos de Pago                          : ' + rpad('', 4, ' ') + String.fromCharCode(10);
                dataDTE += 'Glosa del Termino de Pago                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Dias del Termino de Pago                         : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha de Vencimiento                             : ' + createdDate.getFullYear() + '-' + lpad(createdDate.getMonth() + 1, 2, '0') + '-' + lpad(createdDate.getDate(), 2, '0') + String.fromCharCode(10);

                dataDTE += '========== AREA EMISOR' + String.fromCharCode(10);
                dataDTE += 'Rut emisor                                       : ' + rpad(RutEmisor, 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Razon Social Emisor                              : ' + rpad(RazonSocial, 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Giro Emisor                                      : ' + rpad(GiroEmisor, 80, ' ') + String.fromCharCode(10);
                dataDTE += 'Telefono                                         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Correo Emisor                                    : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'ACTECO                                           : ' + rpad(ACTECO, 27, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Emisor Traslado Excepcional               : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Folio Autorizacion                               : ' + rpad('', 5, ' ') + String.fromCharCode(10);
                dataDTE += 'Fecha Autorizacion                               : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion de origen emisor                       : ' + rpad(storeInfo[0].address1 + '  ' + storeInfo[0].address2, 60, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna de Origen Emisor                          : ' + rpad(storeInfo[0].address3, 20, ' ').toUpperCase() + String.fromCharCode(10);
                dataDTE += 'Ciudad de Origen Emisor                          : ' + rpad(storeInfo[0].address4, 20, ' ').toUpperCase() + String.fromCharCode(10);
                dataDTE += 'Nombre Sucursal                                  : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Sucursal                                  : ' + rpad(storeInfo[0].udf4_string, 9, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Adicional Sucursal                        : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Vendedor                                  : ' + rpad('', 60, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional del Emisor               : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Mandante                                     : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += '========== AREA RECEPTOR' + String.fromCharCode(10);
                dataDTE += 'Rut Receptor                                     : ' + rpad(RutEmisor, 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo interno Receptor                          : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre o Razon Social Receptor                   : ' + rpad(RazonSocial, 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Numero Identificador Receptor Extranjero         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Nacionalidad del Receptor Extranjero             : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional Receptor Extranjero      : ' + rpad('', 21, ' ') + String.fromCharCode(10);
                dataDTE += 'Giro del negocio del receptor                    : ' + rpad(GiroEmisor, 40, ' ') + String.fromCharCode(10);
                dataDTE += 'Contacto                                         : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'Correo Receptor                                  : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion Receptor                               : ' + rpad(storeInfoDestino[0].address1, 70, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna Receptor                                  : ' + rpad(storeInfoDestino[0].address3, 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Ciudad Receptor                                  : ' + rpad(storeInfoDestino[0].address4, 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion Postal Receptor                        : ' + rpad('', 70, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna Postal Receptor                           : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Ciudad Postal Receptor                           : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Solicitante de Factura                       : ' + rpad('', 10, ' ') + String.fromCharCode(10);

                dataDTE += '========== AREA TRANSPORTES' + String.fromCharCode(10);
                dataDTE += 'Patente                                          : ' + rpad('', 8, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Transportista                                : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Rut Chofer                                       : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre Chofer                                    : ' + rpad('', 30, ' ') + String.fromCharCode(10);
                dataDTE += 'Direccion Destino                                : ' + rpad('', 70, ' ') + String.fromCharCode(10);
                dataDTE += 'Comuna Destino                                   : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Ciudad Destino                                   : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Modalidad De Ventas                              : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Clausula de Venta Exportacion                    : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Clausula de Venta Exportacion              : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Via de Transporte                                : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre del Medio de Transporte                   : ' + rpad('', 40, ' ') + String.fromCharCode(10);
                dataDTE += 'RUT Compania de Transporte                       : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Nombre Compania de Transporte                    : ' + rpad('', 40, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificacion Adicional Compania de Transporte  : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Booking                                          : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Operador                                         : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Puerto de Embarque                               : ' + rpad('', 4, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional Puerto de Embarque       : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Puerto Desembarque                               : ' + rpad('', 4, ' ') + String.fromCharCode(10);
                dataDTE += 'Identificador Adicional Puerto de Desembarque    : ' + rpad('', 20, ' ') + String.fromCharCode(10);
                dataDTE += 'Tara                                             : ' + rpad('', 7, ' ') + String.fromCharCode(10);
                dataDTE += 'Unidad de Medida Tara                            : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Peso Bruto                                 : ' + rpad('', 12, ' ') + String.fromCharCode(10);
                dataDTE += 'Unidad de Peso Bruto                             : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Peso Neto                                  : ' + rpad('', 12, ' ') + String.fromCharCode(10);
                dataDTE += 'Unidad de Peso Neto                              : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Items                                      : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Total Bultos                                     : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Informacion de Bultos                            : ' + rpad('', 383, ' ') + String.fromCharCode(10);
                dataDTE += 'Flete                                            : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Seguro                                           : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Pais Receptor                             : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Pais Destino                              : ' + rpad('', 3, ' ') + String.fromCharCode(10);

                var TotalPrecioSinIVA = 0;
                var TotalIVA = 0;

                var detalleDTE = '';
                var contadorDetalle = 0;
                angular.forEach(DetalleFactura, function (value, key) {
                    contadorDetalle += 1;
                    detalleDTE += rpad('', 1, ' ');
                    detalleDTE += rpad('', 3, ' ');
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO MINERA
                    detalleDTE += rpad('', 35, ' ');
                    detalleDTE += rpad('ALU', 10, ' '); //TIPO CODIGO
                    detalleDTE += rpad(value.alu, 35, ' ');
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO
                    detalleDTE += rpad('', 35, ' ');
                    detalleDTE += rpad('', 2, ' ');//ITEM ESPECTACULO
                    detalleDTE += rpad('', 10, ' ');//RUT MANDANTE
                    detalleDTE += rpad('', 6, ' ');//FOLIO TCKET
                    detalleDTE += rpad('', 10, ' ');//FECHA TCKET
                    detalleDTE += rpad('', 80, ' ');//NOMBRE EVENTO
                    detalleDTE += rpad('', 10, ' ');//TIPO TICKET
                    detalleDTE += rpad('', 5, ' ');//CODIGO EVENTO
                    detalleDTE += rpad('', 16, ' ');//FECHA Y HORA DE EVENTO
                    detalleDTE += rpad('', 80, ' ');//LUGAR DEL EVENTO
                    detalleDTE += rpad('', 20, ' ');//UBICACION DEL EVENTO
                    detalleDTE += rpad('', 3, ' ');//FILA UBICACION
                    detalleDTE += rpad('', 3, ' ');//ASIENTO UBICACION
                    detalleDTE += rpad('', 1, ' ');//INDICADOR AGENTE RETENEDOR
                    detalleDTE += rpad('', 18, ' ');//MONTO BASE FAENAMIENTO
                    detalleDTE += rpad('', 18, ' ');//MONTO BASE MARGENES
                    detalleDTE += rpad('', 18, ' ');//PRECIO UNITARIO NETO CONSUMIDOR FINAL
                    try {
                        if (value.description3 != null)
                            if (value.description3.trim() != "")
                                detalleDTE += rpad(value.description3, 80, ' ');//NOMBRE ITEM
                            else
                                detalleDTE += rpad(value.alu, 80, ' ');//NOMBRE ITEM
                        else
                            detalleDTE += rpad(value.alu, 80, ' ');//NOMBRE ITEM
                    } catch (e) {
                        detalleDTE += rpad(value.alu, 80, ' ');//NOMBRE ITEM
                    }
                    try {
                        detalleDTE += rpad(value.description4, 1000, ' ');//DESCRIPCION ITEM
                    } catch (e) {
                        detalleDTE += rpad('', 1000, ' ');//NOMBRE ITEM
                    }
                    detalleDTE += rpad('', 18, ' ');//CANTIDAD DE REFERENCIA
                    detalleDTE += rpad('', 4, ' ');//UNIDAD DE REFERENCIA
                    detalleDTE += rpad('', 18, ' ');//PRECIO DE REFERENCIA
                    detalleDTE += rpad(FuncionesService.formatDecimal(value.qty, 4), 18, ' ');//CANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 18, ' ');//SUBCANTIDAD DISTRIBUIDA
                    detalleDTE += rpad('', 35, ' ');//CODIGO SUBCANTIDAD
                    detalleDTE += rpad('', 10, ' ');//TIPO CODIGO SUBCANTIDAD
                    detalleDTE += rpad(FuncionesService.formatDecimalWithOutRound(value.price - (value.price * (value.taxperc / 100)), 4), 18, ' ');//PRECIO UNITARIO  PRECIO SIN IVA
                    detalleDTE += rpad('', 10, ' ');//FECHA ELABORACION DEL ITEM
                    detalleDTE += rpad('', 10, ' ');//FECHA DE VENCIMIENTO
                    detalleDTE += rpad('', 4, ' ');//UNIDAD DE MEDIDA
                    detalleDTE += rpad('', 18, ' ');//PRECIO OTRA MONEDA 
                    detalleDTE += rpad('', 3, ' ');//MONEDA
                    detalleDTE += rpad('', 10, ' ');//FACTOR DE CONVERSION
                    detalleDTE += rpad('', 18, ' ');//DESCUENTO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//RECARGO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//VALOR ITEM OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//PRECIO OTRA MONEDA
                    detalleDTE += rpad('', 3, ' ');//MONEDA
                    detalleDTE += rpad('', 10, ' ');//FACTOR DE CONVERSION
                    detalleDTE += rpad('', 18, ' ');//DESCUENTO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//RECARGO OTRA MONEDA
                    detalleDTE += rpad('', 18, ' ');//VALOR ITEM OTRA MONEDA
                    detalleDTE += rpad('', 5, ' ');//PORCENTAJE DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//MONTO DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 1, ' ');//TIPO DESCUENTO
                    detalleDTE += rpad('', 18, ' ');//VALOR DESCUENTO
                    detalleDTE += rpad('', 5, ' ');//PORCENTAJE DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//MONTO DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 1, ' ');//TIPO DE RECARGO
                    detalleDTE += rpad('', 18, ' ');//VALOR DE RECARGO
                    detalleDTE += rpad('', 6, ' ');//CODIGO IMPUESTO ADICIONAL
                    detalleDTE += rpad('', 6, ' ');//CODIGO IMPUESTO ADICIONAL
                    detalleDTE += rpad(Math.round((value.price - (value.price * (value.taxperc / 100))) * value.qty), 18, ' ');//MONTO ITEM  - NO PERMITE DECIMALES
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 30, ' ');//CAMPO PERSONALIZADO DETALLE
                    detalleDTE += rpad('', 5000, ' ');//DESCRIPCION EXTENDIDA
                    detalleDTE += String.fromCharCode(10);
                    TotalPrecioSinIVA += (value.price - (value.price * (value.taxperc / 100))) * value.qty;
                    TotalIVA += value.price * (value.taxperc / 100) * value.qty;
                });
                for (i = contadorDetalle; i < 30; i++) {
                    detalleDTE += String.fromCharCode(10);
                }


                dataDTE += '========== AREA TOTALES' + String.fromCharCode(10);
                dataDTE += 'Tipo Moneda Transaccion                          : ' + rpad('', 15, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Neto                                       : ' + rpad(Math.round(TotalPrecioSinIVA), 18, ' ') + String.fromCharCode(10); //TOTAL SIN IVA
                dataDTE += 'Monto Exento                                     : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Base Faenamiento de Carne                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Base de Margen de  Comercializacion        : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Tasa IVA                                         : ' + rpad(IVAPerc, 5, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA                                              : ' + rpad(Math.round(TotalIVA), 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Iva Propio                                       : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Iva terceros                                     : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('', 26, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA no Retenido                                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Credito Especial Emp. Constructoras              : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Garantia Deposito Envases                        : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor Neto Comisiones                            : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor Exento Comisiones                          : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA Comisiones                                   : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Total                                      : ' + rpad(Math.round(TotalPrecioSinIVA + TotalIVA), 18, ' ') + String.fromCharCode(10);//TOTAL CON IVA
                dataDTE += 'Monto No Facturable                              : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Periodo                                    : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Saldo Anterior                                   : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor a Pagar                                    : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += '========== OTRA MONEDA' + String.fromCharCode(10);
                dataDTE += 'Tipo Moneda                                      : ' + rpad('', 15, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo Cambio                                      : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Neto Otra Moneda                           : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Exento Otra Moneda                         : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Base Faenamiento de Carne Otra Moneda      : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Margen Comerc. Otra Moneda                 : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA Otra Moneda                                  : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Tipo Imp. Otra Moneda                            : ' + rpad('', 3, ' ') + String.fromCharCode(10);
                dataDTE += 'Tasa Imp. Otra Moneda                            : ' + rpad('', 5, ' ') + String.fromCharCode(10);
                dataDTE += 'Valor Imp. Otra Moneda                           : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'IVA No Retenido Otra Moneda                      : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += 'Monto Total Otra Moneda                          : ' + rpad('', 18, ' ') + String.fromCharCode(10);
                dataDTE += '========== DETALLE DE PRODUCTOS Y SERVICIOS' + String.fromCharCode(10);

                // AGREGANO DETTALE AL DTE          
                dataDTE += detalleDTE;
                dataDTE += '========== FIN DETALLE' + String.fromCharCode(10);
                //FIN DETALLE DTE

                dataDTE += '========== SUB TOTALES INFORMATIVO' + String.fromCharCode(10);

                var subTotalesInformativo = '';
                subTotalesInformativo += rpad('', 2, ' ');//NUMERO SUB TOTAL INFORMATIVO
                subTotalesInformativo += rpad('', 40, ' ');//GLOSA
                subTotalesInformativo += rpad('', 2, ' ');//ORDEN
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL NETO
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL IVA
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL IMP ADICIONAL
                subTotalesInformativo += rpad('', 18, ' ');//SUBTOTAL EXENTO
                subTotalesInformativo += rpad('', 18, ' ');//VALOR SUBTOTAL
                subTotalesInformativo += rpad('', 2, ' ');//LINEAS
                for (i = 1; i <= 20; i++) {
                    subTotalesInformativo += String.fromCharCode(10);
                }

                dataDTE += subTotalesInformativo;
                dataDTE += '========== DESCUENTOS Y RECARGOS' + String.fromCharCode(10);

                var descuentoGlobal = '';
                if (EncFactura.discamt > 0) {
                    descuentoGlobal += 'D';//TIPO MOVIMIENTO;
                    descuentoGlobal += rpad('DESCUENTO', 45, ' ');//GLOSA MOVIMIENTO;
                    descuentoGlobal += '$';//TIPO VALOR;
                    descuentoGlobal += rpad(EncFactura.discamt, 18, ' ');//VALOR;
                    descuentoGlobal += rpad('', 1, ' ');//INDICADOR EXENCION;
                }
                for (i = 1; i <= 20; i++) {
                    descuentoGlobal += String.fromCharCode(10);
                }
                dataDTE += descuentoGlobal;
                dataDTE += '========== INFORMACION DE REFERENCIA' + String.fromCharCode(10);

                var infoReferencia = ''; //DEVOLUCIONES

                for (i = 1; i <= 40; i++) {
                    infoReferencia += String.fromCharCode(10);
                }
                dataDTE += infoReferencia;
                dataDTE += '========== COMISIONES Y OTROS CARGOS' + String.fromCharCode(10);
                for (i = 1; i <= 20; i++) {
                    dataDTE += String.fromCharCode(10);
                }
                dataDTE += '========== CAMPOS PERSONALIZADOS' + String.fromCharCode(10);
                dataDTE += 'Monto Palabras                                   : ' + rpad(FuncionesService.numeroALetras((TotalPrecioSinIVA + TotalIVA)), 200, ' ') + String.fromCharCode(10);
                dataDTE += 'FolioSAP                                         : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'Condicion de Pago                                : ' + rpad(CondicionPago, 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesSII-Acepta                         : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesSII-Reparo                         : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesSII-Rechazo                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesCliente-Acepta                     : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesCliente-Rechaza                    : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'NotificacionesReboteCorreo                       : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'PlantillaEnivioCorreoCliente                     : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'PlantillaEnvioCorreoInterno                      : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'CorreoPDF                                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'CorreoXML                                        : ' + rpad('', 100, ' ') + String.fromCharCode(10);
                dataDTE += 'COLUMNAS_DETALLE                                 : 5' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_1                                : CODIGO ART.' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_1                                  : 4.0cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_1                                   : D6        ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_1                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_2                                : DESCRIPCION' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_2                                  : 11.1cm ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_2                                   : D26       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_2                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_3                                : CANTIDAD  ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_3                                  : 1.7cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_3                                   : D30       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_3                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_4                                : PRECIO UNIT.' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_4                                  : 1.8cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_4                                   : D46       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_4                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_5                                : VALOR TOTAL' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_5                                  : 2.0cm  ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_5                                   : D88       ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_5                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_6                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_6                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_6                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_6                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_7                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_7                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_7                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_7                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_8                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_8                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_8                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_8                             :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_9                                :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_9                                  :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_9                                   :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_9                             :  ' + String.fromCharCode(10);

                dataDTE += 'COLUMNA_DETALLE_10                               :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_10                                 :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_10                                  :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_10                            :  ' + String.fromCharCode(10);
                dataDTE += 'COLUMNA_DETALLE_11                               :           ' + String.fromCharCode(10);
                dataDTE += 'ANCHO_COLUMNA_11                                 :        ' + String.fromCharCode(10);
                dataDTE += 'DATO_COLUMNA_11                                  :           ' + String.fromCharCode(10);
                dataDTE += 'ALINEACION_COLUMNA_11                            :  ' + String.fromCharCode(10);
                dataDTE += 'Imagen                                           : ' + rpad('', 10, ' ') + String.fromCharCode(10);
                dataDTE += 'ImpresoraRemota                                  : ' + rpad('', 50, ' ') + String.fromCharCode(10);
                dataDTE += 'CopiasNormal                                     : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'CopiasCedibles                                   : ' + rpad('', 2, ' ') + String.fromCharCode(10);
                dataDTE += 'OficinaSII                                       : ' + rpad('', 80, ' ') + String.fromCharCode(10);
                dataDTE += 'TipoDetalle                                      : ' + rpad('', 1, ' ') + String.fromCharCode(10);
                dataDTE += 'Personalizado General                            : ' + rpad('', 80, ' ') + String.fromCharCode(10);

                dataDTE += 'XXX FIN DOCUMENTO' + String.fromCharCode(10);

            } catch (err) {

            }
            return dataDTE;



        }

        function lpad(input, length, padding) {
            if (input.length > length)
                input = input.substring(0, length);
            while ((input = input.toString()).length + (padding = padding.toString()).length < length) {
                padding += padding;
            }
            return padding.substr(0, length - input.length) + input;
        }

        function rpad(input, length, padding) {
            if (input.length > length)
                input = input.substring(0, length);
            while ((input = input.toString()).length + (padding = padding.toString()).length < length) {
                padding += padding;
            }
            return input + padding.substr(0, length - input.length);
        }

        function BuildDTEtxt(transferSlip, $q, DocType, FEGeneralConfig) {
            var dataDTE = '';
            var deferredSlip = $q.defer();
            var promise = deferredSlip.promise;
            ModelService.get('Store', {
                sid: transferSlip.slip.origstoresid,
                cols: 'global_store_code,address1,address2,address3,address4,address5,phone1,phone2,store_name,store_code,store_number,udf4_string' // specify the columns to return from the DB
            }).then(function (dataStore) {
                var storeInfo = dataStore;

                ModelService.get('Store', {
                    sid: transferSlip.slip.instoresid,
                    cols: 'global_store_code,address1,address2,address3,address4,address5,phone1,phone2,store_name,store_code,store_number,udf4_string' // specify the columns to return from the DB
                }).then(function (dataStoreDestino) {
                    var storeInfoDestino = dataStoreDestino;

                    var TaxPerc = 0;

                    var ItemsInfo = transferSlip.Items;
                    angular.forEach(ItemsInfo, function (value, key) {
                        TaxPerc = value.taxperc;
                    });
                    dataDTE = getDTEtxt(DocType, FEGeneralConfig, transferSlip.slip, ItemsInfo, storeInfo, TaxPerc, storeInfoDestino);

                    deferredSlip.resolve(dataDTE);

                },
                    function () { deferredSlip.reject('Error obteniendo la informaci\u00F3n de la Tienda Destino'); });


            },
                function () { deferredSlip.reject('Error obteniendo la informaci\u00F3n de la Tienda'); });
            return promise;
        }



        DocType = '52';


        var blnSendFEBOS = true;

        ModelService2.get('Transferslip', { sid: transferSlip.slip.sid, cols: 'trackingno' })
            .then(function (slipT) {
                var slipTrackingNo = slipT[0].trackingno;

                if (slipTrackingNo != null) {
                    if (slipTrackingNo.trim() != '')
                        blnSendFEBOS = false;
                }

                if (blnSendFEBOS == false) {
                    waitingDialog.show('Documento ya tiene un Nro de Folio Asignado. Guardando documento con Folio: ' + slipTrackingNo);
                    setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                    deferredSlip.resolve();

                }
                else {
                    waitingDialog.show('Documento requiere Autorizaci\u00F3n. Iniciando Proceso de Notificaci\u00F3n de  Documento Electr\u00F3nico');


                    //BUSCANDO PARAMETROS GENERALES PARAEL PROCESO DE FACTURACION ELECTRONICA
                    var FEGeneralConfig = '';
                    ModelService.get('Customization', {
                        filter: 'name,eq,VyVProxy',
                        cols: 'configuration'
                    }).then(function (config) {
                        if (config.length > 0) {
                            FEGeneralConfig = config[0].configuration;
                            var URLUploadProcess = FEGeneralConfig.split(';')[3].split('=')[1].trim();
                            //LLAMAR AL SERVICIO DE LOGIN DE FEBOS
                            var reqSettings = {
                                url: "/v1/rest/callfebosfeLogin",
                                method: "GET",
                                dataType: "json",
                                params: { "value": DocType },
                                headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
                            };
                            $http(reqSettings).then(function (responseLogin) {
                                //var response = angular.fromJson(data.data);
                                if (responseLogin.status == 200) {
                                    var data = responseLogin.data;
                                    var febosLoginStatus = data.split(String.fromCharCode(165))[0].split(':')[1];

                                    if (febosLoginStatus == "0") {
                                        var token = data.split(String.fromCharCode(165))[1].split(':')[1];
                                        var ui = data.split(String.fromCharCode(165))[2].split(':')[1];

                                        //CONSTRUYENDO EL DTE
                                        waitingDialog.show('Construyendo Documento Tributario Electr\u00F3nico . . .');

                                        BuildDTEtxt(transferSlip, $q, DocType, FEGeneralConfig)
                                            .then(function (dataDTE) {
                                                var reqUploadSettings = {
                                                    url: "/v1/rest/callfebosfeUploadTxtDTE",
                                                    method: "POST",
                                                    dataType: "json",
                                                    data: { "token": token, "uid": ui, "data": FuncionesService.b64EncodeUnicode(dataDTE), "internalID": transferSlip.slip.sid },
                                                    headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
                                                };
                                                $http(reqUploadSettings).then(function (responseUpload) {

                                                    if (responseUpload.status == 200) {
                                                        var dataUpload = responseUpload.data;
                                                        var febosUploadStatus = dataUpload.split(String.fromCharCode(165))[0].split(':')[1];
                                                        if (febosUploadStatus == "0") {
                                                            var febosID = dataUpload.split(String.fromCharCode(165))[1].split(':')[1];
                                                            var FolioNo = dataUpload.split(String.fromCharCode(165))[2].split(':')[1];
                                                            var TED = "";
                                                            try {
                                                                TED = dataUpload.substring(dataUpload.indexOf("ted:") + 4).replace(/"/g, '""');
                                                            } catch{ }

                                                            waitingDialog.show('Documento electr\u00F3nico autorizado Folio: ' + FolioNo);
                                                            setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);

                                                            //HACER UPDATE EN PRISM
                                                            ModelService2.get('Transferslip', { sid: transferSlip.slip.sid, cols: '*' })
                                                                .then(function (slipDoc) {
                                                                    var slip = slipDoc[0];
                                                                    slip.trackingno = FolioNo;
                                                                    slip.save();

                                                                    ModelService2.get('Transferslip', { sid: transferSlip.slip.sid, cols: '*' })
                                                                        .then(function (slipDoc) {
                                                                            deferredSlip.resolve();
                                                                        });

                                                                },
                                                                    function () {
                                                                        deferredSlip.reject('Error actualizando la información del documento');
                                                                    });
                                                            //FIN UPDATE

                                                        }
                                                        else {


                                                            var Error1 = '';
                                                            var Error2 = '';

                                                            try {
                                                                Error1 = 'Documento no autorizado: ' + dataUpload.split(String.fromCharCode(165))[1].split(':')[1];
                                                                Error2 = dataUpload.split(String.fromCharCode(165))[2].split(':')[1].replace(String.fromCharCode(163), ". (*) ");
                                                            } catch (error) { }

                                                            var modalOptions = {
                                                                closeButtonText: 'Cerrar',
                                                                headerText: 'Error',
                                                                bodyText1: Error1,
                                                                bodyText2: Error2
                                                            };
                                                            setTimeout(function () { waitingDialog.hide(); }, 0);
                                                            alertService.showModal({}, modalOptions)
                                                                .then(function (result) {
                                                                    deferredSlip.reject();
                                                                });
                                                            //waitingDialog.changetext('Documento no autorizado Error: ' + dataUpload.split('¥')[1].split(':')[1] + String.fromCharCode(10) + dataUpload.split('¥')[2].split(':')[1]);  



                                                        }

                                                    }
                                                    else//estatuscode != 200
                                                    {


                                                        var modalOptions = {
                                                            closeButtonText: 'Cerrar',
                                                            headerText: 'Error',
                                                            bodyText1: 'Documento no autorizado: ' + dataUpload.split(String.fromCharCode(165))[1].split(':')[1],
                                                            bodyText2: ''
                                                        };
                                                        setTimeout(function () { waitingDialog.hide(); }, 0);
                                                        alertService.showModal({}, modalOptions)
                                                            .then(function (result) {
                                                                deferredSlip.reject();
                                                            });


                                                    }

                                                }, function (errorLogin) {
                                                    if (errorLogin.status == "555")//ERROR DEL PROXYAPP
                                                    {
                                                        setTimeout(function () { waitingDialog.hide(); }, 0);

                                                        var modalOptions555 = {
                                                            closeButtonText: 'Cerrar',
                                                            headerText: 'Error',
                                                            bodyText1: 'Error: ' + errorLogin.data,
                                                            bodyText2: ''
                                                        };
                                                        setTimeout(function () { waitingDialog.hide(); }, 0);
                                                        alertService.showModal({}, modalOptions555)
                                                            .then(function (result) {
                                                                deferredSlip.reject();
                                                            });
                                                    }
                                                    else if (errorLogin.status == "501")//ERROR DEL PROXYAPP
                                                    {
                                                        setTimeout(function () { waitingDialog.hide(); }, 0);

                                                        var modalOptions555 = {
                                                            closeButtonText: 'Cerrar',
                                                            headerText: 'Error',
                                                            bodyText1: 'Error: No hay comunicacion con la aplicacion Proxy. Por favor cierre el PRISM Proxy y la aplicacion UA PRISM Proxy y vuelva a iniciar.',
                                                            bodyText2: ''
                                                        };
                                                        setTimeout(function () { waitingDialog.hide(); }, 0);
                                                        alertService.showModal({}, modalOptions555)
                                                            .then(function (result) {
                                                                deferredSlip.reject();
                                                            });
                                                    }
                                                    else {
                                                        setTimeout(function () { waitingDialog.hide(); }, 0);
                                                        var modalOptions555 = {
                                                            closeButtonText: 'Cerrar',
                                                            headerText: 'Error',
                                                            bodyText1: 'Error: ' + errorLogin.statusTex,
                                                            bodyText2: ''
                                                        };
                                                        setTimeout(function () { waitingDialog.hide(); }, 0);
                                                        alertService.showModal({}, modalOptions555)
                                                            .then(function (result) {
                                                                deferredSlip.reject();
                                                            });
                                                    }
                                                });


                                                setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                                            })
                                            .catch(function (err) {
                                                var modalOptions = {
                                                    closeButtonText: 'Cerrar',
                                                    headerText: 'Error',
                                                    bodyText1: 'Error: ' + err,
                                                    bodyText2: ''
                                                };
                                                setTimeout(function () { waitingDialog.hide(); }, 0);
                                                alertService.showModal({}, modalOptions)
                                                    .then(function (result) {
                                                        deferredSlip.reject();
                                                    });

                                            })

                                    }
                                    else {
                                        waitingDialog.changetext('Error: ' + data.split(String.fromCharCode(165))[1].split(':')[1]);
                                        setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);

                                        deferredSlip.reject();
                                    }
                                }
                                else {
                                    waitingDialog.changetext('Error: ' + responseLogin.data[0].errormsg + "(callfebosfeLogin). Verifique que este usando PRISM con Proxy");
                                    setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);

                                    deferredSlip.reject();
                                }
                            }, function (errorLogin) {
                                if (errorLogin.status == "555")//ERROR DEL PROXYAPP
                                {
                                    setTimeout(function () { waitingDialog.hide(); }, 0);

                                    var modalOptions555 = {
                                        closeButtonText: 'Cerrar',
                                        headerText: 'Error',
                                        bodyText1: 'Error: ' + errorLogin.data,
                                        bodyText2: ''
                                    };
                                    setTimeout(function () { waitingDialog.hide(); }, 0);
                                    alertService.showModal({}, modalOptions555)
                                        .then(function (result) {
                                            deferredSlip.reject();
                                        });

                                }
                                else if (errorLogin.status == "501")//ERROR DEL PROXYAPP
                                {
                                    setTimeout(function () { waitingDialog.hide(); }, 0);

                                    var modalOptions555 = {
                                        closeButtonText: 'Cerrar',
                                        headerText: 'Error',
                                        bodyText1: 'Error: No hay comunicacion con la aplicacion Proxy. Por favor cierre el PRISM Proxy y la aplicacion UA PRISM Proxy y vuelva a iniciar.',
                                        bodyText2: ''
                                    };
                                    setTimeout(function () { waitingDialog.hide(); }, 0);
                                    alertService.showModal({}, modalOptions555)
                                        .then(function (result) {
                                            deferredSlip.reject();
                                        });
                                }
                                else {
                                    setTimeout(function () { waitingDialog.hide(); }, 0);
                                    var modalOptions555 = {
                                        closeButtonText: 'Cerrar',
                                        headerText: 'Error',
                                        bodyText1: 'Error: ' + errorLogin.statusTex,
                                        bodyText2: ''
                                    };
                                    setTimeout(function () { waitingDialog.hide(); }, 0);
                                    alertService.showModal({}, modalOptions555)
                                        .then(function (result) {
                                            deferredSlip.reject();
                                        });
                                }
                            });//FIN DE LLAMADA A LOGIN FEBOS




                        } else {
                            setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                            alert('No ha podido encontrarse la configuraci\u00F3n para el Plugin de Facturaci\u00F3n Electr\u00F3nica');
                        }

                    });

                }
            });


        


        return deferredSlip.promise;
    }

);