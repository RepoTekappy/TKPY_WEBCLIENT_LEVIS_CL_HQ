ButtonHooksManager.addHandler(['before_posTenderVoidPayment', 'before_posTenderVoidChange'],
    function ($q, $uibModal, $resource, DocumentPersistedData, PrismUtilities, NotificationService, Templates, ModelService, prismSessionInfo, CreditCardTypes, $timeout, $http, TenderTypes, PrintersService, ShopperDisplay, $state, $translate, ExternalDataService,HookEvent) {
        var deferred = $q.defer();
		var he = HookEvent;
		var activatingButton = he.target;
		
		
		ModelService.get('Tender', {
		  document_sid: DocumentPersistedData.DocumentInformation.Sid,
		  cols: '*',
		  filter: (activatingButton.id.indexOf('voidTakeTender') > -1) ?'(taken,ne,0)' : '(given,ne,0)'
		}).then(
			  async function(data) {
				var id = activatingButton.id.substring(14),
				tender = data[id];
				
				if (tender.tender_type === 2 &&
					tender.tender_name === "JustoScot") {
						
					var length = DocumentPersistedData.DocumentInformation.Items.length;
					for ( i=0; i < length; i++) {  
						var reqSettings = {
								url: DocumentPersistedData.DocumentInformation.Items[i].link+"/discount?cols=*",
								method: "GET",
								dataType: "json",
								headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
						};
						var resp1 = await $http(reqSettings).then(async function (responseDisc) {
							var data = responseDisc.data;
							var length_j = data.length;
							for ( j=0; j < length_j; j++) { 
								var discount_reason = responseDisc.data[j].disc_reason;
								if(discount_reason == "JustoScotiabank"){
									var url = responseDisc.data[j].link;
									var reqUploadSettings = {
										   url: url,
										   method: "DELETE",
										   dataType: "json",
										   headers: { "accept": "text/json; charset=utf-8;", "auth-session": sessionStorage.getItem("PRISMAUTH") }
									};
									var resp = await $http(reqUploadSettings).then(function (responseUpload) {
										console.log(responseUpload);
										$state.go($state.current, {}, {
											reload: true
										});
									});	
									
								}else{
									$state.go($state.current, {}, {
											reload: true
										});
								}	
							}
						}, function (errorDisc) {
							console.log(errorDisc);
						});	
						
						
					};
					$state.go($state.current, {}, {
											reload: true
										});
										
					deferred.resolve();
				}else {
					$state.go($state.current, {}, {
											reload: true
										});
					deferred.resolve();
				}
			  },
			  function(error) {
				deferred.reject(error);
			  }
		);

		return deferred.promise;
  }
);
