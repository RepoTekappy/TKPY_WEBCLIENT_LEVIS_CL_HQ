var VyVConfiguraciones = ["$http", "$scope","$location", "$window", "$q", "DocumentPersistedData", "ExternalDataService", "ModelService", "$state", "$stateParams", "$timeout", "$log", "NotificationService", "PrismUtilities", "prismSessionInfo", "$rootScope","ShopperDisplay","LineDisplay","$uibModal","$translate", "ModalAnulacionTBKComanAdminService","ModalInyeccionHISTVentaService", 'alertService',
	function ($http, $scope,$location, $window, $q, DocumentPersistedData, ExternalDataService, ModelService, $state, $stateParams, $timeout, $log, NotificationService, PrismUtilities, prismSessionInfo, e, ShopperDisplay, LineDisplay,$uibModal, $translate, ModalAnulacionTBKComanAdminService, ModalInyeccionHISTVentaService,alertService) {
    'use strict';
	
	var deferred = $q.defer();
	$scope.showTBKArea = !0;
	
	$scope.goToConfiguraciones = function () {

		ShopperDisplay.Clear();
		LineDisplay.ClearDisplay();

		(!1 !== DocumentPersistedData.DocumentInformation.NewFlag && (DocumentPersistedData.DocumentInformation.Tenders.Taken.length || DocumentPersistedData.DocumentInformation.Tenders.Given.length)) ? NotificationService.addAlert("3222", "2351") : $location.url('vyvconfig');

	}
	$scope.openurl = function(url){
        window.open(url, '_blank');   // may alse try $window
    }
	
	
	$scope.VyVcambiarTab = function(t) {
		/*switch (t) {
			case 0:
				$scope.showCustomerArea = !1, $scope.showReportArea = !1, $scope.showPOSArea = !0;
				break;
			case 99:
				$scope.showCustomerArea = !1, $scope.showReportArea = !1, $scope.showPOSArea = !1
		}*/
		switch (t) {
			case 0:
				$scope.showTBKArea = !0;
				$scope.showHISTArea = !1;
				break;
			case 1:
				$scope.showTBKArea = !1;
				$scope.showHISTArea = !0;
				break;	
		}
	}

    $scope.enviarComandoTBK = function ($event) {
		try {
			var comando = $event;
			var continuar = true;
			
			if($event == "1200"){
				continuar = false;
				var modalOptions = {
                   closeButtonText: 'Cancelar',
                   actionButtonText: 'Continuar',
                   headerText: 'Solicitud de informaci\u00F3n',
                   bodyText1: 'Ingrese el número de operaci\u00F3n que desea Anular. ' 
               };
               
               ModalAnulacionTBKComanAdminService.showModal({}, modalOptions)
               .then(function (resultContinuar) {
                   if (resultContinuar.split(';')[0]=="Si") 
                   {
						comando = resultContinuar.split(';')[1];
						ejecutarComando($scope, $q, comando)
					   .then(function (resultUpdate) {
						   if (resultUpdate === true) {
							deferred.resolve();
						   }
						   else {
								deferred.reject();
						   }
					   })
					   .catch(function (err) {
						   deferred.reject();
					   });
                   }
                   else
                   {
                       $(".modal").remove();
                       $(".modal-backdrop").remove();
					   continuar = false;
                   }
               });
			  
			}else{	
				ejecutarComando($scope, $q, comando)
					   .then(function (resultUpdate) {
						   if (resultUpdate === true) {
							deferred.resolve();
						   }
						   else {
								deferred.reject();
						   }
					   })
					   .catch(function (err) {
						   deferred.reject();
					   });
			}	

			deferred.resolve();
		} catch (err) {
				console.log(err.message);
        }	
    };
	
	
	$scope.enviarComandoHist = function ($event) {
		try {
			var comando = $event;
			var continuar = true;
			
			if($event == "0100"){
				continuar = false;
				var modalOptions = {
                   closeButtonText: 'Cancelar',
                   actionButtonText: 'Continuar',
                   headerText: 'Solicitud de informaci\u00F3n',
                   bodyText1: 'Ingrese el número de documento histórico que desea inyectar a Prism.' 
               };
               
               ModalInyeccionHISTVentaService.showModal({}, modalOptions)
               .then(function (resultContinuar) {
                   if (resultContinuar.split(';')[0]=="Si") 
                   {
						var doc_no = resultContinuar.split(';')[1];
						NotificationService.ajaxLoader($translate.instant('E-203'), $translate.instant('E-204'));
						
						var reqUploadSettings = {
												url: vyv_api_rest_php+"/Api.php?url=getCabVenta",
												method: "POST",
												dataType: "json",
												contentType: 'application/json',
												params: {
													"numdocumento": doc_no
												},
											   headers: {
													"accept": "application/json; charset=utf-8;"
												}
									}; 
									$http(reqUploadSettings).then(function (responseUpload) {
										var respuesta = responseUpload.data;
										if (respuesta.estado == "error") {
											$(".modal").remove();
											$(".modal-backdrop").remove();
											
											var modalOptions555 = {
											   closeButtonText: 'Cerrar',
											   headerText: 'Atención',
											   bodyText1: respuesta.msg,
											   bodyText2: ''
											};
											setTimeout(function () { waitingDialog.hide(); }, 0);
											alertService.showModal({}, modalOptions555)
											   .then(function (result) {
												   deferred.reject();
											   });
										}else{
												/*Aqui inyectar Venta*/
												var cabecera = respuesta[0];
												var store_sid_tiendaActual = prismSessionInfo.get().storesid;
												
												
												ModelService.get('Store',{cols:'*',filter:'store_number,eq,'+vyv_tienda_main_inyecccion_venta}).then(function(data){
													var tiendaMain = data[0];
													
													var newVenta = ModelService.create('Document');
													newVenta.document_number = doc_no;
													newVenta.fiscal_document_number = doc_no;
													newVenta.pos_flag1 = cabecera.DOCUMENTO;
													newVenta.created_datetime = cabecera.FECHA;
													newVenta.origin_application = 'HISTORICO'
													newVenta.original_store_code= tiendaMain.store_code;
													newVenta.original_store_number= tiendaMain.store_number;
													newVenta.original_store_uid= tiendaMain.sid;
													newVenta.store_number = tiendaMain.store_number;
													newVenta.store_code= tiendaMain.store_code;
													newVenta.store_name= tiendaMain.store_name;
													newVenta.store_uid= tiendaMain.sid;
													
													if(store_sid_tiendaActual == "0"){
														store_sid_tiendaActual = tiendaMain.sid;
													}	
													
													var reqUploadSettings2 = {
																url: vyv_api_rest_php + "/Api.php?url=getDetVenta",
																method: "POST",
																dataType: "json",
																contentType: 'application/json',
																params: {
																	"numdocumento": doc_no
																},
															   headers: {
																	"accept": "application/json; charset=utf-8;"
																}
													}; 
													$http(reqUploadSettings2).then(function (responseUpload2) {
														var respuesta2 = responseUpload2.data;
														if (respuesta2.estado == "error") {
															$(".modal").remove();
															$(".modal-backdrop").remove();
															
															var modalOptions555 = {
															   closeButtonText: 'Cerrar',
															   headerText: 'Atención',
															   bodyText1: respuesta2.msg,
															   bodyText2: ''
															};
															setTimeout(function () { waitingDialog.hide(); }, 0);
															alertService.showModal({}, modalOptions555)
															   .then(function (result) {
																   deferred.reject();
															   });
														}else{
															var cantidadElementos = respuesta2.length;
															newVenta.insert().then(async function(venta){
																	 
																	 var contador = 0;
																	 var total = 0;
																	 var cantidad_items = respuesta2.length;
																	 for (let i = 0; i < cantidad_items; i++) {
																		var newItem = ModelService.create('Item');
																		newItem.invn_sbs_item_sid = respuesta2[i].SID;
																		newItem.quantity = respuesta2[i].QTY;
																		newItem.manual_disc_type = 0;
																		newItem.manual_disc_value = respuesta2[i].ITEMPRICE;
																		
																		await newVenta.itemAdd(newItem);
																		contador = contador + 1;
																		if(contador == cantidad_items){
																			var newTender = ModelService.create('Tender');
																			newTender.taken = cabecera.PAYMENT;
																			newTender.tender_type = 1;
																			newTender.tender_name = 'Efectivo';

																			await newVenta.addTender(newTender);
																			
																			
																			var reqUploadSettings3 = {
																						url: vyv_api_rest_php +"/Api.php?url=getCierraVenta",
																						method: "POST",
																						dataType: "json",
																						contentType: 'application/json',
																						params: {
																							"numdocumento": doc_no,
																							"store_sid":store_sid_tiendaActual+""
																						},
																					   headers: {
																							"accept": "application/json; charset=utf-8;"
																						}
																			}; 
																			$http(reqUploadSettings3).then(function (responseUpload3) {
																						/*PONER PUT VIA WEBCLIENT*/
																						documentSid = venta.sid;
																						venta.row_version = 3;
																						venta.save().then(function(data){
																										console.log("guarde");
																									  });
																						
																						$(".modal").remove();
																						$(".modal-backdrop").remove();
																						var modalOptions555 = {
																						   closeButtonText: 'Cerrar',
																						   headerText: 'Exito',
																						   bodyText1: 'el documento fue inyectado exitosamente',
																						   bodyText2: ''
																						};
																						setTimeout(function () { waitingDialog.hide(); }, 0);
																						alertService.showModal({}, modalOptions555)
																						   .then(function (result) {
																							   deferred.resolve();
																						   });
																			
																			 },
																			 function(){
																				$(".modal").remove();
																				$(".modal-backdrop").remove();
																			
																				var modalOptions555 = {
																				   closeButtonText: 'Cerrar',
																				   headerText: 'Atención',
																				   bodyText1: 'Error: No fue posible finalizar documento',
																				   bodyText2: ''
																				};
																				setTimeout(function () { waitingDialog.hide(); }, 0);
																				alertService.showModal({}, modalOptions555)
																				   .then(function (result) {
																					   deferred.reject();
																				   });
																			 });
																			
																		}
																	}
																
																
																	if(cantidad_items == 0){
																		$(".modal").remove();
																				$(".modal-backdrop").remove();
																			
																				var modalOptions555 = {
																				   closeButtonText: 'Cerrar',
																				   headerText: 'Atención',
																				   bodyText1: 'El documento no contiene items activos.',
																				   bodyText2: ''
																				};
																				setTimeout(function () { waitingDialog.hide(); }, 0);
																				alertService.showModal({}, modalOptions555)
																				   .then(function (result) {
																					   deferred.reject();
																				   });
																		
																	}	
																},
																 function(){
																	 $(".modal").remove();
																	$(".modal-backdrop").remove();
																
																	var modalOptions555 = {
																	   closeButtonText: 'Cerrar',
																	   headerText: 'Atención',
																	   bodyText1: 'Error: No fue posible inyectar el documento',
																	   bodyText2: ''
																	};
																	setTimeout(function () { waitingDialog.hide(); }, 0);
																	alertService.showModal({}, modalOptions555)
																	   .then(function (result) {
																		   deferred.reject();
																	   });
																 });
														

															}
															
													}, function (error) {	
															$(".modal").remove();
															$(".modal-backdrop").remove();
														
															var modalOptions555 = {
															   closeButtonText: 'Cerrar',
															   headerText: 'Atención',
															   bodyText1: 'Error: No fue posible conectarse con servidor de validaciones',
															   bodyText2: ''
															};
															setTimeout(function () { waitingDialog.hide(); }, 0);
															alertService.showModal({}, modalOptions555)
															   .then(function (result) {
																   deferred.reject();
															   });
														
														});
												});
										}											
									}, function (error) {	
										$(".modal").remove();
										$(".modal-backdrop").remove();
									
										var modalOptions555 = {
										   closeButtonText: 'Cerrar',
										   headerText: 'Atención',
										   bodyText1: 'Error: No fue posible conectarse con servidor de validaciones',
										   bodyText2: ''
										};
										setTimeout(function () { waitingDialog.hide(); }, 0);
										alertService.showModal({}, modalOptions555)
										   .then(function (result) {
											   deferred.reject();
										   });
									
									});
                   }
                   else
                   {
                       $(".modal").remove();
                       $(".modal-backdrop").remove();
					   continuar = false;
                   }
               });
			  
			}else{	
				console.log("");
			}	

		} catch (err) {
				console.log(err.message);
        }	
    };

    return deferred.promise;
	 
	 
	 
	function ejecutarComando(scope,$q, comando){
       var deferred = $q.defer();
       var promise = deferred.promise;

		NotificationService.ajaxLoader($translate.instant('E-111'), $translate.instant('E-112'));

		var reqSettings = {
			url: "/v1/rest/callComandosAdministrativos",
			method: "POST",
			dataType: "json",
			contentType: 'application/json',
			params: {
				"comando": comando
			},
			headers: {
				"accept": "application/json; charset=utf-8;",
				"Access-Control-Allow-Origin": "*"
			}
		};
		$http(reqSettings).then(function (response) {
			try {
				var respuesta = angular.fromJson(response.data);
				if (!respuesta.code && !respuesta.ErrorCode && respuesta.OverallResult !== 'Failure' && response.status!== 501) {
					$(".modal").remove();
					$(".modal-backdrop").remove();
				} else {
					if (respuesta.OverallResult === 'Failure' && respuesta.CardPAN) {
						printDeclinedReceipt(respuesta);
					} else {
						if (respuesta.errorcode || response.statusText) { // if there is actual error text, show that otherwise show generic error
							if(respuesta.strMessage === undefined  ||  respuesta.strMessage === "undefined" ||  respuesta.strMessage === "" ){
									NotificationService.addAlert('No existe comunicacion con el POS', '1185');
							}else{
								NotificationService.addAlert(respuesta.strMessage, 'E-102');
							}	
						} else {
							NotificationService.addAlert('No existe comunicacion con el POS', '1185');
						}
					}
					ShopperDisplay.Redraw();
					$(".modal").remove();
					$(".modal-backdrop").remove();
				}
			} catch (err) {
				$(".modal").remove();
				$(".modal-backdrop").remove();
				NotificationService.addAlert('ha ocurrido un error en el proceso de envio de comandos:' + err.message, '1185');

			}

		}, function (response) {
			$(".modal").remove();
			$(".modal-backdrop").remove();
			if (response.ErrorCode || response.ErrorText) { // if there is actual error text, show that otherwise show generic error
			   NotificationService.addAlert(response.ErrorText, '1185');
			} else {
				NotificationService.addAlert('No existe comunicación con el POS', '1185');
			}
			ShopperDisplay.Redraw(); // redraw shopper display
		});
       
	   deferred.resolve(true);
       return promise;
	} 
	 
}];


var app = window.angular.module('prismPluginsVyV.controller.VyVConfiguraciones', [])
	.controller('VyVConfiguraciones', VyVConfiguraciones);
	
window.angular.module('prismPluginsVyV.module.VyVConfiguracionesRouteModule', [], null)
    .config(function($stateProvider, $urlRouterProvider) {

		$stateProvider 
		  .state({
			name: "vyvconfig",
			url: "/vyvconfig",
			templateUrl: function() {
				return "/customizations/views/vyv/configuraciones.htm"
			},
			controller: VyVConfiguraciones});
	});
