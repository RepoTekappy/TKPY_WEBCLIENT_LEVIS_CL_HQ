/**
 * V.1.0
 * ButtonHook corre antes de Print/Update de Document
 * Procesa de forma especial los documentReturn
 * Para enviar DTE a TCI
 */
ButtonHooksManager.addHandler(['before_navPosTenderUpdateOnly','before_navPosTenderPrintUpdate'],
  function($q,$log,$uibModal, ExternalDataService,ModelService,$http, Toast,modalNCReqInfService,PrintersService,ModelService2,alertService) {
	var deferred = $q.defer();
	var NroCopia=1;

	
		
	
	scope = ExternalDataService.scope; 

	switch(scope.document.pos_flag1.substring(0,2))
	{
		case "33": DocType='33';
									blnNotificar=true;
					
									break;
		case "39":     DocType='39';
									blnNotificar=true;
					
									break;
		case "61":     DocType='61';
									blnNotificar=true;
									
									break;
		case "00": 		DocType='00';
									blnNotificar=false;
									break;
		case "01": 		DocType='01';
									blnNotificar=false;
									break;
		case "02": 		DocType='02';
									blnNotificar=false;
									break;								
	}
	
	function updateInvoice(scope, $q, Folio, Comment1, Comment2, status, TED, URLPDF, serie)
	{
		var deferred = $q.defer();
		var promise = deferred.promise;
		
		ModelService.get('Document', { sid: scope.document.sid })
		.then(function(invoiceDoc)
		{
			scope.document = invoiceDoc[0];
			if (Comment1 != "")
			{
				if (scope.document.comment1=='')
					scope.document.comment1 = Comment1;
			}
				
			if (Comment2 != "")
				scope.document.comment2 = 'RP';
				//scope.document.comment2 = Comment2;
			if (Folio != "")
			{
				scope.document.doc_no = Folio;
				scope.document.tracking_number =serie +'-'+ Folio;
				scope.document.fiscal_document_number = Folio;
			}
			if (status != "")
				scope.document.status = status;
			if (TED != "")
				scope.document.udf_clob1 = TED;
			
			scope.document.save().then(function(data)
			{
				deferred.resolve(true);
			});
		}, function(){deferred.reject('');
		});
		
		return promise;
					
		}
		
			function SearchInfoOriginalDocument(scope,$q,invc_sid){
				var deferredOD = $q.defer();
				var promiseOD= deferredOD.promise;
				var headers;
				var incluirColCentral;
				if (scope.prefs.centrals_returns_enabled) {
					headers = {'Centrals-Mode': 'Primary'};
					incluirColCentral=',from_centrals';
				}
				$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Buscando Info Doc Original en PRISM");

				ModelService.get('Document', { 
					cols:'tracking_number,POS_flag1,CREATED_DATETIME,store_code,workstation_number'+ incluirColCentral ,
					filter: 'sid,eq,'+invc_sid
				}, headers).then(function(invoiceDocOD){
					if (invoiceDocOD.length==0)
					{
						$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - No encontro Info Doc Original SID:" + invc_sid);

						deferredOD.reject('Error buscando el documento original de la Nota de Cr\u00E9dito. No se encontro');
						
					}
					else
					{
						var invcOriginal = invoiceDocOD[0];
						var TipoDocOrig=invcOriginal.pos_flag1.substring(0,2);
						$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Encontro Info Doc Original SID:" + invc_sid + ", Tipo Doc Orig:" + TipoDocOrig +  ", Tienda:" + invcOriginal.store_code + ", Folio:" + invcOriginal.tracking_number +  ", Fecha:" + invcOriginal.created_datetime);
						var dateSinHora= invcOriginal.created_datetime.replace('T',' ').split(' ')[0];
						$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - fecha sin hora:" + dateSinHora);
						//var dateDoc = new Date(dateSinHora);

						//dateDoc = new Date(dateSinHora.split('/')[2]+'-'+dateSinHora.split('/')[1]+'-'+dateSinHora.split('/')[0]);

						//var dateDocFormated= dateDoc.getFullYear() +'-' + (dateDoc.getMonth()+1).toString().padStart(2, "0") +'-' + dateDoc.getDate().toString().padStart(2, "0");
						var dateDocFormated="";
						var dateDocFormatedV9="";
						var caractersplit="";
						if (dateSinHora.indexOf("-")>0)//Hora com -
							caractersplit="-";
						else
							caractersplit="/";

						
						if (dateSinHora.split(caractersplit)[2].length==4)//la fecha viene con el año al final
						{
							dateDocFormated= dateSinHora.split(caractersplit)[2] +'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'-' + dateSinHora.split(caractersplit)[0].padStart(2, "0");
							dateDocFormatedV9= dateSinHora.split(caractersplit)[0].padStart(2, "0")  +'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'/' + dateSinHora.split(caractersplit)[2];
						}
						else
						{
							dateDocFormated= dateSinHora.split(caractersplit)[0] +'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'-' + dateSinHora.split('-')[2].padStart(2, "0");
							dateDocFormatedV9= dateSinHora.split(caractersplit)[2].padStart(2, "0")  +'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'/' + dateSinHora.split('-')[0];
						}
							
						
						
						

						$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Despues de Formatear fecha:" + dateDocFormated);
						//var dateDocFormatedV9= (dateDoc.getMonth()+1).toString().padStart(2, "0")  +'/' + dateDoc.getDate().toString().padStart(2, "0") + '/' + dateDoc.getFullYear();

						

						//var result = TipoDocOrig+String.fromCharCode(165)+invcOriginal.tracking_number+String.fromCharCode(165)+dateDocFormated+String.fromCharCode(165)+invcOriginal.pos_flag1+String.fromCharCode(165)+invcOriginal.store_code+String.fromCharCode(165)+invcOriginal.workstation_number+String.fromCharCode(165)+dateDocFormatedV9; 
						var result = TipoDocOrig+";"+invcOriginal.tracking_number+";"+dateDocFormated+";"+invcOriginal.pos_flag1+";"+invcOriginal.store_code+";"+invcOriginal.workstation_number+";"+dateDocFormatedV9;
						deferredOD.resolve(result);
					}
				},function(){deferredOD.reject('Error buscando el documento original de la Nota de Cr\u00E9dito');});

			return promiseOD;
			}

				function ValidateIfReqInfoDocOriginal(scope,$q,DocType){
			var deferredIDO= $q.defer();
			var promiseIDO= deferredIDO.promise;

			if (DocType=='61') //VERIFICAR SI TIENE INFO DEL DOC ORIGINAL
			{
				
				if (scope.document.ref_sale_sid == "")
				{
					if (scope.document.comment1!='')//ES UNA DEVOLUCION DE IRS
					{
						//REF;39 BOLETA ELECT;2884667;1;121;18/07/2023;MPOnline
						Comment1=scope.document.comment1;
						//39;546;2023-07-18;39 BOLETA ELECT;;;07/18/2023
						var fechaFormatoAnoMesDia= Comment1.split(';')[5].split('/')[2] + '-' + Comment1.split(';')[5].split('/')[1]  + '-' + Comment1.split(';')[5].split('/')[0] 
						deferredIDO.resolve(Comment1.split(';')[1].substring(0,2)+ ";"+ Comment1.split(';')[2]+ ";"+fechaFormatoAnoMesDia+ ";"+ Comment1.split(';')[1]+ ";"+Comment1.split(';')[4]+ ";"+Comment1.split(';')[3]+ ";"+Comment1.split(';')[5]);
					}
					else//NO ES UNA DEVOLUCION DE IRS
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
								
								//39;546;2023-07-18;39 BOLETA ELECT;;;07/18/2023
								infoFCOriginalNC =  resultContinuar.split(';')[2].substring(0,2)+";"+resultContinuar.split(';')[1]+";"+dateDocFormated+";"+resultContinuar.split(';')[2]+";"+";"+";"+dateDocFormatedV9; 
								Comment1 = "REF:" + resultContinuar.split(';')[2] + ";"+resultContinuar.split(';')[1] + ";;;" + dateDocFormatedV9;
								deferredIDO.resolve(infoFCOriginalNC);
							}
							else
							{
								deferredIDO.reject("No");
							}
						});
					}
					
					
				}
				else
				{
						SearchInfoOriginalDocument(scope,$q, scope.document.ref_sale_sid)
					.then(function(dataReturn){
						//Comment1 ="REF:" + dataReturn.split(String.fromCharCode(165))[3] + ";"+dataReturn.split(String.fromCharCode(165))[1] + ";" + dataReturn.split(String.fromCharCode(165))[5] + ";" + dataReturn.split(String.fromCharCode(165))[4] + ";" + dataReturn.split(String.fromCharCode(165))[6];
						//Comment1 ="REF:39 BOLETA ELECT;1028;1;001;16/02/2023
						Comment1 ="REF:" + dataReturn.split(';')[3] + ";"+dataReturn.split(';')[1] + ";" + dataReturn.split(';')[5] + ";" + dataReturn.split(';')[4] + ";" + dataReturn.split(';')[6];
						deferredIDO.resolve(dataReturn); //"39;1028;16-02-2023;39 BOLETA ELECT;001;1;16/02/2023"
							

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
		
	
	//alert('Tipo Documento: ' + scope.document.pos_flag1);
	//Toast.Success('Facturación Electrónica', scope.document.pos_flag1 + ' generada exitosamente: ');
	//Toast.Error('Facturación Electrónica','No se pudo actualizar el documento en PRISM con la información Fiscal.');
	console.log("Validando blnNotificar "+blnNotificar);
	if (blnNotificar == true)
	{
		console.log("voy a generar el DTE 1");
		ValidateIfReqInfoDocOriginal(scope,$q,DocType)
		.then(function(dataReturn) {
			console.log("voy a generar el DTE 2");
			var dataDevolucion = dataReturn;
			ModelService.get('Customization', { 
						filter:'name,eq,VyVProxy',
						cols:'configuration' 
					}).then(function(config){
						if (config.length>0)
						{
							FEGeneralConfig = config[0].configuration;
							var custom = angular.fromJson(FEGeneralConfig);
							var strRUT = custom.RUTEMPRESA_FISCAL;
							var strURL = custom.URL_ARPIS_FE;
							var strACTECO = custom.ACTECO;
							var strRznSocial = custom.RZNSOCIAL;
							var strGiroEmisor = custom.GIROEMISOR;
							var strURLARPIS_LINKPDF = custom.URL_ARPIS_LINKPDF;
							var strUSER_LINKPDF = custom.USUARIO_LINKPDF;
							var strPWD_LINKPDF = custom.PWD_LINKPDF;
							
								
							var reqValidateFoliosRest = {
									url: "/v1/rest/callDTEVyV",
									   method: "POST",
									   dataType: "json",
									   data: { "documentID": scope.document.sid },
									   headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
							};	
								
								$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Lo que se envia como COMMENT1:" + dataReturn);

								var blnContinuarFE = true;
								$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Enviando a Crear Documento Electronico");

								waitingDialog.show('Iniciando Proceso de Notificaci\u00F3n de  Documento Electr\u00F3nico');

								$http(reqValidateFoliosRest).then(function(responseValFacElec)
								{
									
									$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Proceso de validacion respondio");
									
									if (responseValFacElec.status == 200) 
									{
										var dataResponsec = angular.fromJson(responseValFacElec.data);
										var dataResponseValFacElec = angular.fromJson(dataResponsec.msg);
										console.log(dataResponseValFacElec);
										var respStatus = dataResponseValFacElec.status;
										console.log("voy a validar");
										console.log(respStatus);
							
										if (respStatus == "OK")
										{
											var FolioNo = dataResponseValFacElec.folio;
											var Serie = dataResponseValFacElec.serie;
											var Comment1 = "";
											var Comment2 = "";
											var URLPDF = "";
											var TED = "";
											try
											{
												TED = atob(dataResponseValFacElec.ted);
											}
											catch {}
											// Update fields PRISM
											updateInvoice(scope, $q, FolioNo, Comment1, Comment2, "", TED,URLPDF,Serie)
											.then(function(resultUpdate)
											{
												if (resultUpdate === true)
												{
													//$(".modal").remove();
													//$(".modal-backdrop").remove();
													setTimeout(function () { waitingDialog.hide(); }, 0);
													

													if (DocType=='61')
														Toast.Success('Nota de Credito Generada y Firmada Exitosamente. Folio: ' + Serie +'-'+ FolioNo);
													if (DocType=='33')
														Toast.Success('Factura Generada y Firmada Exitosamente. Folio: ' + Serie +'-'+ FolioNo);
													if (DocType=='39')
														Toast.Success('Boleta Generada y Firmada Exitosamente. Folio: ' + Serie +'-'+ FolioNo);
													
													deferred.resolve();
														//PrintersService.Print(Impresora, FolioNo,NroCopia, true, 'document', scope.document.sid,DisenoImp).then(function(data){
														//$log.log('Impresion realizada');                                                            
														//deferred.resolve();
															
														//}).catch(function(err){
														//	$log.log(err);
														//	Toast.Error('Error al imprimir');
															//deferred.resolve();
														
														//});


													//deferred.resolve();
												}
												else
												{
													var Error1 = '';
													var Error2 = '';
													setTimeout(function () { waitingDialog.hide(); }, 0);

													try {
														Error1 = 'Falla en actualizacion del Folio';
														Error2 = '';
													} catch (error) {}
													
													var modalOptions = {
														closeButtonText: 'Cerrar',
														headerText: 'Error',
														bodyText1: Error1,
														bodyText2: Error2
													};
													alertService.showModal({}, modalOptions)
													.then(function(result) {
														$(".modal").remove();
														$(".modal-backdrop").remove();
														deferred.reject();
													});
												}
											})
											.catch(function(err) {
												setTimeout(function () { waitingDialog.hide(); }, 0);
												var modalOptions555 = {
													closeButtonText: 'Cerrar',
													headerText: 'Error',
													bodyText1: 'Error: ' + err,
													bodyText2: ''
												};
												
												alertService.showModal({}, modalOptions555)
												.then(function(result) {
													$(".modal").remove();
													$(".modal-backdrop").remove();
													deferred.reject();
												});
											});
											
										}
										else
										{
											console.log("ERROR");
											console.log(dataResponseValFacElec);
											setTimeout(function () { waitingDialog.hide(); }, 0);
											if(dataResponseValFacElec.status == "ERROR"){
												Toast.Error('No se pudo generar el DTE.', 'Mensaje: ' + dataResponseValFacElec.descripcion);
												deferred.reject();
												
											}else{	
												var msgStatus = dataResponseValFacElec.Message;
												
												if (msgStatus.lastIndexOf("re-imprimir")>0) 
												{
																											  
														deferred.resolve();
														Toast.Warning('Documento.', 'Mensaje: ' + msgStatus);
														
												}
												else{
													Toast.Error('No se pudo generar el DTE.', 'Mensaje: ' + JSON.stringify(dataResponseValFacElec.ModelState));
													deferred.reject();
												}
											}
										}
									}
									else									
									{
										setTimeout(function () { waitingDialog.hide(); }, 0);
										Toast.Error('Comunicación','Error de comunicación con el Proxy: Estatus ' + responseValFacElec.status + ", " + responseValFacElec.statusText);
										deferred.reject();
									}
									},  function(errorLogin)
									{
										setTimeout(function () { waitingDialog.hide(); }, 0);
										if (errorLogin.status=="555")//ERROR DEL PROXYAPP
										{    
											Toast.Error('Comunicación','Error 555 de comunicación con el Proxy.');
											deferred.reject();
										}
										else if (errorLogin.status=="501")//ERROR DEL PROXYAPP
										{
											Toast.Error('Comunicación',' No hay comunicación con la aplicación Proxy. Por favor cierre el PRISM Proxy y la aplicación Proxy y vuelva a iniciar.');
											deferred.reject();
										}
										else
										{		
											Toast.Error('Comunicación',"ERROR: " + errorLogin.statusTex);
											deferred.reject();
										}
									})
									.catch(function(err){
										Toast.Error('Comunicación',"ERROR: " + err.statusTex);
										deferred.reject();
									});
											
							}
							else
							{
								Toast.Error('Configuracion','Error: no se ha encontrado el RUT fiscal dentro de la customizacion de PRISM.');
								deferred.reject();
							}
						});
	
	});
	}
	else
	{

		if(scope.document.pos_flag1.substring(0,2)=="00")
		{
			var workstation_name;
			ModelService.get('Proxy').then(function(datawk){

			console.log(datawk[0]);

			workstation_name= datawk[0]['workstation_name'];
			console.log('FC-WorkstationName: '+workstation_name);
	
			ModelService.get('Proxy',{filter:'workstation_name,eq,'+ workstation_name,cols:'sid'}).then(function(data){
				console.log(data[0]);

				ModelService.get('ProxyExtension',{proxy_sid:data[0].sid,cols:'*'})
				.then(function( datas){
					console.log(datas[0]);

					var lisconfiguration = JSON.parse(datas[0]['configuration']);
					BoletaManualNo= lisconfiguration.BM; 
					Serie= lisconfiguration.SERIE; 
					console.log('FC-BoletaManualNo: '+BoletaManualNo);
					console.log('FC-Serie: '+Serie);
					if(BoletaManualNo==undefined)
					{
						deferred.reject('Error--El documento debe tener un número de folio');

					}
					else
					{   
					   updateInvoice(scope, $q, BoletaManualNo, "", "", "", "","",Serie)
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
					}

					});
			});

		});

		}
		
		
		
		if(scope.document.pos_flag1.substring(0,2)=="01")
		{
			var workstation_name;
			ModelService.get('Proxy').then(function(datawk){

			console.log(datawk[0]);

			workstation_name= datawk[0]['workstation_name'];
			console.log('FC-WorkstationName: '+workstation_name);
	
			ModelService.get('Proxy',{filter:'workstation_name,eq,'+ workstation_name,cols:'sid'}).then(function(data){
				console.log(data[0]);

				ModelService.get('ProxyExtension',{proxy_sid:data[0].sid,cols:'*'})
				.then(function( datas){
					console.log(datas[0]);

					var lisconfiguration = JSON.parse(datas[0]['configuration']);
					BoletaManualNo= lisconfiguration.FM; 
					Serie= lisconfiguration.SERIE; 
					console.log('FC-FacturaManualNo: '+BoletaManualNo);
					console.log('FC-Serie: '+Serie);
					if(BoletaManualNo==undefined)
					{
						deferred.reject('Error--El documento debe tener un número de folio');

					}
					else
					{   
					   updateInvoice(scope, $q, BoletaManualNo, "", "", "", "","",Serie)
					   .then(function (resultUpdate) {
						   if (resultUpdate === true) {

							var  proxBoletaManualNo= (parseInt(BoletaManualNo)+1);
							lisconfiguration.FM= proxBoletaManualNo;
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
					}

					});
			});

		});

		}
		
				
		if(scope.document.pos_flag1.substring(0,2)=="02")
		{
			var workstation_name;
			ModelService.get('Proxy').then(function(datawk){

			console.log(datawk[0]);

			workstation_name= datawk[0]['workstation_name'];
			console.log('FC-WorkstationName: '+workstation_name);
	
			ModelService.get('Proxy',{filter:'workstation_name,eq,'+ workstation_name,cols:'sid'}).then(function(data){
				console.log(data[0]);

				ModelService.get('ProxyExtension',{proxy_sid:data[0].sid,cols:'*'})
				.then(function( datas){
					console.log(datas[0]);

					var lisconfiguration = JSON.parse(datas[0]['configuration']);
					BoletaManualNo= lisconfiguration.NM; 
					Serie= lisconfiguration.SERIE; 
					console.log('FC-FacturaManualNo: '+BoletaManualNo);
					console.log('FC-Serie: '+Serie);
					if(BoletaManualNo==undefined)
					{
						deferred.reject('Error--El documento debe tener un número de folio');

					}
					else
					{   
					   updateInvoice(scope, $q, BoletaManualNo, "", "", "", "","",Serie)
					   .then(function (resultUpdate) {
						   if (resultUpdate === true) {

							var  proxBoletaManualNo= (parseInt(BoletaManualNo)+1);
							lisconfiguration.NM= proxBoletaManualNo;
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
					}

					});
			});

		});

		}
		
		
	}
						
						

					

					
				
				

			  

			
		
		

  	return deferred.promise;
  }

);