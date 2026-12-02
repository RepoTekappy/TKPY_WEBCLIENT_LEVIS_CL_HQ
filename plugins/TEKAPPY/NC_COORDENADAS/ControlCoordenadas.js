ButtonHooksManager.addHandler(['before_posTransactionTenderTransaction','before_posTransactionCash', 'before_posTransactionCreditCard','before_posTransactionCentralGiftCard','before_posTransactionGiftCertificate'],
    function($q, alertService,DocumentPersistedData, NotificationService, $uibModal,$http, Templates, ModelService,$rootScope,HookEvent) {
        var deferred = $q.defer();
		
		var docParams = {
	   			sid: DocumentPersistedData.DocumentInformation.Sid,
			cols: '*'
		  };
	   
		ModelService.get('Document', docParams).then(function(data){
				dataDoc = data[0]
				
				if ((dataDoc.pos_flag1.substring(0, 2)=='61') && (dataDoc.ref_sale_sid.length === 0) && (dataDoc.comment1.length === 0))
				{
					deferred.resolve();
				}	else{
					deferred.resolve();
				}	
		});	
        return deferred.promise;
    }
);