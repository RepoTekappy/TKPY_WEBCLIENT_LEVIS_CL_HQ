ButtonHooksManager.addHandler(['before_posTenderTake', 'before_posTenderGive'],
    function ($q, $uibModal, $resource, DocumentPersistedData, PrismUtilities, NotificationService, Templates, ModelService, prismSessionInfo, CreditCardTypes, $timeout, $http, TenderTypes, PrintersService, ShopperDisplay, $state, $translate, ExternalDataService) {
        console.log("HANDLER");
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
        /**
         * Function to process modal for credit card transactions
         * @param overrideDupeChecking
         */
        function creditTransaction() {
            console.log("CREDIT TRANSACTION");
            var payload = {
                "amount": parseFloat(tender[0].amount)
            };
            var take = (tender[0].mode.toUpperCase() === 'TAKE');
            var path = take ? "payment" : "refund";
            var newTender = ModelService.create('Tender'); // create new tender object
            NotificationService.ajaxLoader($translate.instant('5281'), $translate.instant('5282'));

            var reqSettings = {
                url: "/v1/rest/calltransbankintegrado",
                method: "POST",
                dataType: "json",
                contentType: 'application/json',
                params: {
                    "amount": tender[0].amount,
                    "tender_type": tender[0].type,
                    "tender_name": tender_name,
                    "SId": document_SID
                },
                headers: {
                    "accept": "application/json; charset=utf-8;",
                    "Access-Control-Allow-Origin": "*"
                }
            };
            $http(reqSettings).then(function (response) {
                try {
                    var payment = angular.fromJson(response.data);
                    if (!payment.code && !payment.ErrorCode && payment.OverallResult !== 'Failure' && response.status!== 501) {
                        if (payment.invc_sid == DocumentPersistedData.DocumentInformation.Sid) {

                            if (take) {
                                newTender.taken = payment.PaymentAmount;
                            } else {
                                newTender.given = payment.PaymentAmount;
                            }
                            newTender.document_sid = document.sid; // set tender document sid                   
                            newTender.creditAuth = payment.authorization_code; // set authorization code based on return authcode 
                            newTender.authorization_code = payment.authorization_code;
                            newTender.eftdata0 = payment.datatarjeta;
                            newTender.tender_type = payment.tender_type;

							
							if(tender[0].type === 11){
								var num_tarjeta = payment.numero_tarjeta;
								var num_cuota = 1;
							}	
							if(tender[0].type === 2){
								var num_tarjeta = payment.numero_tarjeta;
								var num_cuota = payment.cuotas;
							}
							newTender.card_number = num_tarjeta; 
							newTender.EFTData2 = num_tarjeta; 
							newTender.EFTData3 = num_cuota; 
							

                            if ((tender[0].mode.toUpperCase() == 'TAKE')) {
                                newTender.taken = parseFloat(tender[0].amount);
                            } else {
                                newTender.given = parseFloat(tender[0].amount);
                            }
                            if (tender[0].type == 2) {
                                //newTender.tender_name = payment.datatarjeta.split('~')[13];
                                switch (payment.datatarjeta.split('~')[13]) {
                                    case 'VI':
                                        newTender.tender_name = 'Visa';
                                      break;
                                    case 'AX':
                                        newTender.tender_name = 'AmEx';
                                      break;
                                    case 'DC':
                                        newTender.tender_name = 'Diners';
                                      break;
                                    default:
                                        newTender.tender_name = payment.datatarjeta.split('~')[13];
                                      break;
                                  }
                                newTender.creditType = payment.datatarjeta.split('~')[13];                                
                                newTender.card_type_name = payment.datatarjeta.split('~')[3];
                            } else {
                                newTender.tender_name = "Debit";
                            }
                            ModelService.get('Document', documentParams).then(function (data) {
                                document = data[0];
                                $(".modal").remove();
                                $(".modal-backdrop").remove();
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
                        $(".modal").remove();
                        $(".modal-backdrop").remove();
                    } else {
                        if (payment.OverallResult === 'Failure' && payment.CardPAN) {
                            printDeclinedReceipt(payment);
                        } else {
                            console.log(payment.errormsg);
                            if (payment.errorcode || response.statusText) { // if there is actual error text, show that otherwise show generic error
								if(payment.exterrormsg === undefined  ||  payment.exterrormsg === "undefined" ||  payment.exterrormsg === "" ){
										NotificationService.addAlert('No existe comunicacion con el POS', '1185');
								}else{
									NotificationService.addAlert(payment.exterrormsg, '1185');
								}	
                            } else {
								console.log("error 2");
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
                    NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, '1185');

                }

            }, function (response) {
                $(".modal").remove();
                $(".modal-backdrop").remove();
                if (response.ErrorCode || response.ErrorText) { // if there is actual error text, show that otherwise show generic error
					console.log(response);	
				   NotificationService.addAlert(response.ErrorText, '1185');
                } else {
                    NotificationService.addAlert('No existe comunicaciòn con el POS', '1185');
                }
                ShopperDisplay.Redraw(); // redraw shopper display
            });
        }
		
		
        if (tender[0].type === 11 || tender[0].type === 2) {
            var TipoProcesamiento = (tender[0].type === 11) ? angular.element('#tipoProcesamientoDb')[0].value : angular.element('#tipoProcesamientoCr')[0].value;
			
			console.log(TipoProcesamiento);
			
            if (TipoProcesamiento === "IntegradoDb" || TipoProcesamiento === "IntegradoCr") {


                /** Logic check that starts the process if the tender amount is not zero and the tender type matches one of
                 * the correct tender types supported by the EFT provider.
                 **/
                if (tender[0].type === 11 || tender[0].type === 2) {
                    //Verify that the tender amount is not zero
                    if (parseFloat(tender[0].amount) === 0) {
                        // Throw error if amount is zero
                        //'Amount must be greater than 0', 'Missing Amount'// Untranslated values for the message
                        NotificationService.addAlert('2400', '2401').then(function () {
                            // exit the plugin and cancel tender process
                            deferred.reject();
                            return;
                        });
                    } else {
                        ModelService.get('Document', documentParams).then(function (data) {
                            // process credit card transaction without CED
                            try {
                            creditTransaction();
                            } catch (err) {
                                $(".modal").remove();
                                $(".modal-backdrop").remove();
                                NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, '1185');
            
                            }
                        });
                    }
                }
            } else {
				/*proceso de manera manual los datos*/
				var tender_name = "Debito";
				var cod_autorizacion = "";
						 
				if(tender[0].type === 11){
					var num_tarjeta = angular.element('#num_tarjeta_db')[0].value;
					var num_cuota = 1;
					cod_autorizacion = angular.element('#debitAuth')[0].value;
					
					if(num_tarjeta.trim() == ''){
						NotificationService.addAlert('Debe Ingresar el Numero de Tarjeta', '1185');	
								deferred.reject();
						return;
						
					}
					if(cod_autorizacion.trim() == ''){
						NotificationService.addAlert('Debe Ingresar el Numero de Autorizacion', '1185');	
						deferred.reject();
						return;
						
					}
				}	
				if(tender[0].type === 2){
					var num_tarjeta = angular.element('#num_tarjeta_cr')[0].value;
					var num_cuota = angular.element('#num_cuotas_cr')[0].value;
					var objeto = angular.element('#creditType')[0].selectedOptions;
					tender_name = objeto[0].text;
					cod_autorizacion = DocumentPersistedData.DocumentInformation.Tenders.AuthCode;
						 
					if(tender_name.trim() == 'Seleccionar...'){
						NotificationService.addAlert('Debe Ingresar el Tipo de Tarjeta', '1185');	
								 deferred.reject(); 
						return;
							}	
					
					if(num_tarjeta.trim() == ''){
						NotificationService.addAlert('Debe Ingresar el Numero de Tarjeta', '1185');	
								 deferred.reject(); 
						return;
						
							}	
					
					if(num_cuota.trim() == ''){
						NotificationService.addAlert('Debe Ingresar la cantidad de cuotas', '1185');	
						deferred.reject();
						return;
						
						 }	 
						 
					if(cod_autorizacion === undefined || cod_autorizacion == undefined || cod_autorizacion == 'undefined' || cod_autorizacion == '' ){
						NotificationService.addAlert('Debe Ingresar el Numero de Autorizacion', '1185');	
								 deferred.reject(); 
						return;
						
							}	
					 }	 

				var sid = scope.document.sid;
				var newTender = ModelService.create('Tender'); // create new instance of the model object
				newTender.document_sid = sid;
				newTender.tender_type = tender[0].type;
				newTender.tender_name = tender_name;
				newTender.creditAuth = cod_autorizacion;
				newTender.debitAuth = cod_autorizacion;
                newTender.authorization_code = cod_autorizacion;
				newTender.card_number = num_tarjeta; 
				newTender.EFTData2 = num_tarjeta; 
				newTender.EFTData3 = num_cuota; 
				newTender.EFTData7 = tender_name; 
				if ((tender[0].mode.toUpperCase() == 'TAKE')) {
					newTender.taken = parseFloat(tender[0].amount);
				}else{
					newTender.given = parseFloat(tender[0].amount);
				}
				
				ModelService.get('Document', documentParams).then(function (data) {
					document = data[0];
					document.addTender(newTender).then(function () { //add the tender to the document
						ModelService.get('Document', documentParams)
							.then(function (data) {
								document = data[0];
								// Reload page to show added tenders
								if ((document.due_amt === 0) && (sessionInfo.preferences.automatically_print_update_balanced_document) === 'true') {
									scope.updateDocument(true);
				}else{
									$state.go($state.current, {}, {
										reload: true
									})
				}
							});
					});
				});
               
                //deferred.resolve();
            }
        } else {
            // exit the plugin and process the tender normally in Prism
			if(tender[0].type == 3){
				var documentSid = DocumentPersistedData.DocumentInformation.Sid;
				ModelService.get('Document',{sid:documentSid,cols:'*'}).then(function(data){
					var thisDocument= data[0];
					if(thisDocument.pos_flag1.substr(0,2) == "39"){
						NotificationService.addAlert('El medio de pago Canje solo puede ser utilizada en Facturas y Notas de crédito', '1185');	
						deferred.reject(); 
					}else{
						deferred.resolve();
					}		
				});
			}else{	
				deferred.resolve();
			}	
        }

        return deferred.promise;
    }
);