/*Hooks para controlar validacion, consumo y reversa de cupones*/

ButtonHooksManager.addHandler(['before_posTransactionTenderTransaction','before_posTransactionCash', 'before_posTransactionCreditCard','before_posTransactionCentralGiftCard','before_posTransactionGiftCertificate'],
  function($q,$log, ModelService,$http, Toast,PosFlagControlMain,DocumentPersistedData,alertService,$rootScope,$state,NotificationService) {
		var deferred = $q.defer();
		var existenCupones = false;	
		var documentSid = DocumentPersistedData.DocumentInformation.Sid;
		//console.log("Validando cupon cloudpromo");
		
					
		ModelService.get('Document',{sid:documentSid,cols:'*,item.*,item.discount.*'}).then(async function(data){
			
			var thisDocument= data[0];
			if(thisDocument.pos_flag1.substring(0,2) != "61"){
			
				var eliminadescuento = true;
				console.log(thisDocument);
				
				if(thisDocument.bt_info1 == "" || thisDocument.bt_udf1 != "Funcionarios"){
					console.log("no tiene cliente registrado o no es funcionario");
					deferred.resolve();
				}else{
					var suma_descuento = 0;
					var tieneDescuentoFuncionario = false;
					for (let item of thisDocument.items) {
						//console.log("Inicio");
						//console.log("Cupon");
						//console.log(item);
						tieneDescuentoFuncionario = false;
						var descuentositem = item.discounts;
						
						
						//console.log("inicio foreach para ver si tiene descuento funcionario")
						descuentositem.forEach((elementoDesc)=>{
							console.log(elementoDesc);
							if(elementoDesc.disc_promo_group == "FUNC"){
								tieneDescuentoFuncionario = true;

							}	
						});
						if(tieneDescuentoFuncionario ){
							if (item.item_type == 1) {
								suma_descuento = suma_descuento + item.discount_amt;
							}
							if (item.item_type == 2) {
								suma_descuento = suma_descuento - item.discount_amt;
							}		
						}

					}
					
					console.log(suma_descuento);
					if(suma_descuento > 0){
						NotificationService.ajaxLoader("Descuento Funcionario", "Estamos validando el saldo disponible para aplicar el descuento de funcionario, por favor espera un momento...");
						var reqUploadSettings3 = {
									url: "/api-tekappy/Api.php?url=getDisponibleDctoFuncionario",
									method: "POST",
									dataType: "json",
									contentType: 'application/json',
									params: {
										"numdocumento": thisDocument.bt_info1,
										"monto": suma_descuento
									},
								   headers: {
										"accept": "application/json; charset=utf-8;"
									}
						}; 
						$http(reqUploadSettings3).then(function (responseUpload3) {
									console.log(responseUpload3.data.estado);
									$(".modal").remove();
									$(".modal-backdrop").remove();
										
									if(responseUpload3.data.estado == "error"){
										
										
										var modalOptions555 = {
										   closeButtonText: 'Cerrar',
										   headerText: 'Error',
										   bodyText1: responseUpload3.data.msg,
										   bodyText2: ''
										};
										setTimeout(function () { waitingDialog.hide(); }, 0);
										alertService.showModal({}, modalOptions555)
										   .then(function (result) {
											   deferred.reject();
										   });
									}else{
											deferred.resolve();
									}			
									
						
						 },
						 function(){
							$(".modal").remove();
							$(".modal-backdrop").remove();
						
							var modalOptions555 = {
							   closeButtonText: 'Cerrar',
							   headerText: 'Atención',
							   bodyText1: 'Error: No se pudo validar el saldo disponible. por favor intentelo nuevamente.',
							   bodyText2: ''
							};
							setTimeout(function () { waitingDialog.hide(); }, 0);
							alertService.showModal({}, modalOptions555)
							   .then(function (result) {
								   deferred.reject();
							   });
						 });
						
					}else{
						console.log("no tiene aplicado descuento funcionario");
						deferred.resolve();
					}				
				}
						
			}else{
				deferred.resolve();
			}		
		});

		return deferred.promise;	
  }
  
);




ButtonHooksManager.addHandler(['before_navPosTenderPrintUpdate'],
  function($q,$log, ModelService,$http, Toast,PosFlagControlMain,DocumentPersistedData,alertService,$rootScope,$state,NotificationService) {
		var deferred = $q.defer();
		var existenCupones = false;	
		var documentSid = DocumentPersistedData.DocumentInformation.Sid;
		//console.log("Validando cupon cloudpromo");
		
					
		ModelService.get('Document',{sid:documentSid,cols:'*,item.*,item.discount.*'}).then(async function(data){
			
			var thisDocument= data[0];
			if(thisDocument.pos_flag1.substring(0,2) != "61"){
			
				var eliminadescuento = true;
				console.log(thisDocument);
				
				if(thisDocument.bt_info1 == "" || thisDocument.bt_udf1 != "Funcionarios"){
					console.log("no tiene cliente registrado o no es funcionario");
					deferred.resolve();
				}else{
					var suma_descuento = 0;
					var tieneDescuentoFuncionario = false;
					for (let item of thisDocument.items) {
						//console.log("Inicio");
						//console.log("Cupon");
						//console.log(item);
						tieneDescuentoFuncionario = false;
						var descuentositem = item.discounts;
						
						//console.log("inicio foreach para ver si tiene descuento funcionario")
						descuentositem.forEach((elementoDesc)=>{
							console.log(elementoDesc.discount_amt)
							if(elementoDesc.disc_reason == "FUNC"){
								tieneDescuentoFuncionario = true;

							}	
						});
						if(tieneDescuentoFuncionario ){
							if (item.item_type == 1) {
								suma_descuento = suma_descuento + item.discount_amt;
							}
							if (item.item_type == 2) {
								suma_descuento = suma_descuento - item.discount_amt;
							}		
						}

						console.log("Fin");
					}
					
					console.log(suma_descuento);
					if(suma_descuento > 0){
						NotificationService.ajaxLoader("Descuento Funcionario", "Estamos validando el saldo disponible para aplicar el descuento de funcionario, por favor espera un momento...");
						var reqUploadSettings3 = {
									url: "/api-tekappy/Api.php?url=getDisponibleDctoFuncionario",
									method: "POST",
									dataType: "json",
									contentType: 'application/json',
									params: {
										"numdocumento": thisDocument.bt_info1,
										"monto": suma_descuento
									},
								   headers: {
										"accept": "application/json; charset=utf-8;"
									}
						}; 
						$http(reqUploadSettings3).then(function (responseUpload3) {
									console.log(responseUpload3.data.estado);
									$(".modal").remove();
									$(".modal-backdrop").remove();
										
									if(responseUpload3.data.estado == "error"){
										
										
										var modalOptions555 = {
										   closeButtonText: 'Cerrar',
										   headerText: 'Error',
										   bodyText1: responseUpload3.data.msg,
										   bodyText2: ''
										};
										setTimeout(function () { waitingDialog.hide(); }, 0);
										alertService.showModal({}, modalOptions555)
										   .then(function (result) {
											   deferred.reject();
										   });
									}else{
										   /*Descontar saldo del descuento*/
										var reqUploadSettings4 = {
													url: "/api-tekappy/Api.php?url=getAplicaDctoFuncionario",
													method: "POST",
													dataType: "json",
													contentType: 'application/json',
													params: {
														"numdocumento": thisDocument.bt_info1,
														"monto": suma_descuento,
														"tipo_documento": thisDocument.pos_flag1,
														"sid": documentSid
													},
												   headers: {
														"accept": "application/json; charset=utf-8;"
													}
										}; 
										$http(reqUploadSettings4).then(function (responseUpload4) {
													console.log(responseUpload4.data.estado);
													$(".modal").remove();
													$(".modal-backdrop").remove();
														
													if(responseUpload4.data.estado == "error"){
														
														
														var modalOptions555 = {
														   closeButtonText: 'Cerrar',
														   headerText: 'Error',
														   bodyText1: responseUpload4.data.msg,
														   bodyText2: ''
														};
														setTimeout(function () { waitingDialog.hide(); }, 0);
														alertService.showModal({}, modalOptions555)
														   .then(function (result) {
															   deferred.reject();
														   });
													}else{
															deferred.resolve();
													}			
										 },
										 function(){
											$(".modal").remove();
											$(".modal-backdrop").remove();
										
											var modalOptions555 = {
											   closeButtonText: 'Cerrar',
											   headerText: 'Atención',
											   bodyText1: 'Error: No se pudo validar el saldo disponible. por favor intentelo nuevamente.',
											   bodyText2: ''
											};
											setTimeout(function () { waitingDialog.hide(); }, 0);
											alertService.showModal({}, modalOptions555)
											   .then(function (result) {
												   deferred.reject();
											   });
										 });
									}			
						 },
						 function(){
							$(".modal").remove();
							$(".modal-backdrop").remove();
						
							var modalOptions555 = {
							   closeButtonText: 'Cerrar',
							   headerText: 'Atención',
							   bodyText1: 'Error: No se pudo validar el saldo disponible. por favor intentelo nuevamente.',
							   bodyText2: ''
							};
							setTimeout(function () { waitingDialog.hide(); }, 0);
							alertService.showModal({}, modalOptions555)
							   .then(function (result) {
								   deferred.reject();
							   });
						 });
						
					}else{
						console.log("no tiene aplicado descuento funcionario");
						deferred.resolve();
					}				
				}
						
			}else{
				var eliminadescuento = true;
				console.log("Documento actual");
				console.log(thisDocument);
				
				if(thisDocument.bt_info1 == "" || thisDocument.bt_udf1 != "Funcionarios"){
					console.log("no tiene cliente registrado o no es funcionario");
					deferred.resolve();
				}else{
					
					console.log("Documento referecia");
					documentSidRef = thisDocument.ref_sale_sid;
					ModelService.get('Document',{sid:documentSidRef,cols:'*,item.*,coupon.*,discount.*'}).then(function(data){
						var eliminadescuento = true;
						var thisDocumentRef= data[0];
						console.log(thisDocumentRef);
						

						if(thisDocumentRef != undefined){
							
							var fecha_doc_actual = new Date(thisDocument.created_datetime);
							var fecha_doc_referencia = new Date(thisDocumentRef.created_datetime);
							
							console.log(fecha_doc_actual);
							console.log(fecha_doc_referencia);
							var mes_doc_actual =  fecha_doc_actual.getMonth();
							var mes_doc_referencia =  fecha_doc_referencia.getMonth();
							
							var suma_descuento = 0;
							var tieneDescuentoFuncionario = false;
							for (let item of thisDocument.items) {
								//console.log("Inicio");
								//console.log("Cupon");
								//console.log(item);
								tieneDescuentoFuncionario = false;
								var descuentositem = item.discounts;
								
								//console.log("inicio foreach para ver si tiene descuento funcionario")
								descuentositem.forEach((elementoDesc)=>{
									console.log(elementoDesc.discount_amt)
									if(elementoDesc.disc_reason == "FUNC"){
										tieneDescuentoFuncionario = true;

									}	
								});
								if(tieneDescuentoFuncionario ){
									if (item.item_type == 1) {
										suma_descuento = suma_descuento + item.discount_amt;
									}
									if (item.item_type == 2) {
										suma_descuento = suma_descuento - item.discount_amt;
									}		
								}

								console.log("Fin");
							}
							
							console.log(suma_descuento);
							if(suma_descuento < 0 && (mes_doc_actual == mes_doc_referencia)){
								NotificationService.ajaxLoader("Descuento Funcionario", "Estamos validando el saldo disponible para aplicar la devolucion de funcionario, por favor espera un momento...");
								
								var reqUploadSettings4 = {
												url: "/api-tekappy/Api.php?url=getAplicaDevFuncionario",
												method: "POST",
												dataType: "json",
												contentType: 'application/json',
												params: {
													"numdocumento": thisDocument.bt_info1,
													"monto": suma_descuento,
													"tipo_documento": thisDocument.pos_flag1,
													"sid": documentSid
												},
											   headers: {
													"accept": "application/json; charset=utf-8;"
												}
									}; 
									$http(reqUploadSettings4).then(function (responseUpload4) {
												console.log(responseUpload4.data.estado);
												$(".modal").remove();
												$(".modal-backdrop").remove();
													
												if(responseUpload4.data.estado == "error"){
													
													
													var modalOptions555 = {
													   closeButtonText: 'Cerrar',
													   headerText: 'Error',
													   bodyText1: responseUpload4.data.msg,
													   bodyText2: ''
													};
													setTimeout(function () { waitingDialog.hide(); }, 0);
													alertService.showModal({}, modalOptions555)
													   .then(function (result) {
														   deferred.reject();
													   });
												}else{
														deferred.resolve();
												}			
									 },
									 function(){
										$(".modal").remove();
										$(".modal-backdrop").remove();
									
										var modalOptions555 = {
										   closeButtonText: 'Cerrar',
										   headerText: 'Atención',
										   bodyText1: 'Error: No se pudo validar el saldo disponible. por favor intentelo nuevamente.',
										   bodyText2: ''
										};
										setTimeout(function () { waitingDialog.hide(); }, 0);
										alertService.showModal({}, modalOptions555)
										   .then(function (result) {
											   deferred.reject();
										   });
									 });
								
								
							}else{
								console.log("no tiene aplicado descuento funcionario");
								deferred.resolve();
							}
							
							
						}else{
							deferred.resolve();		
						}			
								
					});	
				
				}
			}		
		});

		return deferred.promise;	
	
		
  }
  
);