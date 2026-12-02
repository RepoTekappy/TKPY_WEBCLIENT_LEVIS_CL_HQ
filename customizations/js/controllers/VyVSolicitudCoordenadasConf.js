var VyVSolicitudCoordenadasConf = ["$http", "$scope","$location", "$window", "$q", "DocumentPersistedData", "ExternalDataService", "ModelService", "$state", "$stateParams", "$timeout", "$log", "NotificationService", "PrismUtilities", "prismSessionInfo", "$rootScope","ShopperDisplay","LineDisplay","$uibModal","$translate", "ModalSolicitudCoordenadasService", 
	function ($http, $scope,$location, $window, $q, DocumentPersistedData, ExternalDataService, ModelService, $state, $stateParams, $timeout, $log, NotificationService, PrismUtilities, prismSessionInfo, e, ShopperDisplay, LineDisplay,$uibModal, $translate, ModalSolicitudCoordenadasService) {
    'use strict';
	
	var deferred = $q.defer();
	
	$scope.goToConfiguraciones = function () {

		ShopperDisplay.Clear();
		LineDisplay.ClearDisplay();

		(!1 !== DocumentPersistedData.DocumentInformation.NewFlag && (DocumentPersistedData.DocumentInformation.Tenders.Taken.length || DocumentPersistedData.DocumentInformation.Tenders.Given.length)) ? NotificationService.addAlert("3222", "2351") : $location.url('vyvconfig');

	}
	
    $scope.enviarComando = function ($event) {
		try {
			console.log($event);
			var comando = $event;
			var continuar = true;
			
			if($event == "1200"){
				continuar = false;
				var modalOptions = {
                   closeButtonText: 'Cancelar',
                   actionButtonText: 'Continuar',
                   headerText: 'Solicitud de informaci\u00F3n',
                   bodyText1: 'Ingrese el numero de operaci\u00F3n que desea Anular. ' 
               };
               
               ModalSolicitudCoordenadasService.showModal({}, modalOptions)
               .then(function (resultContinuar) {
                   if (resultContinuar.split(';')[0]=="Si") 
                   {
						comando = $event+"|"+resultContinuar.split(';')[1];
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

    return deferred.promise;
	 
	 
	 
	function ejecutarComando(scope,$q, comando){
       var deferred = $q.defer();
       var promise = deferred.promise;
	   console.log("ejecutando comando  "+comando);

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
				console.log(response);
				console.log(response.data);
				var respuesta = angular.fromJson(response.data);
				console.log(respuesta);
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
			   console.log(response);	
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


var app = window.angular.module('prismPluginsVyV.controller.VyVSolicitudCoordenadasConf', [])
	.controller('VyVSolicitudCoordenadasConf', VyVSolicitudCoordenadasConf);
	
