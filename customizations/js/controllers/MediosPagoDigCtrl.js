prismApp.controller("MediosPagoDigCtrl", ["$http", "$scope", "$window", "$q", "DocumentPersistedData", "ExternalDataService", "ModelService", "$state", "$stateParams", "$timeout", "$log", "NotificationService", "PrismUtilities", "prismSessionInfo", "$rootScope","loginProvider", function ($http, $scope, $window, $q, DocumentPersistedData, ExternalDataService, ModelService, $state, $stateParams, $timeout, $log, NotificationService, PrismUtilities, prismSessionInfo, e,loginProvider) {
    var deferred = $q.defer();
	// Declare variables for future use
	var document = [], // To store document information
		tender = [{ // To store Tender information
			amount: DocumentPersistedData.DocumentInformation.Tenders.CurrentAmt, // Tender amount from tender screen
			mode: DocumentPersistedData.DocumentInformation.Tenders.CurrentMode, // Tender Mode (take/give)
			type: DocumentPersistedData.DocumentInformation.Tenders.CurrentType, // Tender type (as integer)
			authcode: DocumentPersistedData.DocumentInformation.Tenders.AuthCode //Tender Auth code
		}],
		sessionInfo = prismSessionInfo.get(), // Configuring settings and calls to server module
		documentParams = {
			sid: DocumentPersistedData.DocumentInformation.Sid,
			cols: '*'
		},
		scope = ExternalDataService.scope;
	var tender_name = scope.tender.tenderType;
	var document_SID = DocumentPersistedData.DocumentInformation.Sid;

    $scope.ingresarMedPago = async function ($event,$cod) {
		try {
			scope = ExternalDataService.scope;
			var sid = scope.document.sid;
			var nuevo_valor = 0;
			
			if($event == "JustoScot"){
				var length = DocumentPersistedData.DocumentInformation.Items.length;
				for ( i=0; i < length; i++) {
					console.log(DocumentPersistedData.DocumentInformation.Items[i].link+"?cols=*");
					var reqSettings = {
							url: DocumentPersistedData.DocumentInformation.Items[i].link+"?cols=*",
							method: "GET",
							dataType: "json",
							headers: { "accept": "text/json; charset=utf-8;", "auth-session":sessionStorage.getItem("PRISMAUTH")  }
					};
					var resp1 = await $http(reqSettings).then(async function (responseDisc) {
						var data = responseDisc.data[0];
						var item_sid = data.sid;
						var item_row_version = data.row_version;
						var item_price = data.price;
						var item_quantity = data.quantity;
						var desc_actual = data.discount_perc;
											
						if(desc_actual == undefined || desc_actual == "undefined" || desc_actual == ""){
							desc_actual = 0;
						}	
						
						if(desc_actual < 40){
							var reqUploadSettings = {
							   url: "/v1/rest/callDescuento",
							   method: "POST",
							   dataType: "json",
							   data: { "doc_sid":sid,"item_sid":item_sid,"item_row_version":item_row_version,"url": "v1/rest/document/"+sid+"/item/"+item_sid+"?filter=row_version,eq,"+item_row_version, "descuento":40,"tipo_descuento":1,"razon_descuento":"JustoScotiabank"},
							   headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
							}; 
							var resp = await $http(reqUploadSettings).then(function (responseUpload) {
								console.log(responseUpload);
								if (responseUpload.status == 200) {
									var respuesta = JSON.parse(responseUpload.data);
									var respuesta2 = respuesta.MsgEstatus;
									var item_priceNew = respuesta2[0].price;
									var item_quantityNew = respuesta2[0].quantity;
									nuevo_valor = nuevo_valor + (item_priceNew * item_quantityNew);
								}else{
									console.log("No se pudo aplicar descuento");
									nuevo_valor = nuevo_valor + (DocumentPersistedData.DocumentInformation.Items[i].price * DocumentPersistedData.DocumentInformation.Items[i].quantity);
								}	
							});
							
						}else{
							nuevo_valor = nuevo_valor + (DocumentPersistedData.DocumentInformation.Items[i].price * DocumentPersistedData.DocumentInformation.Items[i].quantity);
						}
					
					}, function (errorDisc) {
						console.log(errorDisc);
					});	
				};				
				
				
				$state.go($state.current, {}, {
						reload: true
				});
				
				var newTender = ModelService.create('Tender'); // create new instance of the model object
				newTender.taken = nuevo_valor;
				newTender.document_sid = sid;
				newTender.tender_type = 2;// set tender type to 2 for Credit
				newTender.tender_name = $event;
				newTender.EFTData7 = $cod; 
				
				ModelService.get('Document', documentParams).then(function (data) {
					document = data[0];
					document.addTender(newTender).then(function () { //add the tender to the document
						ModelService.get('Document', documentParams)
							.then(function (data) {
								document = data[0];
								// Reload page to show added tenders
								$state.go($state.current, {}, {
									reload: true
								});
								
							});
					});
				});	

			}else{
				var newTender = ModelService.create('Tender'); // create new instance of the model object
				newTender.taken = DocumentPersistedData.DocumentInformation.Tenders.CurrentAmt;
				newTender.document_sid = sid;
				newTender.tender_type = 2;// set tender type to 2 for Credit
				newTender.tender_name = $event;
				newTender.EFTData7 = $cod; 
				
				 ModelService.get('Document', documentParams).then(function (data) {
					document = data[0];
					document.addTender(newTender).then(function () { //add the tender to the document
						ModelService.get('Document', documentParams)
							.then(function (data) {
								document = data[0];
								// Reload page to show added tenders
								if ((document.due_amt === 0) && (sessionInfo.preferences.automatically_print_update_balanced_document) === 'true') {
									scope.updateDocument(true);
								} else {
									$state.go($state.current, {}, {
										reload: true
									})
								}
							});
					});
				});
			}
			deferred.resolve();
		} catch (err) {
				console.log(err.message);
        }	
    };
	
	 return deferred.promise;
}]);