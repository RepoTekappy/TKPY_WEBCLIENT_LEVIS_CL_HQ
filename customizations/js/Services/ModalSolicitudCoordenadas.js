window.angular.module('prismPluginsVyV.service.ModalSolicitudCoordenadas',[])
.service('ModalSolicitudCoordenadasService', ['$uibModal','$q',
// NB: For Angular-bootstrap 0.14.0 or later, use $uibModal above instead of $modal
function ($uibModal,$q,$uibModalInstance) {
	var arrLetras = ['A','B','C','D','E','F','G','H','I','J'];
	var arrNum = ['1','2','3','4','5'];
	letra1 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
	numero1 = arrNum[Math.floor(Math.random() * arrNum.length)];
	letra2 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
	numero2 = arrNum[Math.floor(Math.random() * arrNum.length)];
	letra3 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
	numero3 = arrNum[Math.floor(Math.random() * arrNum.length)];
	
	
    var modalDefaults = {
        backdrop: true,
        keyboard: true,
        modalFade: true,
        templateUrl: '/customizations/template/Modal/SolicitudCoordenadas.htm'
    };
	var d = new Date();
	var currentMonth=d.getMonth()+1;
	if (currentMonth.length=1)
		currentMonth = '0'+currentMonth;
    var modalOptions = {
        closeButtonText: 'Cancelar',
        actionButtonText: 'Continuar',
        headerText: 'Coordenadas',
        bodyText1: 'Favor ingresar coordenadas de autorizacion',
		DocType: [],
		Date: d.getFullYear() + '-' + currentMonth + '-' + d.getDate(),
		errorValidacion:'',
		C1: letra1+numero1,
		C2: letra2+numero2,
		C3: letra3+numero3
    };
	var Lst={};
	//$scope.LstPostFlag1 = [ {ID: '000001', Title: 'Chicago'}, {ID: '000002', Title: 'New York'}, {ID: '000003', Title: 'Washington'}, ]; 	
    this.showModal = function (customModalDefaults, customModalOptions) {
        if (!customModalDefaults) customModalDefaults = {};
        customModalDefaults.backdrop = 'static';
        return this.show(customModalDefaults, customModalOptions);
    };
    this.show = function (customModalDefaults, customModalOptions) {
        //Create temp objects to work with since we're in a singleton service
        var tempModalDefaults = {};
        var tempModalOptions = {};
		

        //Map angular-ui modal custom defaults to modal defaults defined in service
        angular.extend(tempModalDefaults, modalDefaults, customModalDefaults);

        //Map modal.html $scope custom properties to defaults defined in service
        angular.extend(tempModalOptions, modalOptions, customModalOptions);
		
		// metodo que invoca al servicio rest de coordenadas		
        if (!tempModalDefaults.controller) {
            tempModalDefaults.controller = function ($scope, $uibModalInstance) {
                $scope.modalOptions = tempModalOptions;
                $scope.modalOptions.ok = function (cor1,cor2,cor3) {
					if (cor1!=undefined && cor2!=undefined && cor3!=undefined && cor1!='' && cor2!='' && cor3!='') 
					{
						$uibModalInstance.close('{"' + $scope.modalOptions.C1+'" : "'+ cor1+'" , "'+ $scope.modalOptions.C2+'" : "'+ cor2+'" , "'+ $scope.modalOptions.C3+'" : "'+ cor3+'" }' );
					}
					else{
						 $uibModalInstance.close('Error');
					}	 
                };
                $scope.modalOptions.close = function (result) {
                    $uibModalInstance.close('No');
                };
            };
        }
        return $uibModal.open(tempModalDefaults).result;
    };
}]);