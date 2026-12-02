
//**************************************
//CONTROL PARA POSFLAG

//**************************************

var PosFlagControlCtrl = ['$scope','$q','PosFlagControlMain','$window','$stateParams','DocumentPersistedData','ModelService',
    function ($scope,$q,PosFlagControlMain,$window,$stateParams,DocumentPersistedData,ModelService) {
        'use strict';
		
		
		$scope.posFlagControl				 	= [];
		$scope.posFlagControl.posFlag1List 		= [];
		$scope.posFlagControl.posFlag1Label		= '';
		$scope.posFlagControl.disable 	 		= false;
		$scope.posFlagControl.FiscalDocId 		= '';

		
		
		
		//**********************************
		//CARGA VALORES DE POSFLAG DE PRISM
		//**********************************
		$scope.loadPostFlagOptions=function(){
			var d = $q.defer();
			var listPosFlag = JSON.parse(sessionStorage.getItem('PFCONTROL_POSFLAG_LIST'));
			if((listPosFlag.length==0)){
				PosFlagControlMain.getPosFlagOptions().then(function(data){
					if(data.data.length>0){
						d.resolve(data.data);
					}else{
						d.reject();
					}
				}).catch(function(data){
					d.reject();
				});	
				
	
			}else{
				if(listPosFlag.length>0){
					d.resolve(listPosFlag);
				}else{
					d.reject();
				}
			}
			return d.promise;
			
		};
		
		
		//********************************************************************
		//EJECUTA CUANDO CAMBIA UNA VALOR DEL POSFLAG SELECCIONADO EN LA LISTA
		//********************************************************************
		$scope.PFlagChange=function(posId){
			var posValue = '';
			
			if(posId==1){
				posValue = $scope.posFlagControl.PosF1;
			}

			PosFlagControlMain.updatePosFlag(posId,posValue);
		};
		
		
		//*****************************
		//POBLA EL COMBOBOX DE POSFLAG
		//*****************************
		$scope.gettPosFlagOptions=function(){
			var d = $q.defer();
			$scope.loadPostFlagOptions().then(function(options){
				sessionStorage.setItem('PFCONTROL_POSFLAG_LIST', JSON.stringify(options));
				for (var i=0; i<=options.length-1; i++) {
					if(options[i].flag_no==1){
						$scope.posFlagControl.posFlag1Label =options[i].name; 
						$scope.posFlagControl.posFlag1List =[];
						var opciones = options[i].options;
						for (var j=0; j<=opciones.length-1; j++) {

							var opcion=opciones[j];
							if(opcion.is_active==true){
								$scope.posFlagControl.posFlag1List.push(opcion);
							}
							
						}
						var posFlag1Select = sessionStorage.getItem('PFCONTROL_POSFGLAG1');

					    //*****************************
						//BUSCA EL NÚMERO DE DOCUMENTO DE LA BOLETA MANUAL
						//*****************************
						if(posFlag1Select== "35 BOLETA")
						{
							console.log("Inicia Búsqueda del Número de documento de Boleta Manual");

							var workstation_name;
							var BoletaManualNo;
							var BoletaManualNo;
							var BMHasta;
							var BMCantidadRestanteModificar;
							
							//Documentación sobre el ProxyModel docs/#/api/prismApp.common.models.ProxyModel
							ModelService.get('Proxy').
							then(function(datawk){
								workstation_name= datawk[0]['workstation_name'];

								ModelService.get('Proxy',{filter:'workstation_name,eq,'+ workstation_name,cols:'sid'})
							    .then(function(data){

								ModelService.get('ProxyExtension',{proxy_sid:data[0].sid,cols:'*'})
								.then(function(datas){
									
									var lisconfiguration = JSON.parse(datas[0]['configuration']);
									BoletaManualNo= lisconfiguration.BM;
									BMHasta= lisconfiguration.BMHasta;
									BMCantidadRestanteModificar= lisconfiguration.BMCantidadRestanteNotificar;							
									
									var folioNotificar= (parseInt(BMHasta)-parseInt(BMCantidadRestanteModificar))
									
									if(parseInt(BoletaManualNo)>=parseInt(folioNotificar))
                                     {
										 alert("<<Notificación>> El rango límite del número de folios se encuentra próximo. Comunicarse con la Adminitración");
									 }

									 if(parseInt(BoletaManualNo)>parseInt(BMHasta))
									 {
										alert("<<Notificación>> El número de folio superó el rango límite. No es posible almacenar el documento");
									 }
									 else
									 {
										$scope.posFlagControl.FiscalDocId = BoletaManualNo;
									 }
									
									});
							});

							  });
						
						}
						else
						{
							$scope.posFlagControl.FiscalDocId = "";
						}
						
						if( (typeof(posFlag1Select) == 'string') && (posFlag1Select.length>0)){
							var index = $scope.posFlagControl.posFlag1List.findIndex(x=>x.flag_option === posFlag1Select);
							if(index>=0){
								$scope.posFlagControl.PosF1 = $scope.posFlagControl.posFlag1List[index];
							}
						};
					};
					
					
				}
				d.resolve();
			}).catch(function(){
				$scope.posFlagControl.posFlag1List = [];
				d.resolve();
			});
			
			return d.promise;
		};
		
		
		//**********************************
		//EJECUTA CUANDO ENTRA AL DOCUMENTO
		//**********************************
		
		if(typeof (DocumentPersistedData.DocumentInformation.EftInvoiceNumber)=='number'){
			
			var activeDocument = ModelService.fromCache('Document')[0];
			if((activeDocument.status==4)||(activeDocument.is_held==true)){
				PosFlagControlMain.checkPosFlag(activeDocument.sid);
				$scope.posFlagControl.disable = true;

			};
			
			if(activeDocument.pos_flag1!=undefined){
				sessionStorage.setItem('PFCONTROL_POSFGLAG1', activeDocument.pos_flag1);	
			};
			
			$scope.$watch(PosFlagControlMain.GetSelectedPosFlag1, function (change) {$scope.gettPosFlagOptions()}.bind(this));
			
			

		};
    }
];


//*******************************
//LAYOUTCTRL - REGISTRO DE MODULO
//*******************************

var app = window.angular.module('prismPluginsVyV.controller.PosFlagControlCtrl', [])
    .controller('PosFlagControlCtrl', PosFlagControlCtrl);
