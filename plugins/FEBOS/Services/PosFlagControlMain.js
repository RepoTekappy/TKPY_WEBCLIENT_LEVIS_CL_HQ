

var PosFlagControlMain = ['$q','$state','PosFlagControlPrismService','NotificationService',
    function ($q,$state,PosFlagControlPrismService,NotificationService) {

	
	//***************
	//LIMPIAR VALORES
	//***************
	function limpiarSesion(){
		sessionStorage.setItem('PFCONTROL_POSFLAG_LIST', JSON.stringify([]));
		sessionStorage.setItem('PFCONTROL_POSFGLAG1', '-1');
		sessionStorage.setItem('PFCONTROL_CONFIGURATION', JSON.stringify([]));
		sessionStorage.setItem('BOLETAMANUALNO', "");
	};


	return {
		

		//*****************
		//ANTES DE INSERTAR
		//*****************
		beforerInsertDocument: function(){
			var d = $q.defer();
			limpiarSesion();
			d.resolve();
			return d.promise;	
		},
		
		//**********************
		//BUSCA LISTA DE POSFLAG
		//**********************
		getPosFlagOptions: function(){
			return PosFlagControlPrismService.getPosFlagOptions();
		},
		
		//***************************
		//ACTUALIZA VALOR DE POSFLAG1
		//***************************
		updatePosFlag: function(posId,posValue){
			return PosFlagControlPrismService.updatePosFlag(posId,posValue);
		},
	

		//*****************************************************
		//VERIFICA SI EL DOCUMENTO TIENE UN POSFLAG1 YA SETEADO Y SETEA LA SESION CON SU VALOR
		//*****************************************************
		checkPosFlag: function(sid){
			var d = $q.defer();
			limpiarSesion();
			PosFlagControlPrismService.getDocumentBySid(sid).then(function(thisDocument){
				if(thisDocument.pos_flag1!=undefined){
					sessionStorage.setItem('PFCONTROL_POSFGLAG1', thisDocument.pos_flag1);	
				};
				
				
				d.resolve();
			});
			
			return d.promise;
		},

		
		//
		//MARCA EN LA LISTA COMO SELECCIONADO EL VALOR QUE TIENE LA SESSION 
		//
		GetSelectedPosFlag1: function(){
			var posSelected = sessionStorage.getItem('PFCONTROL_POSFGLAG1');
			if(typeof posSelected != 'string'){
				posSelected='';
			} 
			return posSelected;
		}
		
		
		
	};
  
}];


var app = window.angular.module('prismPluginsVyV.service.PosFlagControlMain', [])
    .service('PosFlagControlMain', PosFlagControlMain);
