ButtonHooksManager.addHandler(['before_posTransactionTenderTransaction'],
    function ($q, $uibModal, $resource, DocumentPersistedData, PrismUtilities, NotificationService, Templates, ModelService, prismSessionInfo, CreditCardTypes, $timeout, $http, TenderTypes, PrintersService, ShopperDisplay, $state, $translate, ExternalDataService,HookEvent) {
        var deferred = $q.defer();
		var existeventa = false;
		var existedevolucion = false;
		var length = DocumentPersistedData.DocumentInformation.Items.length;
		for ( i=0; i < length; i++) { 
			if(DocumentPersistedData.DocumentInformation.Items[i].item_type == 1
			 || DocumentPersistedData.DocumentInformation.Items[i].item_type == 3){  
				existeventa = true;
			}
			if(DocumentPersistedData.DocumentInformation.Items[i].item_type == 2){  
				existedevolucion = true;
			}
		}
		
		
		if(existedevolucion){
			var documentSid = DocumentPersistedData.DocumentInformation.Sid;
			ModelService.get('Document',{sid:documentSid,cols:'pos_flag1,sid,row_version'}).then(function(data){
				var thisDocument= data[0];
				
				if(thisDocument.pos_flag1.substr(0,2) == "33")
				{
					NotificationService.addAlert('No se permiten articulos en devolución en una Factura', 'Control de Documentos');
					deferred.reject();
				}		
			});
		}
		
		
		
		if(existeventa){ 
			var documentSid = DocumentPersistedData.DocumentInformation.Sid;
			ModelService.get('Document',{sid:documentSid,cols:'*'}).then(function(data){
					var thisDocument= data[0];
					
					if(thisDocument.pos_flag1.substr(0,2) == "61")
					{
						NotificationService.addAlert('No se permiten articulos que no sean devolucion en Nota de Crédito', 'Control de Documentos');
						deferred.reject();
					}   else
					{				
					
					if(thisDocument.due_amt < 0){
						NotificationService.addAlert('No puede ingresar un documento con un monto menor a 0', 'Control de Documentos');
						deferred.reject();
					}else{
						deferred.resolve();
					}
					}					
				});
			
		}else{ 
				
				var documentSid = DocumentPersistedData.DocumentInformation.Sid;
				ModelService.get('Document',{sid:documentSid,cols:'pos_flag1,sid,row_version'}).then(function(data){
					var thisDocument= data[0];
					if(thisDocument.pos_flag1.substr(0,2) != "61")
					{
						NotificationService.addAlert('Solo ha ingresado productos en devolución. Para este tipo de transacciones debe generar una Nota de Crédito', 'Control de Documentos');
						deferred.reject();
					}else{
						deferred.resolve();
					}					
				});

		}

		return deferred.promise;
  }
);