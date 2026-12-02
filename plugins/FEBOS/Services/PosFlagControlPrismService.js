
var PosFlagControlPrismService = ["ModalSolicitudCoordenadasService",'$q', '$http', '$cookieStore', 'ModelService', 'prismSessionInfo','NotificationService','ResourceNotificationService','$state','$uibModal','DocumentPersistedData','alertService',
    function (ModalSolicitudCoordenadasService,$q, $http, $cookieStore, ModelService, prismSessionInfo,NotificationService,ResourceNotificationService,$state,$uibModal,DocumentPersistedData,alertService) {


	//*****************************************************
	//BUSCAR LOS VALORES QUE SE NECESITAN PARA EL DOCUMENTO
	//*****************************************************
	function recargarDocumento(){
		var d = $q.defer();
		var documentSid = DocumentPersistedData.DocumentInformation.Sid;
		ModelService.get('Document',{sid:documentSid,cols:'pos_flag1,sid,row_version'}).then(function(data){
			var thisDocument= data[0];
			d.resolve(thisDocument);
		});
		return d.promise;
	};
		
		
	function reiniciaPosflag(){
		var posFlagIni = "39 BOLETA ELECT"
		sessionStorage.setItem('PFCONTROL_POSFGLAG1', posFlagIni);
		var d = $q.defer();
		var documentSid = DocumentPersistedData.DocumentInformation.Sid;
		ModelService.get('Document',{sid:documentSid,cols:'pos_flag1,sid,row_version'}).then(function(data){
			var thisDocument= data[0];
			thisDocument.pos_flag1=posFlagIni;
			thisDocument.save().then(function(){
					var docScope = angular.element(document.getElementById('tenderbutton')).scope();
					docScope.refreshTransactionDetails(false);
					d.resolve();
				}).catch(function(err){
					console.log(err);
					d.reject();
				});
		});
		return d.promise;
		
	};	

	//**************************************************************
	//BUSCA TODOS LOS VALORES PARA ELDOCUMENTO ENVIADO POR PARAMETRO
	//**************************************************************
	function recargarDocumentoSid(documentSid){
		var d = $q.defer();
		if(documentSid.length>0){
			ModelService.get('Document',{sid:documentSid,cols:'*'}).then(function(data){
				var thisDocument= data[0];
				d.resolve(thisDocument);
			});
		}else{
			d.reject();
		}
		
		return d.promise;
	};
	
	return {
		//*****************
		//BUSCA DOC POR SID
		//*****************
		getDocumentBySid: function(sid){
			return recargarDocumentoSid(sid);
		},
		
		//*****************
		//ACTUALIZA POSFLAG 
		//*****************
		updatePosFlag: function(posId,posValue){
			var d 	 = $q.defer();
			recargarDocumento().then(function(thisDocument){
				if(posId==1){
					thisDocument.pos_flag1=posValue.flag_option;
				}
				/*if(thisDocument.pos_flag1.substr(0,2) == "61")
				{
					var dataConfiguracion;
					var UrlCoordenadas;
					ModelService.get('Proxy').
					then(function(datawk){
						workstation_name= datawk[0]['workstation_name'];
						ModelService.get('Proxy',{filter:'workstation_name,eq,'+ workstation_name,cols:'sid'})
						.then(function(data){

							ModelService.get('ProxyExtension',{proxy_sid:data[0].sid,cols:'*'})
							.then(function(datas){
								
								console.log(datas[0]);
								if(datas[0] === undefined || datas[0] === "undefined" || datas[0] === "" ){
									console.log("entre al if");
									var modalOptions555 = {
										   closeButtonText: 'Cerrar',
										   headerText: 'Error',
										   bodyText1: 'No se encuentra configurada el proxy para esta estacion de trabajo',
										   bodyText2: ''
										};
										setTimeout(function () { waitingDialog.hide(); }, 0);
										alertService.showModal({}, modalOptions555)
										   .then(function (result) {
											   reiniciaPosflag();
											   deferred.reject();
										   });
								}else{	
									dataConfiguracion = datas[0]['configuration'];
									if(dataConfiguracion === undefined || dataConfiguracion === "undefined" || dataConfiguracion === "" ){
										var modalOptions555 = {
											   closeButtonText: 'Cerrar',
											   headerText: 'Error',
											   bodyText1: 'El campo configuracion del proxy local esta vacio',
											   bodyText2: ''
											};
											setTimeout(function () { waitingDialog.hide(); }, 0);
											alertService.showModal({}, modalOptions555)
											   .then(function (result) {
												   reiniciaPosflag();
												   deferred.reject();
											   });
									
									
									}else{
										var lisconfiguration = JSON.parse(datas[0]['configuration']);
										UrlCoordenadas= lisconfiguration.UrlCoordenadas;
										
										if(UrlCoordenadas === undefined || UrlCoordenadas === "undefined" || UrlCoordenadas === "" ){
											var modalOptions555 = {
											   closeButtonText: 'Cerrar',
											   headerText: 'Error',
											   bodyText1: 'No se encuentra configurada la URL del sistema de validacion de coordenadas.',
											   bodyText2: ''
											};
											setTimeout(function () { waitingDialog.hide(); }, 0);
											alertService.showModal({}, modalOptions555)
											   .then(function (result) {
												   reiniciaPosflag();
												   deferred.reject();
											   });
											
										}else{
											var arrLetras = ['A','B','C','D','E','F','G','H','I','J'];
											var arrNum = ['1','2','3','4','5'];
											letra1 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
											numero1 = arrNum[Math.floor(Math.random() * arrNum.length)];
											letra2 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
											numero2 = arrNum[Math.floor(Math.random() * arrNum.length)];
											letra3 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
											numero3 = arrNum[Math.floor(Math.random() * arrNum.length)];
											
											var modalOptions =  {
																closeButtonText: 'Cancelar',
																headerText: 'Coordenadas',
																actionButtonText: 'Continuar',
																bodyText1: 'Favor ingresar coordenadas de autorizacion',
																C1: letra1+numero1,
																C2: letra2+numero2,
																C3: letra3+numero3
																};
											setTimeout(	function () { waitingDialog.hide(); }, 0);
											ModalSolicitudCoordenadasService.showModal({}, modalOptions).then
											(function (result) 
												{ 
													console.log(result);
													if(result == 'Error'){
														var modalOptions = {
															  closeButtonText: 'Cerrar',
															   headerText: 'Error',
															   bodyText1: 'Las coordenadas ingresadas no son validas.',
															   bodyText2: ''
														   };
														   $(".modal").remove();
														   $(".modal-backdrop").remove();
														   setTimeout(function () { waitingDialog.hide(); }, 0);
														   alertService.showModal({}, modalOptions)
															   .then(function (result) {
																   reiniciaPosflag();
																   deferred.reject();
															   });
														
													}else{	
														if(result == 'No'){
															reiniciaPosflag();
															deferred.reject();
														}else{
															var reqUploadSettings = {
																		url: UrlCoordenadas,
																		method: "POST",
																		dataType: "json",
																		contentType: 'application/json',
																		params: {
																			"json": result
																		},
																	   headers: {
																			"accept": "application/json; charset=utf-8;"
																		}
															}; 
															$http(reqUploadSettings).then(function (responseUpload) {
																var respuesta = responseUpload.data;
																if (respuesta.estado == "error") {
																	var modalOptions555 = {
																	   closeButtonText: 'Cerrar',
																	   headerText: 'Error',
																	   bodyText1: 'Error: '+respuesta.msg,
																	   bodyText2: ''
																	};
																	setTimeout(function () { waitingDialog.hide(); }, 0);
																	alertService.showModal({}, modalOptions555)
																	   .then(function (result) {
																		   reiniciaPosflag();
																		   deferred.reject();
																	   });
																}else{
																	if(respuesta[0].ESTADO == "0"){
																		var modalOptions555 = {
																		   closeButtonText: 'Cerrar',
																		   headerText: 'Error',
																		   bodyText1: 'Las coordenadas ingresadas no son validas',
																		   bodyText2: ''
																		};
																		setTimeout(function () { waitingDialog.hide(); }, 0);
																		alertService.showModal({}, modalOptions555)
																		   .then(function (result) {
																			   reiniciaPosflag();
																			   deferred.reject();
																		   });
																	}else{
																		deferred.resolve();
																	}			
																}											
															}, function (error) {		
																var modalOptions555 = {
																   closeButtonText: 'Cerrar',
																   headerText: 'Error',
																   bodyText1: 'Error: No fue posible conectarse con servidor de validaciones',
																   bodyText2: ''
																};
																setTimeout(function () { waitingDialog.hide(); }, 0);
																alertService.showModal({}, modalOptions555)
																   .then(function (result) {
																	   reiniciaPosflag();
																	   deferred.reject();
																   });
															
															});
															
														}	
													}
												}
											);
											
										}
									}			
								}
							});

						});
							
					});

				}*/
				sessionStorage.setItem('PFCONTROL_POSFGLAG1', thisDocument.pos_flag1);
				
				thisDocument.save().then(function(){
					var docScope = angular.element(document.getElementById('tenderbutton')).scope();
					docScope.refreshTransactionDetails(false);
					d.resolve();
				}).catch(function(err){
					console.log(err);
					d.reject();
				});
			});
			
			return d.promise;
			 
		},

		updateFiscalDocID:function(fiscal_doc_id_no)
		{
			var x=fiscal_doc_id_no;
			recargarDocumento();
			
		},
		
		//***********************************************
		//BUSCAR LOS VALORES CONFIGURADOS PARA EL POSFLAG
		//***********************************************
		getPosFlagOptions: function(){
			var d 	= $q.defer();
			var sbs = prismSessionInfo.get().subsidiarysid;
			var req=$http({
				method:"GET",
				url:"/v1/rest/posflag?cols=name,flag_no,option.flag_option,option.is_active&filter=(subsidiary_sid,eq,"+sbs+")",
				headers:{
					'Accept':"application/json",
					'Auth-Session': sessionStorage.getItem('PRISMAUTH')
				}
			})
			
			req.then(function(data){
				d.resolve(data);
			});
			return d.promise;
		},

		
	};
  
}];


var app = window.angular.module('prismPluginsVyV.service.PosFlagControlPrismService', [])
    .service('PosFlagControlPrismService', PosFlagControlPrismService);
