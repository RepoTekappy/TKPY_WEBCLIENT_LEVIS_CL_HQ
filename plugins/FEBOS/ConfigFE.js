/**
 * ButtonHook corre antes de Print/Update de Document
 * Procesa de forma especial los documentReturn
 * Para enviar DTE a FEBOS
 */
ButtonHooksManager.addHandler(['before_navPosTenderUpdateOnly','before_navPosTenderPrintUpdate'],
  function($q, $uibModal,$log, ExternalDataService,alertService,ModelService,$http,FuncionesService,modalNCReqInfService) {
	var deferred = $q.defer();
	   scope = ExternalDataService.scope; 

	   var x2js = new X2JS();
	   var blnNotificar=false;
	   var DocType='';
	   var secWaitBeforCloseMessage=2000;
	   var Comment1='';
	   var infoFCOriginalNC='';
	   var blnBuscarInfoFCOriginalNC=false;
	
	function getDTEtxt(DocType,FEGeneralConfig,EncFactura,customerInfo,DetalleFactura,tendersInfo,storeInfo,returnInfo,customerCountryInfo){
       var dataDTE='';
       var blnCasoInvcCero=false;
       var createdDate = new Date(EncFactura.created_datetime);
       try 
       {
           var RutEmisor = FEGeneralConfig.split(';')[4].split('=')[1].trim();
           var RazonSocial = FEGeneralConfig.split(';')[5].split('=')[1].trim();
           var GiroEmisor = FEGeneralConfig.split(';')[6].split('=')[1].trim();
           //var Direccion = FEGeneralConfig.split(';')[7].split('=')[1].trim();
           //var Comuna = FEGeneralConfig.split(';')[8].split('=')[1].trim();
           //var Ciudad = FEGeneralConfig.split(';')[9].split('=')[1].trim();
           //var CodSucursal = FEGeneralConfig.split(';')[10].split('=')[1].trim();
           var ACTECO = FEGeneralConfig.split(';')[11].split('=')[1].trim();
           var GeneraFacturaTurista = "N";
           try {
               GeneraFacturaTurista = FEGeneralConfig.split(';')[12].split('=')[1].trim();
           } catch (e) { }


           var CondicionPago='';
           angular.forEach(tendersInfo,function (value, key){
               if ((value.tender_type==0) || (value.tender_type==11))
                   CondicionPago='EFECTIVO';
               else
                   CondicionPago='TARJETA DE CREDITO';
           });

           var blnClienteExtranjero=false;
           if (GeneraFacturaTurista.toUpperCase() == "S") {
               if (DocType=="33")
               {
                   if (customerInfo!='')
                   {
                        if((customerCountryInfo!="") || (customerInfo[0].udffield03!="") )
                            if((customerCountryInfo.toUpperCase()!="CHL") || (customerInfo[0].udffield03.toUpperCase()=="PASAPORTE") )
                                blnClienteExtranjero=true;
                   }
               }
           }
           var neto=(EncFactura.transaction_total_amt - EncFactura.transaction_total_tax_amt);
           var total = EncFactura.transaction_total_amt;
           var montoIVA = EncFactura.transaction_total_tax_amt; 
           var tasaIVA = EncFactura.tax_area_percent; 
           var montoExento ='';
           var indicadorServicio='';
           if (EncFactura.receipt_type==1)
           {
               neto = neto * -1;
               total = total * -1;
               montoIVA= montoIVA * -1;
           }
           if (total==0)
           {
               blnCasoInvcCero=true;
               total = 1;
               tasaIVA='';
               montoIVA='';
               montoExento=0;
               indicadorServicio='3';
           }
               

           dataDTE += 'XXX INICIO DOCUMENTO' + String.fromCharCode(10);
           dataDTE += '========== AREA IDENTIFICACION DEL DOCUMENTO' + String.fromCharCode(10);
           dataDTE += 'Tipo Documento Tributario Electronico            : ' + rpad(DocType,3,' ') + String.fromCharCode(10);
           dataDTE += 'Folio Documento                                  : ' + rpad('',10,' ') + String.fromCharCode(10);
           //dataDTE += 'Folio Documento                                  : ' + String.fromCharCode(10);
           dataDTE += 'Fecha de Emision                                 : ' + createdDate.getFullYear() + '-' + lpad(createdDate.getMonth()+1,2,'0') + '-' + lpad(createdDate.getDate(),2,'0') + String.fromCharCode(10);
           dataDTE += 'Indicador de No Rebaja                           : ' + rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Tipo de despacho                                 : ' + rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Indicador de traslado                            : ' + rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Tipo Impresion                                   : ' + rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Indicador de servicio                            : ' + rpad(indicadorServicio,1,' ') + String.fromCharCode(10);
           dataDTE += 'Indicador de Montos Brutos                       : ' + rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Indicador de Montos Netos                        : ' + rpad('2',1,' ') + String.fromCharCode(10);
		   //dataDTE += 'Indicador de Montos Netos                        : ' + rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Forma de Pago                                    : ' + rpad('',3,' ') + String.fromCharCode(10);
           dataDTE += 'Forma de Pago Exportacion                        : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Fecha de Cancelacion                             : ' + rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Cancelado                                  : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Saldo Insoluto                                   : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('',68,' ') + String.fromCharCode(10);
           dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('',68,' ') + String.fromCharCode(10);
           dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('',68,' ') + String.fromCharCode(10);
           dataDTE += 'Fecha Monto y Glosa                              : ' + rpad('',68,' ') + String.fromCharCode(10);
           dataDTE += 'Periodo Desde                                    : ' + rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'Periodo Hasta                                    : ' + rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'Medio de Pago                                    : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Tipo de Cuenta de Pago                           : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Numero de Cuenta de Pago                         : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Banco de Pago                                    : ' + rpad('',40,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Terminos de Pago                          : ' + rpad('',4,' ') + String.fromCharCode(10);
           dataDTE += 'Glosa del Termino de Pago                        : ' + rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'Dias del Termino de Pago                         : ' + rpad('',3,' ') + String.fromCharCode(10);
           if(blnClienteExtranjero)
               dataDTE += 'Fecha de Vencimiento                             : ' + createdDate.getFullYear() + '-' + lpad(createdDate.getMonth()+1,2,'0') + '-' + lpad(createdDate.getDate(),2,'0') + "1" + String.fromCharCode(10);
           else
               dataDTE += 'Fecha de Vencimiento                             : ' + createdDate.getFullYear() + '-' + lpad(createdDate.getMonth()+1,2,'0') + '-' + lpad(createdDate.getDate(),2,'0') + String.fromCharCode(10);
           
           dataDTE += '========== AREA EMISOR' + String.fromCharCode(10);
           dataDTE += 'Rut emisor                                       : ' + rpad(RutEmisor,10,' ') + String.fromCharCode(10);
           dataDTE += 'Razon Social Emisor                              : ' + rpad(RazonSocial,100,' ') + String.fromCharCode(10);
           dataDTE += 'Giro Emisor                                      : ' + rpad(GiroEmisor,80,' ') + String.fromCharCode(10);
           dataDTE += 'Telefono                                         : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Correo Emisor                                    : ' + rpad('',80,' ') + String.fromCharCode(10);
           dataDTE += 'ACTECO                                           : ' + rpad(ACTECO,27,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Emisor Traslado Excepcional               : ' + rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Folio Autorizacion                               : ' + rpad('',5,' ') + String.fromCharCode(10);
           dataDTE += 'Fecha Autorizacion                               : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Direccion de origen emisor                       : ' + rpad(storeInfo[0].address1 + '  ' + storeInfo[0].address2 ,60,' ') + String.fromCharCode(10);
           dataDTE += 'Comuna de Origen Emisor                          : ' + rpad(storeInfo[0].address3,20,' ').toUpperCase()+ String.fromCharCode(10);
           dataDTE += 'Ciudad de Origen Emisor                          : ' + rpad(storeInfo[0].address4,20,' ').toUpperCase() + String.fromCharCode(10);
           dataDTE += 'Nombre Sucursal                                  : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Sucursal                                  : ' + rpad(storeInfo[0].udf4_string,9,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Adicional Sucursal                        : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Vendedor                                  : ' + rpad('',60,' ') + String.fromCharCode(10);
           dataDTE += 'Identificador Adicional del Emisor               : ' + rpad('',20,' ') + String.fromCharCode(10);
           if(blnClienteExtranjero)
           {
               dataDTE += 'Rut Mandante                                     : ' + String.fromCharCode(10);
               dataDTE += '========== AREA RECEPTOR' + String.fromCharCode(10);
               dataDTE += 'Rut Receptor                                     : ' + rpad("55555555-5",10,' ') + String.fromCharCode(10);
               dataDTE += 'Codigo interno Receptor                          : ' + rpad('',20,' ') + String.fromCharCode(10);
               dataDTE += 'Nombre o Razon Social Receptor                   : ' + rpad("Extranjero sin RUT" ,100,' ') + String.fromCharCode(10);
               dataDTE += 'Numero Identificador Receptor Extranjero         : ' + rpad(customerInfo[0].info1,20,' ') + String.fromCharCode(10);
               if (customerCountryInfo!="")
                   dataDTE += 'Nacionalidad del Receptor Extranjero             : ' + rpad(customerCountryInfo.toUpperCase(),3,' ') + String.fromCharCode(10);
               else
                   dataDTE += 'Nacionalidad del Receptor Extranjero             : ' + rpad('',3,' ') + String.fromCharCode(10);
               dataDTE += 'Identificador Adicional Receptor Extranjero      : ' + lpad('1',21,' ') + String.fromCharCode(10);
               dataDTE += 'Giro del negocio del receptor                    : ' + rpad("PERSONA NATURAL",40,' ') + String.fromCharCode(10);
               dataDTE += 'Contacto                                         : ' + rpad('',80,' ') + String.fromCharCode(10);
               dataDTE += 'Correo Receptor                                  : ' + rpad('',80,' ') + String.fromCharCode(10);
               //dataDTE += 'Direccion Receptor                               : ' + rpad(EncFactura.bt_address_line1,70,' ') + String.fromCharCode(10);
               //dataDTE += 'Comuna Receptor                                  : ' + rpad(EncFactura.bt_address_line2,20,' ') + String.fromCharCode(10);
               //dataDTE += 'Ciudad Receptor                                  : ' + rpad(EncFactura.bt_address_line3,20,' ') + String.fromCharCode(10);
               dataDTE += 'Direccion Receptor                               : ' + rpad(storeInfo[0].address3.toUpperCase(),70,' ') + String.fromCharCode(10);
               dataDTE += 'Comuna Receptor                                  : ' + rpad('.',20,' ') + String.fromCharCode(10);
               dataDTE += 'Ciudad Receptor                                  : ' + rpad('.',20,' ') + String.fromCharCode(10);
               
               dataDTE += 'Direccion Postal Receptor                        : ' + rpad('',70,' ') + String.fromCharCode(10);
               dataDTE += 'Comuna Postal Receptor                           : ' + rpad('',20,' ') + String.fromCharCode(10);
               dataDTE += 'Ciudad Postal Receptor                           : ' + rpad('',20,' ') + String.fromCharCode(10);
               dataDTE += 'Rut Solicitante de Factura                       : ' + rpad(RutEmisor,10,' ') + String.fromCharCode(10);
           }
           else
           {
               var RutReceptor='';
               var RazonSocialReceptor='';
               var GiroReceptor='';
               if (customerInfo!='')
               {
                    RutReceptor = customerInfo[0].info1;
                    RazonSocialReceptor = customerInfo[0].first_name + ' '+ customerInfo[0].last_name;
                    GiroReceptor = customerInfo[0].notes;
               }
               else
			   {
					RutReceptor = '66666666-6';
					RazonSocialReceptor = 'CLIENTE GENERICO';
			   }
               dataDTE += 'Rut Mandante                                     : ' + rpad('',10,' ') + String.fromCharCode(10);
               dataDTE += '========== AREA RECEPTOR' + String.fromCharCode(10);
               dataDTE += 'Rut Receptor                                     : ' + rpad(RutReceptor,10,' ') + String.fromCharCode(10);
               dataDTE += 'Codigo interno Receptor                          : ' + rpad('',20,' ') + String.fromCharCode(10);
               dataDTE += 'Nombre o Razon Social Receptor                   : ' + rpad(RazonSocialReceptor,100,' ') + String.fromCharCode(10);
               dataDTE += 'Numero Identificador Receptor Extranjero         : ' + rpad('',20,' ') + String.fromCharCode(10);
               dataDTE += 'Nacionalidad del Receptor Extranjero             : ' + rpad('',3,' ') + String.fromCharCode(10);
               dataDTE += 'Identificador Adicional Receptor Extranjero      : ' + rpad('',21,' ') + String.fromCharCode(10);
               dataDTE += 'Giro del negocio del receptor                    : ' + rpad(GiroReceptor,40,' ') + String.fromCharCode(10);
               dataDTE += 'Contacto                                         : ' + rpad('',80,' ') + String.fromCharCode(10);
               dataDTE += 'Correo Receptor                                  : ' + rpad(EncFactura.bt_email,80,' ') + String.fromCharCode(10);
               dataDTE += 'Direccion Receptor                               : ' + rpad(EncFactura.bt_address_line1,70,' ') + String.fromCharCode(10);
               dataDTE += 'Comuna Receptor                                  : ' + rpad(EncFactura.bt_address_line2,20,' ') + String.fromCharCode(10);
               dataDTE += 'Ciudad Receptor                                  : ' + rpad(EncFactura.bt_address_line3,20,' ') + String.fromCharCode(10);
               dataDTE += 'Direccion Postal Receptor                        : ' + rpad('',70,' ') + String.fromCharCode(10);
               dataDTE += 'Comuna Postal Receptor                           : ' + rpad('',20,' ') + String.fromCharCode(10);
               dataDTE += 'Ciudad Postal Receptor                           : ' + rpad('',20,' ') + String.fromCharCode(10);
               dataDTE += 'Rut Solicitante de Factura                       : ' + rpad('',10,' ') + String.fromCharCode(10);    
           }
           dataDTE += '========== AREA TRANSPORTES' + String.fromCharCode(10);
           dataDTE += 'Patente                                          : ' + rpad('',8,' ') + String.fromCharCode(10);
           dataDTE += 'Rut Transportista                                : ' + rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'Rut Chofer                                       : ' + rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'Nombre Chofer                                    : ' + rpad('',30,' ') + String.fromCharCode(10);
           dataDTE += 'Direccion Destino                                : ' + rpad('',70,' ') + String.fromCharCode(10);
           dataDTE += 'Comuna Destino                                   : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Ciudad Destino                                   : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Modalidad De Ventas                              : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Clausula de Venta Exportacion                    : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Total Clausula de Venta Exportacion              : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Via de Transporte                                : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Nombre del Medio de Transporte                   : ' + rpad('',40,' ') + String.fromCharCode(10);
           dataDTE += 'RUT Compania de Transporte                       : ' + rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'Nombre Compania de Transporte                    : ' + rpad('',40,' ') + String.fromCharCode(10);
           dataDTE += 'Identificacion Adicional Compania de Transporte  : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Booking                                          : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Operador                                         : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Puerto de Embarque                               : ' + rpad('',4,' ') + String.fromCharCode(10);
           dataDTE += 'Identificador Adicional Puerto de Embarque       : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Puerto Desembarque                               : ' + rpad('',4,' ') + String.fromCharCode(10);
           dataDTE += 'Identificador Adicional Puerto de Desembarque    : ' + rpad('',20,' ') + String.fromCharCode(10);
           dataDTE += 'Tara                                             : ' + rpad('',7,' ') + String.fromCharCode(10);
           dataDTE += 'Unidad de Medida Tara                            : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Total Peso Bruto                                 : ' + rpad('',12,' ') + String.fromCharCode(10);
           dataDTE += 'Unidad de Peso Bruto                             : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Total Peso Neto                                  : ' + rpad('',12,' ') + String.fromCharCode(10);
           dataDTE += 'Unidad de Peso Neto                              : ' + rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'Total Items                                      : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Total Bultos                                     : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Informacion de Bultos                            : ' + rpad('',383,' ') + String.fromCharCode(10);
           dataDTE += 'Informacion de Bultos                            : ' + rpad('',383,' ') + String.fromCharCode(10);
           dataDTE += 'Informacion de Bultos                            : ' + rpad('',383,' ') + String.fromCharCode(10);
           dataDTE += 'Informacion de Bultos                            : ' + rpad('',383,' ') + String.fromCharCode(10);
           dataDTE += 'Flete                                            : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Seguro                                           : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Pais Receptor                             : ' + rpad('',3,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Pais Destino                              : ' + rpad('',3,' ') + String.fromCharCode(10);
           dataDTE += '========== AREA TOTALES' + String.fromCharCode(10);
           dataDTE += 'Tipo Moneda Transaccion                          : ' + rpad('',15,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Neto                                       : ' + rpad(Math.round(neto),18,' ') + String.fromCharCode(10); //TOTAL SIN IV
           dataDTE += 'Monto Exento                                     : ' + rpad(montoExento,18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Base Faenamiento de Carne                  : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Base de Margen de  Comercializacion        : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Tasa IVA                                         : ' + rpad(tasaIVA,5,' ') + String.fromCharCode(10);
           if (montoIVA!='')
               dataDTE += 'IVA                                              : ' + rpad(Math.round(montoIVA),18,' ') + String.fromCharCode(10);
           else
               dataDTE += 'IVA                                              : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Iva Propio                                       : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Iva terceros                                     : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('',26,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('',26,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('',26,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('',26,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('',26,' ') + String.fromCharCode(10);
           dataDTE += 'Codigo Impuesto Adicional y Monto                : ' + rpad('',26,' ') + String.fromCharCode(10);
           dataDTE += 'IVA no Retenido                                  : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Credito Especial Emp. Constructoras              : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Garantia Deposito Envases                        : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Valor Neto Comisiones                            : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Valor Exento Comisiones                          : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'IVA Comisiones                                   : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Total                                      : ' + rpad(Math.round(total),18,' ') + String.fromCharCode(10);//TOTAL CON IVA
           dataDTE += 'Monto No Facturable                              : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Periodo                                    : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Saldo Anterior                                   : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Valor a Pagar                                    : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += '========== OTRA MONEDA' + String.fromCharCode(10);
           dataDTE += 'Tipo Moneda                                      : ' + rpad('',15,' ') + String.fromCharCode(10);
           dataDTE += 'Tipo Cambio                                      : ' + rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Neto Otra Moneda                           : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Exento Otra Moneda                         : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Base Faenamiento de Carne Otra Moneda      : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Margen Comerc. Otra Moneda                 : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'IVA Otra Moneda                                  : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Tipo Imp. Otra Moneda                            : ' + rpad('',3,' ') + String.fromCharCode(10);
           dataDTE += 'Tasa Imp. Otra Moneda                            : ' + rpad('',5,' ') + String.fromCharCode(10);
           dataDTE += 'Valor Imp. Otra Moneda                           : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'IVA No Retenido Otra Moneda                      : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += 'Monto Total Otra Moneda                          : ' + rpad('',18,' ') + String.fromCharCode(10);
           dataDTE += '========== DETALLE DE PRODUCTOS Y SERVICIOS' + String.fromCharCode(10);
           
           var detalleDTE = '';
           var contadorDetalle=0;
           var MontoDevCasoInvc0 =0;
           angular.forEach(DetalleFactura,function (value, key){
               var blnEnviarProducto=true;
               var quantity = value.quantity;
               
			   /*
               if (value.item_type==2)
                    quantity = quantity *-1;
					*/

               if (blnCasoInvcCero)
               {
                   if (value.item_type==2)
                   {
                       blnEnviarProducto=false
                       MontoDevCasoInvc0+=(value.price - value.tax_amount) * value.quantity;
                   }
                   
               }

               if (blnEnviarProducto)
               {
                   contadorDetalle +=1;
                   detalleDTE += rpad('',1,' ');
                   detalleDTE += rpad('',3,' ');
                   detalleDTE += rpad('',10,' ');//TIPO CODIGO MINERA
                   detalleDTE += rpad('',35,' ');
                   detalleDTE += rpad('ALU',10,' '); //TIPO CODIGO
                   detalleDTE += rpad(value.alu,35,' ');
                   detalleDTE += rpad('',10,' ');//TIPO CODIGO
                   detalleDTE += rpad('',35,' ');
                   detalleDTE += rpad('',2,' ');//ITEM ESPECTACULO
                   detalleDTE += rpad('',10,' ');//RUT MANDANTE
                   detalleDTE += rpad('',6,' ');//FOLIO TCKET
                   detalleDTE += rpad('',10,' ');//FECHA TCKET
                   detalleDTE += rpad('',80,' ');//NOMBRE EVENTO
                   detalleDTE += rpad('',10,' ');//TIPO TICKET
                   detalleDTE += rpad('',5,' ');//CODIGO EVENTO
                   detalleDTE += rpad('',16,' ');//FECHA Y HORA DE EVENTO
                   detalleDTE += rpad('',80,' ');//LUGAR DEL EVENTO
                   detalleDTE += rpad('',20,' ');//UBICACION DEL EVENTO
                   detalleDTE += rpad('',3,' ');//FILA UBICACION
                   detalleDTE += rpad('',3,' ');//ASIENTO UBICACION
                   detalleDTE += rpad('',1,' ');//INDICADOR AGENTE RETENEDOR
                   detalleDTE += rpad('',18,' ');//MONTO BASE FAENAMIENTO
                   detalleDTE += rpad('',18,' ');//MONTO BASE MARGENES
                   detalleDTE += rpad('',18,' ');//PRECIO UNITARIO NETO CONSUMIDOR FINAL
                   if (value.item_description3.trim()!="")
						detalleDTE += rpad(value.item_description3 ,80,' ');//NOMBRE ITEM
				   else
						detalleDTE += rpad(value.alu ,80,' ');//NOMBRE ITEM
                   detalleDTE += rpad(value.item_description4,1000,' ');//DESCRIPCION ITEM
                   detalleDTE += rpad('',18,' ');//CANTIDAD DE REFERENCIA
                   detalleDTE += rpad('',4,' ');//UNIDAD DE REFERENCIA
                   detalleDTE += rpad('',18,' ');//PRECIO DE REFERENCIA
                   detalleDTE += rpad(FuncionesService.formatDecimal(quantity,4),18,' ');//CANTIDAD
                   detalleDTE += rpad('',18,' ');//SUBCANTIDAD DISTRIBUIDA
                   detalleDTE += rpad('',35,' ');//CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',10,' ');//TIPO CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',18,' ');//SUBCANTIDAD DISTRIBUIDA
                   detalleDTE += rpad('',35,' ');//CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',10,' ');//TIPO CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',18,' ');//SUBCANTIDAD DISTRIBUIDA
                   detalleDTE += rpad('',35,' ');//CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',10,' ');//TIPO CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',18,' ');//SUBCANTIDAD DISTRIBUIDA
                   detalleDTE += rpad('',35,' ');//CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',10,' ');//TIPO CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',18,' ');//SUBCANTIDAD DISTRIBUIDA
                   detalleDTE += rpad('',35,' ');//CODIGO SUBCANTIDAD
                   detalleDTE += rpad('',10,' ');//TIPO CODIGO SUBCANTIDAD
                   detalleDTE += rpad(FuncionesService.formatDecimalWithOutRound((value.price - value.tax_amount),4),18,' ');//PRECIO UNITARIO  PRECIO SIN IVA
                   detalleDTE += rpad('',10,' ');//FECHA ELABORACION DEL ITEM
                   detalleDTE += rpad('',10,' ');//FECHA DE VENCIMIENTO
                   detalleDTE += rpad('',4,' ');//UNIDAD DE MEDIDA
                   detalleDTE += rpad('',18,' ');//PRECIO OTRA MONEDA 
                   detalleDTE += rpad('',3,' ');//MONEDA
                   detalleDTE += rpad('',10,' ');//FACTOR DE CONVERSION
                   detalleDTE += rpad('',18,' ');//DESCUENTO OTRA MONEDA
                   detalleDTE += rpad('',18,' ');//RECARGO OTRA MONEDA
                   detalleDTE += rpad('',18,' ');//VALOR ITEM OTRA MONEDA
                   detalleDTE += rpad('',18,' ');//PRECIO OTRA MONEDA
                   detalleDTE += rpad('',3,' ');//MONEDA
                   detalleDTE += rpad('',10,' ');//FACTOR DE CONVERSION
                   detalleDTE += rpad('',18,' ');//DESCUENTO OTRA MONEDA
                   detalleDTE += rpad('',18,' ');//RECARGO OTRA MONEDA
                   detalleDTE += rpad('',18,' ');//VALOR ITEM OTRA MONEDA
                   detalleDTE += rpad('',5,' ');//PORCENTAJE DESCUENTO
                   detalleDTE += rpad('',18,' ');//MONTO DESCUENTO
                   detalleDTE += rpad('',1,' ');//TIPO DESCUENTO
                   detalleDTE += rpad('',18,' ');//VALOR DESCUENTO
                   detalleDTE += rpad('',1,' ');//TIPO DESCUENTO
                   detalleDTE += rpad('',18,' ');//VALOR DESCUENTO
                   detalleDTE += rpad('',1,' ');//TIPO DESCUENTO
                   detalleDTE += rpad('',18,' ');//VALOR DESCUENTO
                   detalleDTE += rpad('',1,' ');//TIPO DESCUENTO
                   detalleDTE += rpad('',18,' ');//VALOR DESCUENTO
                   detalleDTE += rpad('',1,' ');//TIPO DESCUENTO
                   detalleDTE += rpad('',18,' ');//VALOR DESCUENTO
                   detalleDTE += rpad('',5,' ');//PORCENTAJE DE RECARGO
                   detalleDTE += rpad('',18,' ');//MONTO DE RECARGO
                   detalleDTE += rpad('',1,' ');//TIPO DE RECARGO
                   detalleDTE += rpad('',18,' ');//VALOR DE RECARGO
                   detalleDTE += rpad('',1,' ');//TIPO DE RECARGO
                   detalleDTE += rpad('',18,' ');//VALOR DE RECARGO
                   detalleDTE += rpad('',1,' ');//TIPO DE RECARGO
                   detalleDTE += rpad('',18,' ');//VALOR DE RECARGO
                   detalleDTE += rpad('',1,' ');//TIPO DE RECARGO
                   detalleDTE += rpad('',18,' ');//VALOR DE RECARGO
                   detalleDTE += rpad('',1,' ');//TIPO DE RECARGO
                   detalleDTE += rpad('',18,' ');//VALOR DE RECARGO
                   detalleDTE += rpad('',6,' ');//CODIGO IMPUESTO ADICIONAL
                   detalleDTE += rpad('',6,' ');//CODIGO IMPUESTO ADICIONAL
                   detalleDTE += rpad(Math.round((value.price - value.tax_amount) * quantity),18,' ');//MONTO ITEM  - NO PERMITE DECIMALES
                   detalleDTE += rpad('',30,' ');//CAMPO PERSONALIZADO DETALLE
                   detalleDTE += rpad('',30,' ');//CAMPO PERSONALIZADO DETALLE
                   detalleDTE += rpad('',30,' ');//CAMPO PERSONALIZADO DETALLE
                   detalleDTE += rpad('',30,' ');//CAMPO PERSONALIZADO DETALLE
                   detalleDTE += rpad('',30,' ');//CAMPO PERSONALIZADO DETALLE
                   detalleDTE += rpad('',30,' ');//CAMPO PERSONALIZADO DETALLE
                   detalleDTE += rpad('',5000,' ');//DESCRIPCION EXTENDIDA
                   detalleDTE += String.fromCharCode(10);
               }
           });
           for(i=contadorDetalle;i < 30;i++){
               detalleDTE += String.fromCharCode(10);
           }
           
           dataDTE += detalleDTE;
           dataDTE += '========== FIN DETALLE' + String.fromCharCode(10);
           dataDTE += '========== SUB TOTALES INFORMATIVO' + String.fromCharCode(10);

           var subTotalesInformativo='';
           subTotalesInformativo += rpad('',2,' ');//NUMERO SUB TOTAL INFORMATIVO
           subTotalesInformativo += rpad('',40,' ');//GLOSA
           subTotalesInformativo += rpad('',2,' ');//ORDEN
           subTotalesInformativo += rpad('',18,' ');//SUBTOTAL NETO
           subTotalesInformativo += rpad('',18,' ');//SUBTOTAL IVA
           subTotalesInformativo += rpad('',18,' ');//SUBTOTAL IMP ADICIONAL
           subTotalesInformativo += rpad('',18,' ');//SUBTOTAL EXENTO
           subTotalesInformativo += rpad('',18,' ');//VALOR SUBTOTAL
           subTotalesInformativo += rpad('',2,' ');//LINEAS
           for (i=1; i<=20;i++){
               subTotalesInformativo += String.fromCharCode(10);
           }
           
           dataDTE += subTotalesInformativo;
           dataDTE += '========== DESCUENTOS Y RECARGOS' + String.fromCharCode(10);

           var descuentoGlobal='';
           var CantidadDescuento=0;
           if (EncFactura.discount_amount > 0)
           {
               descuentoGlobal += 'D';//TIPO MOVIMIENTO;
               descuentoGlobal +=  rpad('DESCUENTO',45,' ');//GLOSA MOVIMIENTO;
               descuentoGlobal += '$';//TIPO VALOR;
               descuentoGlobal +=  rpad(Math.round(EncFactura.discount_amount),18,' ');//VALOR;
               descuentoGlobal +=  rpad('',1,' ');//INDICADOR EXENCION;
               CantidadDescuento+=1;
               descuentoGlobal += String.fromCharCode(10);
           }
           if (MontoDevCasoInvc0>0)
           {
               descuentoGlobal += 'D';//TIPO MOVIMIENTO;
               descuentoGlobal +=  rpad('DESCUENTO',45,' ');//GLOSA MOVIMIENTO;
               descuentoGlobal += '$';//TIPO VALOR;
               descuentoGlobal +=  rpad(Math.round(MontoDevCasoInvc0),18,' ');//VALOR;
               descuentoGlobal +=  rpad('',1,' ');//INDICADOR EXENCION;
               CantidadDescuento+=1;
               descuentoGlobal += String.fromCharCode(10);
               descuentoGlobal += 'D';//TIPO MOVIMIENTO;
               descuentoGlobal +=  rpad('DESCUENTO',45,' ');//GLOSA MOVIMIENTO;
               descuentoGlobal += '$';//TIPO VALOR;
               descuentoGlobal +=  rpad(0,18,' ');//VALOR;
               descuentoGlobal +=  rpad('',1,' ');//INDICADOR EXENCION;
               CantidadDescuento+=1;
               descuentoGlobal += String.fromCharCode(10);
           }
           for (i=1; i<=20-CantidadDescuento;i++){
               descuentoGlobal += String.fromCharCode(10);
           }
           dataDTE += descuentoGlobal;
           dataDTE += '========== INFORMACION DE REFERENCIA' + String.fromCharCode(10);

           var infoReferencia=''; //DEVOLUCIONES
           if (returnInfo!="")
           {
               infoReferencia += rpad(returnInfo.split(String.fromCharCode(165))[0],3,' ');//TIPO DOC REFERENCIA;
               infoReferencia +=  ' ';//INDICADOR DE REFERENCIA GLOBAL;
               infoReferencia += rpad(returnInfo.split(String.fromCharCode(165))[1],18,' ');//FOLIO DE REFERENCIA;
               infoReferencia +=  rpad(returnInfo.split(String.fromCharCode(165))[2],10,' ');//FECHA DE REFERENCIA;
               infoReferencia +=  '1';//CODIGO DE REFERENCIA;
               infoReferencia +=  rpad('DEVOLUCION',90,' ');//RAZON DE REFERENCIA;
               infoReferencia +=  rpad('',8,' ');//CODIGO VENDEDOR;
               infoReferencia +=  rpad('',8,' ');//CODIGO CAJA;
               infoReferencia +=  rpad('',10,' ');//RUT OTRO CONTRIBUYENTE;
           }
           
           for (i=1; i<=40;i++){
                   infoReferencia += String.fromCharCode(10);
           }
           dataDTE += infoReferencia;
           dataDTE += '========== COMISIONES Y OTROS CARGOS' + String.fromCharCode(10);
           for (i=1; i<=20;i++){
               dataDTE += String.fromCharCode(10);
           }
           dataDTE += '========== CAMPOS PERSONALIZADOS' + String.fromCharCode(10);
           dataDTE += 'Monto Palabras                                   : '+ rpad(FuncionesService.numeroALetras(total),200,' ') + String.fromCharCode(10);
           dataDTE += 'FolioSAP                                         : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'Condicion de Pago                                : '+ rpad(CondicionPago,100,' ') + String.fromCharCode(10);
           dataDTE += 'NotificacionesSII-Acepta                         : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'NotificacionesSII-Reparo                         : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'NotificacionesSII-Rechazo                        : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'NotificacionesCliente-Acepta                     : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'NotificacionesCliente-Rechaza                    : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'NotificacionesReboteCorreo                       : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'PlantillaEnivioCorreoCliente                     : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'PlantillaEnvioCorreoInterno                      : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'CorreoPDF                                        : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'CorreoXML                                        : '+ rpad('',100,' ') + String.fromCharCode(10);
           dataDTE += 'COLUMNAS_DETALLE                                 : 5'+ String.fromCharCode(10);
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
           dataDTE += 'Imagen                                           : '+ rpad('',10,' ') + String.fromCharCode(10);
           dataDTE += 'ImpresoraRemota                                  : '+ rpad('',50,' ') + String.fromCharCode(10);
           dataDTE += 'CopiasNormal                                     : '+ rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'CopiasCedibles                                   : '+ rpad('',2,' ') + String.fromCharCode(10);
           dataDTE += 'OficinaSII                                       : '+ rpad('',80,' ') + String.fromCharCode(10);
           dataDTE += 'TipoDetalle                                      : '+ rpad('',1,' ') + String.fromCharCode(10);
           dataDTE += 'Personalizado General                            : '+ rpad('',80,' ') + String.fromCharCode(10);
           
           dataDTE += 'XXX FIN DOCUMENTO' + String.fromCharCode(10);

       }catch(err)
       {
           
       }
       return dataDTE;

       
       
   }

   
   function BuildDTEtxt(scope,$q,DocType,FEGeneralConfig,EncFactura,dataReturn){
       var dataDTE='';
       var deferred = $q.defer();
       var promise = deferred.promise;
       ModelService.get('Store', {
           sid: scope.sessionInfo.storesid,
           cols: 'global_store_code,address1,address2,address3,address4,address5,phone1,phone2,store_name,store_code,store_number,udf4_string' // specify the columns to return from the DB
         }).then(function (dataStore) {
               var storeInfo = dataStore;
               
               ModelService.get('Document', {
                   sid: scope.document.sid,
                   cols: 'Employee1_Full_Name,Employee1_Name,Employee1_Id,Fiscal_Document_Number,RECEIPT_TYPE,Ref_Order_Sid,Comment1' // specify the columns to return from the DB
                   }).then(function (dataDocument) {
                       var documentInfo=dataDocument;
                       if (documentInfo[0].fiscal_document_number==='')
                       {
                           ModelService.get('Item', {
                               document_sid: scope.document.sid,
                               cols: '*' // specify the columns to return from the DB
                           }).then(function (dataItems) {
                                   var ItemsInfo = dataItems;
                                   ModelService.get('Tender', {
                                       document_sid: scope.document.sid,
                                       cols: 'Amount,Tender_Type,Tender_Name' // specify the columns to return from the DB
                                   }).then(function (dataTenders) {
                                           var TendersInfo = dataTenders;
                                           
                                           if (scope.document.bt_cuid!="")
                                           {
                                               ModelService.get('Customer', {
                                                   sid: scope.document.bt_cuid,
                                                   cols: 'Info1,First_Name,Last_Name,Full_Name,Customer_ID,company,Primary_Address_Line_1,Primary_Address_Line_2,Primary_Address_Line_3,Primary_Address_Line_6,country_sid,udffield03,notes' // specify the columns to return from the DB
                                               }).then(function (dataCustomer) {
                                                       var customerInfo = dataCustomer;
                                                       if (customerInfo[0].country_sid!="")
                                                       {
                                                           ModelService.get('Country', {
                                                               sid: customerInfo[0].country_sid,
                                                               cols: 'country_code' // specify the columns to return from the DB
                                                           }).then(function (dataCountry) {
                                                                   var customerCountryInfo = dataCountry;
                                                                   //dataDTE=getDTEtxt(scope.document, ItemsInfo, scope.sessionInfo.workstationnumber, storeInfo,customerInfo,documentInfo,TendersInfo,'');

                                                                   dataDTE=getDTEtxt(DocType,FEGeneralConfig,EncFactura,customerInfo,ItemsInfo,TendersInfo,storeInfo,dataReturn,customerCountryInfo[0].country_code);
                                                                   
                                                                   deferred.resolve(dataDTE);
                                                           },
                                                           function(){deferred.reject('Error obteniendo la informaci\u00F3n del Pais del Cliente');});
                                                       }
                                                       else
                                                       {
                                                           dataDTE=getDTEtxt(DocType,FEGeneralConfig,EncFactura,customerInfo,ItemsInfo,TendersInfo,storeInfo,dataReturn,'');
                                                           deferred.resolve(dataDTE);
                                                       }
                                               },
                                               function(){deferred.reject('Error obteniendo la informaci\u00F3n del Cliente');});
                                           }
                                           else{
                                                dataDTE=getDTEtxt(DocType,FEGeneralConfig,EncFactura,'',ItemsInfo,TendersInfo,storeInfo,dataReturn,'');
                                                                    
                                                deferred.resolve(dataDTE);
                                           }
                                           
                                           
                                           
                                           
                                   },
                                   function(){deferred.reject('Error obteniendo la informaci\u00F3n de los Tenders');});
                           },
                           function(){deferred.reject('Error obteniendo la informaci\u00F3n de los Items');});
                       }
                       else
                       {
                           deferred.reject('El documento que se va a Autorizar ya tiene un número de Folio asignado. Documento no enviado a autorizaci\u00F3n');
                           //scope.updateDocument(blnPrint);
                       }
                       
                       
                   },
                   function(){deferred.reject('Error obteniendo la informaci\u00F3n del Documento');});

                       
                         
                 
         },
         function(){deferred.reject('Error obteniendo la informaci\u00F3n de la Tienda');});
         return promise;
   }

   function lpad(input, length, padding)
   {
     if (input.length>length)
       input = input.substring(0,length);
       
     while((input = input.toString()).length + (padding = padding.toString()).length < length)
     {
       padding += padding;
     }
     return padding.substr(0, length - input.length) + input;
   }

   function rpad(input, length, padding)
   {
    if (input.length>length)
       input = input.substring(0,length);
     while((input = input.toString()).length + (padding = padding.toString()).length < length)
     {
       padding += padding;
     }
     return input + padding.substr(0, length - input.length);
   }
   
   function SearchInfoOriginalDocument(scope,$q,invc_sid){
       var deferredOD = $q.defer();
       var promiseOD= deferredOD.promise;

       ModelService.get('Document', { 
           sid: invc_sid,
           cols:'tracking_number,POS_flag1,CREATED_DATETIME,store_code,workstation_number' 
       }).then(function(invoiceDocOD){
           if (invoiceDocOD.length==1)
           {
               var invcOriginal = invoiceDocOD[0];
               var TipoDocOrig=invcOriginal.pos_flag1.substring(0,2);
               
               var dateDoc = new Date(invcOriginal.created_datetime);
               var dateDocFormated= dateDoc.getFullYear() +'-' + (dateDoc.getMonth()+1).toString().padStart(2, "0") +'-' + dateDoc.getDate().toString().padStart(2, "0");
               var dateDocFormatedV9= (dateDoc.getMonth()+1).toString().padStart(2, "0")  +'/' + dateDoc.getDate().toString().padStart(2, "0") + '/' + dateDoc.getFullYear();
               var result = TipoDocOrig+String.fromCharCode(165)+invcOriginal.tracking_number+String.fromCharCode(165)+dateDocFormated+String.fromCharCode(165)+invcOriginal.pos_flag1+String.fromCharCode(165)+invcOriginal.store_code+String.fromCharCode(165)+invcOriginal.workstation_number+String.fromCharCode(165)+dateDocFormatedV9; 
               deferredOD.resolve(result);
           }
           else
               deferredOD.reject('Error buscando el documento original de la Nota de Cr\u00E9dito. No se encontro');
       },function(){deferredOD.reject('Error buscando el documento original de la Nota de Cr\u00E9dito');});

   return promiseOD;
} 

   function updateInvoice(scope,$q, Folio, Comment1, Comment2, status, TED){
       var deferred = $q.defer();
       var promise = deferred.promise;

       ModelService.get('Document', { sid: scope.document.sid })
       .then(function(invoiceDoc){
           scope.document = invoiceDoc[0];
           if (Comment2!='')
               scope.document.comment2 = Comment2;
           if (Comment1!='')
               scope.document.comment1 = Comment1;
           if (Folio != '') {
                scope.document.tracking_number = Folio;
                scope.document.fiscal_document_number = Folio;
           }
           if (status!="")
               scope.document.status=status;
           if (TED !="")
               scope.document.udf_clob1 = TED;
           scope.document.save().then(function(data){
				//$state.go($state.current, {}, {reload: true})
				deferred.resolve(true);
			});
       },function(){deferred.reject('Error actualizando la informaci\u00F3n del documento');});

       return promise;
  } 

   //Llamado desde el Boton PrintUpdate
   //Valida el tipo de Documento y Notifica Facturación Electronica
   
   function ValidateIfReqInfoDocOriginal(scope,$q,DocType){
       var deferredIDO= $q.defer();
       var promiseIDO= deferredIDO.promise;

       if (DocType=='61') //VERIFICAR SI TIENE INFO DEL DOC ORIGINAL
       {
           
           if (scope.document.ref_sale_sid == "")
           {
               var modalOptions = {
                   closeButtonText: 'Cancelar',
                   actionButtonText: 'Continuar',
                   headerText: 'Solicitud de informaci\u00F3n adicional Nota de Cr\u00E9dito',
                   bodyText1: 'Esta Nota de Cr\u00E9dito no posee los datos de la Factura Original. Por favor complete los siguientes datos. ' 
               };
               
               modalNCReqInfService.showModal({}, modalOptions)
               .then(function (resultContinuar) {
                   if (resultContinuar.split(';')[0]=="Si") 
                   {
                       var dateDocOrig = new Date(resultContinuar.split(';')[3]);
                       var dateDocFormated= dateDocOrig.getFullYear() +'-' + (dateDocOrig.getMonth()+1).toString().padStart(2, "0") +'-' + dateDocOrig.getDate().toString().padStart(2, "0");
                       var dateDocFormatedV9= (dateDocOrig.getMonth()+1).toString().padStart(2, "0")  +'/' + dateDocOrig.getDate().toString().padStart(2, "0") + '/' + dateDocOrig.getFullYear();
   
                       infoFCOriginalNC =  resultContinuar.split(';')[2].substring(0,2)+String.fromCharCode(165)+resultContinuar.split(';')[1]+String.fromCharCode(165)+dateDocFormated+String.fromCharCode(165)+resultContinuar.split(';')[2]+String.fromCharCode(165)+String.fromCharCode(165)+String.fromCharCode(165)+dateDocFormatedV9; 
                       Comment1 = "REF:" + resultContinuar.split(';')[2] + ";"+resultContinuar.split(';')[1] + ";;;" + dateDocFormatedV9;
                       deferredIDO.resolve(infoFCOriginalNC);
                   }
                   else
                   {
                       deferredIDO.reject("No");
                   }
               });
           }
           else
           {
                SearchInfoOriginalDocument(scope,$q, scope.document.ref_sale_sid)
               .then(function(dataReturn){
                   Comment1 ="REF:" + dataReturn.split(String.fromCharCode(165))[3] + ";"+dataReturn.split(String.fromCharCode(165))[1] + ";" + dataReturn.split(String.fromCharCode(165))[5] + ";" + dataReturn.split(String.fromCharCode(165))[4] + ";" + dataReturn.split(String.fromCharCode(165))[6];
                   
                   deferredIDO.resolve(dataReturn);
                       

               })
               .catch(function(err){
                   deferredIDO.reject(err);
                   
                   
               });
           }
           
           
       }
       else
           deferredIDO.resolve("");
       
       

   return promiseIDO;
} 
  
	switch(scope.document.pos_flag1.substring(0,2))
       {
           case "33": DocType='33';
                                       blnNotificar=true;
                                       break;
           case "52":     DocType='52';
                                       blnNotificar=true;
                                       break;
           case "39":  DocType='39';
                                       blnNotificar=true;      
                                       break;
           case "61": DocType='61';
                                       blnNotificar=true;
                                       break;
           case "33": DocType='33';
                               blnNotificar=true;
                               break;
       }
       
       if(blnNotificar === true)
       {
           try{
			/*
               var PromesaAll=$q.all({
                 var promesaA : ValidateIfReqInfoDocOriginal(scope,$q,DocType)
               });
               PromesaAll.then(function(resultadoPromesa){
                 */
               
               ValidateIfReqInfoDocOriginal(scope,$q,DocType)
               .then(function(dataReturn){
                       //var dataDevolucion=resultadoPromesa.promesaA;
					   var dataDevolucion=dataReturn;
                       $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Enviando a autorizar Documento electronicamente");
                       waitingDialog.show('Documento requiere Autorizaci\u00F3n. Iniciando Proceso de Notificaci\u00F3n de  Documento Electr\u00F3nico');
                       //BUSCANDO PARAMETROS GENERALES PARAEL PROCESO DE FACTURACION ELECTRONICA
                       var FEGeneralConfig='';
                       ModelService.get('Customization', { 
                           filter:'name,eq,TekappyProxy',
                           cols:'configuration' 
                       }).then(function(config){
                           if (config.length>0)
                           {
                               FEGeneralConfig = config[0].configuration;

                               var GeneraFacturaTurista = "N";
                               try {
                                   GeneraFacturaTurista = FEGeneralConfig.split(';')[12].split('=')[1].trim();
                               } catch (e) { }
                               if ((scope.document.pos_flag1.toUpperCase().trim() == "33 FACTURA TURISTA") && (GeneraFacturaTurista == "N"))
                               {
                                   var modalOptionsTurista = {
                                       closeButtonText: 'Cerrar',
                                       headerText: 'Error',
                                       bodyText1: 'La Tienda no tiene activado el envio de Facturas Turistas. ',
                                       bodyText2: ''
                                   };
                                   setTimeout(function () { waitingDialog.hide(); }, 0);
                                   alertService.showModal({}, modalOptionsTurista)
                                       .then(function (result) {
                                           deferred.reject();
                                       });

                               }
                               else { //ES FACTURA TURISTA Y PUEDE GENERARLA O ES OTRO TIPO DE FACTURA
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
                                               //setTimeout(function () {waitingDialog.hide();}, secWaitBeforCloseMessage);
                                               var token = data.split(String.fromCharCode(165))[1].split(':')[1];
                                               var ui = data.split(String.fromCharCode(165))[2].split(':')[1];

                                               //CONSTRUYENDO EL DTE
                                               waitingDialog.show('Construyendo Documento Tributario Electr\u00F3nico . . .');

                                               BuildDTEtxt(scope, $q, DocType, FEGeneralConfig, scope.document, dataDevolucion)
                                                   .then(function (dataDTE) {

                                                       //LAMADA AL SERVICIO QUE HACE LA NOTIFICACION DE LA FACTURA ELECTRONICA A FEBOS
                                                       var reqUploadSettings = {
                                                           url: "/v1/rest/callfebosfeUploadTxtDTE",
                                                           method: "POST",
                                                           dataType: "json",
                                                           data: { "token": token, "uid": ui, "data": FuncionesService.b64EncodeUnicode(dataDTE), "internalID": scope.document.sid },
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
                                                                   updateInvoice(scope, $q, FolioNo, Comment1, "", "", "")
                                                                       .then(function (resultUpdate) {
                                                                           if (resultUpdate === true) {

                                                                               deferred.resolve();

                                                                           }
                                                                           else {
                                                                               var Error1 = '';
                                                                               var Error2 = '';

                                                                               try {
                                                                                   Error1 = 'Fallo la actualizacion del Folio';
                                                                                   Error2 = '';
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

                                                                           }


                                                                       })
                                                                       .catch(function (err) {
                                                                           setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                                                                           alert(err);
                                                                           deferred.reject();
                                                                       });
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
                                                                   //waitingDialog.changetext('Documento no autorizado Error: ' + dataUpload.split(String.fromCharCode(165))[1].split(':')[1] + String.fromCharCode(10) + dataUpload.split(String.fromCharCode(165))[2].split(':')[1]);  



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

                                           //deferred.resolve(); 
                                       } else {
                                           waitingDialog.changetext('Error: ' + responseLogin.data[0].errormsg + "(callfebosfeLogin). Verifique que este usando PRISM con Proxy");
                                           setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);

                                           deferred.reject();
                                       }
                                       //return deferred.promise;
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

                               }//ES FACTURA TURISTA O PUEDE GENERARLA O ES OTRO TIPO DE FACTURA

                               

                           }
                           else
                           {
                               setTimeout(function () {waitingDialog.hide();}, secWaitBeforCloseMessage);
                               alert('No ha podido encontrarse la configuraci\u00F3n para el Plugin de Facturaci\u00F3n Electr\u00F3nica');
							   deferred.reject();
                           }
                       
                       });
               /*
               },
               function(errResult){
               
                   if (errResult!="No")
                   {
                       var modalOptions = {
                           closeButtonText: 'Cerrar',
                           headerText: 'Error',
                           bodyText1: errResult,
                           bodyText2:  ''
                       };
                       alertService.showModal({}, modalOptions)
                       .then(function (result) {

                       });
                   }
               */		
               })
               .catch(function(err){
                   if (err!="No")
                   {
                       var modalOptions = {
                           closeButtonText: 'Cerrar',
                           headerText: 'Error',
                           bodyText1: err,
                           bodyText2:  ''
                       };
                       alertService.showModal({}, modalOptions)
                       .then(function (result) {
							deferred.reject();
                       });
                   }
               });
   
           }
           catch(err)
           {
               setTimeout(function () {waitingDialog.hide();}, secWaitBeforCloseMessage);
               alert('Un error ha ocurrido en el proceso de Autorizaci\u00F3n de Documento Electr\u00F3nico:' + err.message);
			   deferred.reject();
           }
           
       }
       else //No se debe notificar, solo continuar el flujo de PRISM
       {
        if(scope.document.pos_flag1=="35 BOLETA")
        {
            ///
				var workstation_name;

                ModelService.get('Proxy').
                then(function(datawk){

                    console.log(datawk[0]);

                    workstation_name= datawk[0]['workstation_name'];
                    console.log('FC-WorkstationName: '+workstation_name);
            
                    ModelService.get('Proxy',{filter:'workstation_name,eq,'+ workstation_name,cols:'sid'})
                    .then(function(data){

                    console.log(data[0]);

                    ModelService.get('ProxyExtension',{proxy_sid:data[0].sid,cols:'*'})
                    .then(function( datas){
                        //////INICIA
                        console.log(datas[0]);


                        var lisconfiguration = JSON.parse(datas[0]['configuration']);
                        BoletaManualNo= lisconfiguration.BM; 
                        console.log('FC-BoletaManualNo: '+BoletaManualNo);
                        if(BoletaManualNo==undefined)
                        {
                            deferred.reject('Error--El documento debe tener un número de folio');

                        }
                        else
                        {   
                            ////
                                                   //HACER UPDATE EN PRISM
                                                   updateInvoice(scope, $q, BoletaManualNo, "", "", "", "")
                                                   .then(function (resultUpdate) {
                                                       if (resultUpdate === true) {

                                                        var  proxBoletaManualNo= (parseInt(BoletaManualNo)+1);
                                                        lisconfiguration.BM= proxBoletaManualNo;
                                                        datas[0]['configuration']= lisconfiguration;
                                                        datas[0].save();
                                                        deferred.resolve(); //PROCESA LA VENTA DE FORMA NORMAL
                                                       }
                                                       else {
                                                           var Error1 = '';
                                                           var Error2 = '';

                                                           try {
                                                               Error1 = 'Fallo la actualizacion del Folio';
                                                               Error2 = '';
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

                                                       }


                                                   })
                                                   .catch(function (err) {
                                                       setTimeout(function () { waitingDialog.hide(); }, secWaitBeforCloseMessage);
                                                       alert(err);
                                                       deferred.reject();
                                                   });
                            /////
                        }

                        });
                        //////FINALIZA
                });

                  });

        }
          
       }
  
  
  return deferred.promise;
  }

);