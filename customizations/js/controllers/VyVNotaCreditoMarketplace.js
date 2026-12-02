ButtonHooksManager.addHandler(['before_posTransactionTenderTransaction'],
    function ($q, $uibModal, $resource, DocumentPersistedData, PrismUtilities, NotificationService, Templates, ModelService, prismSessionInfo, CreditCardTypes, $timeout, $http, TenderTypes, PrintersService, ShopperDisplay, $state, $translate, ExternalDataService,HookEvent) {
        var deferred = $q.defer();
		scope = ExternalDataService.scope;
		
		var documentSid = DocumentPersistedData.DocumentInformation.Sid;
		ModelService.get('Document',{sid:documentSid,cols:'*'}).then(function(data){
			var thisDocument= data[0];
			if(thisDocument.pos_flag1.substr(0,2) == "61" 
			   && thisDocument.status != 4
			   && thisDocument.store_number == 45 )
			{
				var documentSidRef = thisDocument.ref_sale_sid;
				ModelService.get('Document',{sid:documentSidRef,cols:'*'}).then(function(dataRef){
					var thisDocumentRef= dataRef[0];
					console.log(thisDocumentRef);
					
					scope.document = thisDocument;
					scope.document.original_store_code = thisDocumentRef.original_store_code;
					scope.document.original_store_number = thisDocumentRef.original_store_number;
					scope.document.original_store_uid = thisDocumentRef.original_store_uid;
					scope.document.store_address_line1 = thisDocumentRef.store_address_line1;
					scope.document.store_address_line2 = thisDocumentRef.store_address_line2;
					scope.document.store_address_line3 = thisDocumentRef.store_address_line3;
					scope.document.store_address_line4 = thisDocumentRef.store_address_line4;
					scope.document.store_address_line5 = thisDocumentRef.store_address_line5;
					scope.document.store_address_line6 = thisDocumentRef.store_address_line6;
					scope.document.store_address_zip = thisDocumentRef.store_address_zip;
					scope.document.store_code = thisDocumentRef.store_code;
					scope.document.store_name = thisDocumentRef.store_name;
					scope.document.store_number = thisDocumentRef.store_number;
					scope.document.store_phone1 = thisDocumentRef.store_phone1;
					scope.document.store_phone2 = thisDocumentRef.store_phone2;
					scope.document.store_uid = thisDocumentRef.store_uid;
					scope.document.subsidiary_name = thisDocumentRef.subsidiary_name;
					scope.document.subsidiary_number = thisDocumentRef.subsidiary_number;
					scope.document.subsidiary_uid = thisDocumentRef.subsidiary_uid;
					scope.document.save().then(function(data){
						console.log("se ha modificado el origen de la NC");
						deferred.resolve();	
					});				
				});
			}else{
				deferred.resolve();
			}		
		});
		

		return deferred.promise;
  }
);