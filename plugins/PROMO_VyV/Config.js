/**
 * ButtonHook corre antes de Print/Update de Voucher
 * Procesa de forma especial los voucher Return
 */
ButtonHooksManager.addHandler(['before_posItemSelectionSelectItem', 'before_posItemSelectionThisItem','before_postalCodeSelectionSelectItem'],
    function ($q, $uibModal, SharedData, alertService, ModelService, $http, FuncionesService) {
		console.log("estoy en Config.js en el metodo posItemSelectionSelectItem, posItemSelectionThisItem, postalCodeSelectionSelectItem");
         var deferred = $q.defer();
		 
		deferred.resolve();
        return deferred.promise;
    }

);
