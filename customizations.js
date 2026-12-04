(function(ng) {
    var dependencies = [];

    /*DO NOT MODIFY ABOVE THIS LINE!*/

    //Usage example:
    //dependencies.push('dependencyName');

	// Add/Remove Comments to Enable/Disable Cayan/Genius EFT Plugin
	dependencies.push('prismPluginsSample.module.cayanRouteModule');
	dependencies.push('prismPluginsSample.service.eftCayanService');
	dependencies.push('prismPluginsSample.controller.cayanDeviceController');
	dependencies.push('prismPluginsSample.controller.cayanGiftCardController');
	dependencies.push('prismPluginsSample.controller.cayanSigCapController');
	dependencies.push('prismPluginsSample.controller.cayanCancelController');

	// Add/Remove Comments to Enable/Disable B+S Card Service EFT Plugin
	// dependencies.push('prismApp.plugin.services.BSService');

	// Add/Remove Comments to Enable/Disable Adyen EFT Plugin
	// dependencies.push('prismApp.plugin.services.Adyen');
	// dependencies.push('prismApp.plugin.services.AdyenData');
	// dependencies.push('prismApp.plugin.services.AdyenGift');
	// dependencies.push('prismApp.plugin.services.AdyenCredit');
	// dependencies.push('prismApp.plugin.services.AdyenConfig');

	dependencies.push('prismPluginsSample.service.FuncionesCtrl');
	dependencies.push('prismPluginsSample.service.AlertCtrl');
	dependencies.push('prismPluginsSample.service.ModalNCReqInfCtrl');
	dependencies.push('prismPluginsSample.service.ModalYesNoCtrl');
  
    //******POSFLAGCONTROL******//
	dependencies.push('prismPluginsVyV.service.PosFlagControlMain');
	dependencies.push('prismPluginsVyV.service.PosFlagControlPrismService');
	dependencies.push('prismPluginsVyV.controller.PosFlagControlCtrl');
   
    //****** CONFIGURACIONES VYV ******//
	dependencies.push('prismPluginsVyV.module.VyVConfiguracionesRouteModule');
	dependencies.push('prismPluginsVyV.service.ModalAnulacionTBKComanAdmin');
	dependencies.push('prismPluginsVyV.service.ModalInyeccionHISTVenta');
	dependencies.push('prismPluginsVyV.controller.VyVConfiguraciones');
	
	//****** COORDENADAS VYV ******//
	dependencies.push('prismPluginsVyV.service.ModalSolicitudCoordenadas');
	dependencies.push('prismPluginsVyV.controller.VyVSolicitudCoordenadasConf');
	
	//****** AJUSTE RECEPCION ******//
	dependencies.push('prismPluginsARPIS.module.ARPISAjusteRecepcionRouteModule');
	dependencies.push('prismPluginsARPIS.controller.ARPISAjusteRecepcion');

	//****** REPORTES (TEKAPPY): reemplazo de Reportes VyV, carpeta /reportes ******//
	dependencies.push('tekappyReportes.module.route');
	dependencies.push('tekappyReportes.controller');
   
    /*DO NOT MODIFY BELOW THIS LINE!*/
    ng.module('prismApp.customizations', dependencies, null);
	
})(angular);
