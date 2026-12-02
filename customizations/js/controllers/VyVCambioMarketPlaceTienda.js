ButtonHooksManager.addHandler(['before_posTransactionTenderTransaction'],
    function ($q, $uibModal, $resource, DocumentPersistedData, PrismUtilities, NotificationService, Templates, ModelService, prismSessionInfo, CreditCardTypes, $timeout, $http, TenderTypes, PrintersService, ShopperDisplay, $state, $translate, ExternalDataService,HookEvent) {
        var deferred = $q.defer();
		scope = ExternalDataService.scope;
		
		var documentSid = DocumentPersistedData.DocumentInformation.Sid;
		ModelService.get('Document',{sid:documentSid,cols:'*'}).then(function(data){
			var thisDocument= data[0];
			if(thisDocument.pos_flag1.substr(0,2) == "61" 
			   && thisDocument.status != 4)
			{
				NotificationService.ajaxLoader("Validación documento", "Estamos validando la tienda de origen del documento de referencia , por favor espera un momento...");
				var documentSidRef = thisDocument.ref_sale_sid;
				var reqUploadSettings3 = {
									url: "/api-tekappy/Api.php?url=getDocumentoReferencia",
									method: "POST",
									dataType: "json",
									contentType: 'application/json',
									params: {
										"sid": documentSidRef
									},
								   headers: {
										"accept": "application/json; charset=utf-8;"
								   }
						};
						
				$http(reqUploadSettings3).then(function (dataRef) {
					console.log(dataRef);
					$(".modal").remove();
					$(".modal-backdrop").remove();


					var thisDocumentRef= dataRef.data[0];
					console.log(thisDocumentRef);
					
					if(thisDocumentRef){
						if(thisDocumentRef.PHONE2== "S" || thisDocumentRef.STORE_NO == 65 || thisDocumentRef.STORE_NO == 64 || thisDocumentRef.STORE_NO == 62
							|| thisDocumentRef.STORE_NO == 61 || thisDocumentRef.STORE_NO == 45 || thisDocumentRef.STORE_NO == 58 || thisDocumentRef.STORE_NO == 58){
								
								NotificationService.addAlert('Para los documentos originados en un marketplace solo se permite generar cambios. No puede generar una nota de credito para un documento originado en '+thisDocumentRef.STORE_NAME , 'Control de Documentos');
								deferred.reject();	
						}else{
								deferred.resolve();
						}	
					}else{
						deferred.resolve();
					}	
								
				});
			}else{
				deferred.resolve();
			}		
		});
		

		return deferred.promise;
  }
);