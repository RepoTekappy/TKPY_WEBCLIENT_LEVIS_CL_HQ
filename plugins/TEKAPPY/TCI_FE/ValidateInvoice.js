/**
 * V.1.0
 * ButtonHook corre antes de posTransactionTenderTransaction de Document
 * Chequea que las lineas del Invoice sean menor o igual al tope
 * Para enviar a pagar
 */
ButtonHooksManager.addHandler(['before_posTransactionTenderTransaction','before_posTransactionCash', 'before_posTransactionCreditCard','before_posTransactionCentralGiftCard','before_posTransactionGiftCertificate'],
  function($q,$log, ModelService,$http, Toast,PosFlagControlMain,DocumentPersistedData,modalService) {
		var deferred = $q.defer();
		var custID = DocumentPersistedData.BillToCustomerData.ID;	
		console.log(DocumentPersistedData)	;

		console.log('Revisando la cantidad de Lineas del Docunento SID:' + DocumentPersistedData.DocumentInformation.Sid); 
		PosFlagControlMain.CheckIfDocHaveMaxItem(DocumentPersistedData.DocumentInformation.Sid,'').then(function(resultado){
			if (resultado==false)
			{
				//if (custID !=""){
					PosFlagControlMain.ReturnDocInfo(DocumentPersistedData.DocumentInformation.Sid).then(function(dataDoc){
						var creditoTienda = DocumentPersistedData.BillToCustomerData.StoreCredit;
						console.log(creditoTienda);
						
						if(creditoTienda){
							if(creditoTienda > dataDoc.transaction_total_amt){
								Toast.Error('Validacion','La compra a ingresar debe ser mayor o igual al Credito tienda que posee el cliente');
								deferred.reject(); 
							}		
						}
						
						if( dataDoc.transaction_total_amt == 0){
							Toast.Error('Validacion','No se permiten transacciones con monto cero.');
							deferred.reject(); 
						}
						
						if ( dataDoc.pos_flag1.substring(0, 2) == "00" || dataDoc.pos_flag1.substring(0, 2) == "01"|| dataDoc.pos_flag1.substring(0, 2) == "02"){
							var modalOptions = {
								closeButtonText : 'NO',
								actionButtonText : 'SI',
								bodyText : "Esta ingresando un documento de tipo "+dataDoc.pos_flag1+". Esta seguro que desea continuar?",
								headerText : "Confirmar Tipo de Documento Manual"					
							};	
							
							modalService.showModal({}, modalOptions).then(function (confirm) {
								if (confirm=="Si")  {
										if (((dataDoc.pos_flag1.substring(0, 2)!='39') && (custID =="")) && ((dataDoc.pos_flag1.substring(0, 2)!='00') && (custID =="")) )
										{
											console.log('Documento sin Cliente'); 
											Toast.Error('Validacion','Debe seleccionar un Cliente para este tipo de Documento.');
											deferred.reject(); 
										}
										else
										{
											if (false)
											{
												console.log('Boleta sobre 700 soles debe tener cliente'); 
												Toast.Error('Validacion','Boleta sobre 700 soles, debe seleccionar un Cliente para este tipo de Documento.');
												deferred.reject(); 
											}else{
												
												
												ModelService.get('Document', {
													sid: DocumentPersistedData.DocumentInformation.Sid,
													cols: 'item.item_type,item.total_discount_reason,item.quantity,item.alu,item.price'
												})
												.then(function (invoiceDoc) {
													var thisDocument = invoiceDoc[0];
													
													var sonMismoTipo = true;
													var tipoActual = -1;
													for (let tempItem of thisDocument.items) {
														if (tempItem.item_type != tipoActual) {
															if(tipoActual == -1){
																tipoActual = tempItem.item_type
															}else{
																sonMismoTipo = false;
															}			
														}
													}			
													
													if(sonMismoTipo){
														if ((dataDoc.transaction_total_amt>=0) &&(dataDoc.receipt_type==0) && (dataDoc.pos_flag1.substring(0, 2)!='61'))
															deferred.resolve();
														else if ((dataDoc.transaction_total_amt<0) &&(dataDoc.receipt_type==1) && (dataDoc.pos_flag1.substring(0, 2)=='61'))
															deferred.resolve();
														else if ((dataDoc.transaction_total_amt<0) &&(dataDoc.receipt_type==1) && (dataDoc.pos_flag1.substring(0, 2)=='02'))
															deferred.resolve();
														else 
														{
															console.log('Total del Documento y Tipo de Documento no es compatible. Total:' + dataDoc.transaction_total_amt + ', Tipo Venta:' + dataDoc.receipt_type); 
															Toast.Error('Validacion','El total del documento y el Tipo de Documento no coincide');
															deferred.reject(); 
														}	
													}else{
														console.log('Tipos diferentes'); 
														Toast.Error('Validacion','No se permiten articulos de venta y devolucion en el mismo documento.');
														deferred.reject(); 

													}				

												}, function () {
													d.resolve();
												});

											}
										}
								}
								else {
									deferred.reject();
								}
				
							});
						}else{
								
						
							if (((dataDoc.pos_flag1.substring(0, 2)!='39') && (custID =="")) && ((dataDoc.pos_flag1.substring(0, 2)!='00') && (custID =="")) )
							{
								console.log('Documento sin Cliente'); 
								Toast.Error('Validacion','Debe seleccionar un Cliente para este tipo de Documento.');
								deferred.reject(); 
							}
							else
							{
								if (false )
								{
									console.log('Boleta sobre 700 soles debe tener cliente'); 
									Toast.Error('Validacion','Boleta sobre 700 soles, debe seleccionar un Cliente para este tipo de Documento.');
									deferred.reject(); 
								}else{
									
									
									ModelService.get('Document', {
										sid: DocumentPersistedData.DocumentInformation.Sid,
										cols: 'item.item_type,item.total_discount_reason,item.quantity,item.alu,item.price'
									})
									.then(function (invoiceDoc) {
										var thisDocument = invoiceDoc[0];
										
										var sonMismoTipo = true;
										var tipoActual = -1;
										for (let tempItem of thisDocument.items) {
											if (tempItem.item_type != tipoActual) {
												if(tipoActual == -1){
													tipoActual = tempItem.item_type
												}else{
													sonMismoTipo = false;
												}			
											}
										}			
										
										if(sonMismoTipo){
											if ((dataDoc.transaction_total_amt>=0) &&(dataDoc.receipt_type==0) && (dataDoc.pos_flag1.substring(0, 2)!='61'))
												deferred.resolve();
											else if ((dataDoc.transaction_total_amt<0) &&(dataDoc.receipt_type==1) && (dataDoc.pos_flag1.substring(0, 2)=='61'))
												deferred.resolve();
											else if ((dataDoc.transaction_total_amt<0) &&(dataDoc.receipt_type==1) && (dataDoc.pos_flag1.substring(0, 2)=='02'))
												deferred.resolve();
											else 
											{
												console.log('Total del Documento y Tipo de Documento no es compatible. Total:' + dataDoc.transaction_total_amt + ', Tipo Venta:' + dataDoc.receipt_type); 
												Toast.Error('Validacion','El total del documento y el Tipo de Documento no coincide');
												deferred.reject(); 
											}	
										}else{
											console.log('Tipos diferentes'); 
											Toast.Error('Validacion','No se permiten articulos de venta y devolucion en el mismo documento.');
											deferred.reject(); 

										}				

									}, function () {
										d.resolve();
									});

								}
							}
						}			
						
					}).catch(function(err){
						console.log(err); 
						Toast.Error('Error','Error:' + err);
						deferred.reject();
					});
					
				//}
				//else
				//{
				//	console.log('Documento sin Cliente'); 
				//	Toast.Error('Validacion','Debe seleccionar al cliente por Defecto si el documento no tiene cliente asociado.');
					
				//	deferred.reject(); 
				//}
	
				
			}
			else
				{
				console.log('Maximo numero de lineas'); 
				Toast.Error('Validacion','Se ha exedido el máximo numero de líneas en el documento Max Bol:'+ sessionStorage.getItem("PFCONTROL_MAXLINEBOL") + ', Max Fac/NC:' +sessionStorage.getItem("PFCONTROL_MAXLINEOT")+ '. Elimine las que estan de más para poder procesar.');
				//deferred.resolve();
				deferred.reject(); 
			 }
		}).catch(function(err){
				console.log(err); 
				Toast.Error('Error','Error:' + err);
				deferred.reject();
			});
		return deferred.promise;	
  }
  
);