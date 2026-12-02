var ARPISAjusteRecepcion = ["$http", "$scope","$location", "$window", "$q", "DocumentPersistedData", "ExternalDataService", "ModelService", "$state", "$stateParams", "$timeout", "$log", "NotificationService", "PrismUtilities", "prismSessionInfo", "$rootScope","ShopperDisplay","LineDisplay","$uibModal","$translate", 'alertService','Toast',               
	function ($http, $scope,$location, $window, $q, DocumentPersistedData, ExternalDataService, ModelService, $state, $stateParams, $timeout, $log, NotificationService, PrismUtilities, prismSessionInfo, e, ShopperDisplay, LineDisplay,$uibModal, $translate, alertService,Toast) {
    'use strict';
	var deferred = $q.defer();
	var fechaActual = new Date();
	$scope.v_adjno = "";
	$scope.v_memoStatus = "Pendiente";
	$scope.v_memoSource = "Manual";	
	$scope.v_createddatetime = fechaActual.toLocaleDateString();
    $scope.v_modifieddatetime = 'Nunca';
    $scope.v_subsidiarysid = prismSessionInfo.get().subsidiarysid;	
	$scope.v_storesid = prismSessionInfo.get().storesid;
	$scope.v_employeesid = prismSessionInfo.get().employeesid;
	$scope.v_employeename = prismSessionInfo.get().employeename;
	$scope.v_employeeList = [{sid:$scope.v_employeesid,name:$scope.v_employeename}];
	$scope.v_reasonsid = '';
	$scope.v_totadjqty = 0;
	$scope.gridReady = false;
	$scope.disableSearch = false;
	$scope.cantidadAjuste = 0;
	$scope.searchStr = '';
	$scope.modoOperacion = 'Nuevo';
	$scope.adjrowversion = "";
	let arr = [];
	$scope.data = arr;


	/******************* RESCATO VARIABLES DE SESION ********************/
	var var_arpis_asn = sessionStorage.getItem("ARPIS_ASN");
	var var_obj_arpis_asn = "";
	
	if(var_arpis_asn  != "" && var_arpis_asn != undefined && var_arpis_asn != null){
			var_obj_arpis_asn = JSON.parse(var_arpis_asn);	
			//$scope.v_asn_referencia =  var_obj_arpis_asn.asnno;
	}
	
	
	/******************* VALIDACION DE URL PARA REGISTROS NUEVOS Y ACTUALIZACIONES ********************/
	var url = $location.url();
	var arrayUrl = url.split('/');
	const ultimoparametro = arrayUrl[arrayUrl.length-1];
	
	if(ultimoparametro == "ajusterecepcion" || ultimoparametro == "home"){
		console.log("el registro es nuevo");
	}else{
		/*verifico si estamos en la pantalla de ajuste y si el sid es valido*/

			$.ajax({
			  url: "/api/backoffice/adjustment/"+ultimoparametro+"?cols=*,adjitem,adjitem.*",
			  method: "GET",
			  headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
			  success: function(response) {
				  var data = response.data[0];
				  console.log(data);
				// Procesar la respuesta del servidor
				if(data == undefined){
					console.log("no existe el ajuste");
				}else{	
					console.log("Ajuste");	
					$scope.v_storesid = data.storesid;
					$scope.adjrowversion = data.rowversion;
					$scope.modoOperacion = 'Edicion';
					if(data.status == 3){
						$scope.v_memoStatus = "En Progreso";
						$scope.v_modifieddatetime = fechaActual.toLocaleDateString();
					}	
					if(data.status == 4){
						$scope.v_memoStatus = "Completado";
						$scope.modoOperacion = 'Terminado';
					}
					
					var div_asn_referencia = document.getElementById("div_asn_referencia");
					div_asn_referencia.style.display = "block";
					div_asn_referencia.value = data.note;
					
					var select = document.getElementById("amReasonSid");
					select.value = "string:"+data.adjreasonsid;
					$scope.v_asn_referencia = div_asn_referencia.value;
					$scope.cambioASN();
					
					console.log(data.adjitem);
					for (let i = 0; i < data.adjitem.length; i++) {
							var item ={alu:data.adjitem[i].alu
											,description4 :data.adjitem[i].description4
											,description2 : data.adjitem[i].description2
											,size: data.adjitem[i].item_size
											,attribute:data.adjitem[i].attribute
											,adj:data.adjitem[i].adjvalue
											,obs:data.adjitem[i].itemnote1
											,itemsid:data.adjitem[i].itemsid
											,sid:data.adjitem[i].sid
											,rowversion:data.adjitem[i].rowversion
											};
											
								arr.push(item);			
					}	
					
					$scope.data = arr;
					$scope.gridOptions.data = $scope.data;
					$scope.gridApi.core.refresh();
					$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);
					console.log($scope.modoOperacion );
					
				}
			  },
			  error: function(xhr, status, error) {
				// Manejar errores
				console.log("Error: " + error);
				$scope.gridReady = false;
			  }
			});

	}	


	/******************* VALIDACION DE PERMISOS ********************/
	console.log($scope.modoOperacion );
	console.log('permisos' + prismSessionInfo.get().permissions.adjmemosupdatememo);
	$scope.bloqueaBotonNuevo = true;
	$scope.bloqueaBotonAprobar = true;
	if(prismSessionInfo.get().permissions.adjmemoscreateqtymemo === "ALLOW"){
		$scope.bloqueaBotonNuevo = false;
	}
	if(prismSessionInfo.get().permissions.adjmemosupdatememo === "ALLOW"){
		$scope.bloqueaBotonAprobar = false;
	}		

	$scope.gridOptions = {
                                enableSorting: !0,
                                enableRowSelection: !0,
                                enableColumnResizing: !1,
                                enableCellEdit: !0,
                                showColumnMenu: !1,
                                enableGridMenu: !0,
                                enableSelectAll: !1,
                                multiSelect: !1,
                                cellClass: function () {
                                    return "rp-gridCell";
                                },
                                columnDefs: [
                                    { field: "alu", displayName:  "ALU", enableCellEdit: !1 },
									{ field: "description4", displayName:  "Variante", enableCellEdit: !1 },
									{ field: "description2", displayName:  "Descripcion 2", enableCellEdit: !1 },
									{ field: "size", displayName:  "Tamaño", enableCellEdit: !1 },
									{ field: "attribute", displayName:  "Color", enableCellEdit: !1 },
                                    {
                                        field: "adj",
                                        displayName: "Cant. Ajuste",
                                        enableCellEdit: true,
                                        editableCellTemplate:
                                            '<div><form name="inputForm"><input numberonly="" type="text" data-currency-formatter="number" numberonly min="0" decimals="0" ng-class="\'colt\' + col.uid" ui-grid-editor ng-model="MODEL_COL_FIELD"></form></div>',
                                    },
									 {
                                        field: "obs",
                                        displayName: "Observacion",
                                        enableCellEdit: !0,
                                        editableCellTemplate:
                                            '<div><form name="inputForm"><input type="text" maxlength="50" ng-class="\'colt\' + col.uid" ui-grid-editor ng-model="MODEL_COL_FIELD"></form></div>',
                                    },
                                ],
                                data: "data",
								onRegisterApi: function(gridApi){ 
									$scope.gridApi = gridApi;
									
									gridApi.edit.on.afterCellEdit($scope, function(rowEntity, colDef, newValue, oldValue) {

										if(colDef.name== "adj"){
											var select = document.getElementById("amReasonSid");
											var valorSeleccionado = select.options[select.selectedIndex].text;

											
											if( valorSeleccionado == "Ajuste Recepción Faltante" ){		
												var_arpis_asn = sessionStorage.getItem("ARPIS_ASN");										
												var_obj_arpis_asn = JSON.parse(var_arpis_asn);
												if(!$scope.verificaCantidadItem(var_obj_arpis_asn.recvitem,rowEntity.alu,newValue)){
													Toast.Error('Error Memo Ajuste', 'No puede declarar un faltante mayor al del ASN' , false, true);
													rowEntity.adj = 0; //oldValue; se deja en cero en caso de error
												}
												
												
											}
											
											$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);
											$scope.$apply();
										}
										

									});
								}
                            }
	
	//console.log(prismSessionInfo.get());
	
	ModelService.get('Store', {
                        filter: "(active,eq,true)",
                        cols: "sid,store_name",
                        sort: "store_name, asc"
                    }).then(function(data){
						$scope.v_storeList = data;
					});

	ModelService.get('Reason', {
                        filter:'(Name,NE,"Cust")AND(Name,NE,"Qty")AND(Name,NE,"Pkg")AND(Name,NE,"Lty")AND(REASON_TYPE,EQ,5)AND(ACTIVE,EQ,true)AND(SUBSIDIARY_SID,EQ,'+$scope.v_subsidiarysid+')',
                        cols: "sid,name"
                    }).then(function(data){
						$scope.v_reasonList = data;
					});				
	
	$scope.navegarAjusteRecepcion = function ($scope) {
		$location.url('ajusterecepcion');
	}
	
	$scope.cambiaAdj = function (objeto) {
		console.log(objeto);
	}
	
	
	$scope.itemDetails = function () {
		console.log("itemDetails");
	}
	
	$scope.cambiaMotivo = function () {
		console.log("cambiaMotivo");
		$scope.data = [];
		$scope.gridOptions.data = $scope.data;
		$scope.gridApi.core.refresh();
		$scope.v_asn_referencia = "";
		$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);

		var div_asn_referencia = document.getElementById("div_asn_referencia");
		div_asn_referencia.style.display = "none";
		var select = document.getElementById("amReasonSid");
		var valorSeleccionado = select.options[select.selectedIndex].text;
		console.log(valorSeleccionado);
		
		if( valorSeleccionado == "Dif Recepción cargo a CD" ){
			div_asn_referencia.style.display = "block";
			var inputElement = document.getElementById('asn_referencia');
			inputElement.focus();
		}
		if( valorSeleccionado == "Dif Recepción cargo a Tienda"){
			div_asn_referencia.style.display = "block";
			var inputElement = document.getElementById('asn_referencia');
			inputElement.focus();
		}										
	}

	$scope.cuentaCantAjuste = function (arreglo) {
		var contador = 0
		for (let i = 0; i < arreglo.length; i++) {
			contador = contador + arreglo[i].adj; 
		}
		return 	contador;	
	}
	
	$scope.verificaExisteItem = function (arreglo,alu) {
		for (let i = 0; i < arreglo.length; i++) {
			if(arreglo[i].alu == alu){
				return true;
			}		
		}
		return 	false;	
	}
	
	$scope.verificaCantidadItem = function (arreglo,alu,cantidad) {
		for (let i = 0; i < arreglo.length; i++) {
			if(arreglo[i].alu == alu){
				if(arreglo[i].qty >= cantidad){
					return true;
				}
			}		
		}
		return 	false;	
	}
	
	$scope.removeMemoItemAdj = function () {
	
		if($scope.modoOperacion == 'Nuevo'){
			for (let i = 0; i <$scope.data.length; i++) {

				if($scope.gridApi.selection.getSelectedRows()[0].alu == $scope.data[i].alu){
					$scope.data.splice(i, 1);
				}		
			}

			$scope.gridOptions.data = $scope.data;
			$scope.gridApi.core.refresh();
		}else{
			 var modalOptions =  {
											closeButtonText: 'Aceptar',
											headerText: 'Error',
											bodyText1: 'No puede eliminar los articulos una vez creado el Memo de ajuste, Si no desea que se realicen ajustes al item deje en 0 la cantidad Ajuste.',
											bodyText2: ''
										};
			setTimeout(	function () { waitingDialog.hide(); }, 0);
					alertService.showModal({}, modalOptions).then
					(function (result) 
						{ 
							document.getElementById("asn_referencia").value = "";
							var inputElement = document.getElementById('asn_referencia');
							$scope.v_asn_referencia =  null;
							inputElement.focus();
							$scope.gridReady = false;
							
						}
					);
		}
	}
	
	$scope.nuevoAjusteRecepcion = function () {
		arr = [];
		$scope.data = [];
		$scope.gridOptions.data = $scope.data;
		$scope.gridApi.core.refresh();
		$scope.v_asn_referencia = "";
		$scope.v_reasonsid = "";
		$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);
		var select = document.getElementById("amReasonSid");
		select.value = "";
		var div_asn_referencia = document.getElementById("div_asn_referencia");
		div_asn_referencia.style.display = "none";
		var inputElement = document.getElementById('asn_referencia');
		select.focus();
		
		$scope.navegarAjusteRecepcion();

	}
	
	$scope.guardarAjusteRecepcion = function () {
		var select = document.getElementById("amReasonSid");
		var amReasonSid = select.value.replace("string:","");
		var inputElement = document.getElementById('asn_referencia');
		var asn_guardar = inputElement.value;
			
		console.log("guardar")	;
		
		$http({
            method: 'POST',
            url: "/api/backoffice/adjustment",
            data: '{"data":[{"originapplication":"PRISM_ADJ","status":3,"adjtype":0,"clerksid":"'+$scope.v_employeesid+'","sbssid":"'+$scope.v_subsidiarysid+'","creatingdoctype":8,"origstoresid":"'+$scope.v_storesid+'","storesid":"'+$scope.v_storesid+'","adjreasonsid":"'+amReasonSid+'", "note":"'+asn_guardar+'"  }]}'
          }).then(
            function(response) {
				console.log(response);
              var data = response.data.data[0];
			  console.log(data.sid);
				var sid_adj = data.sid;
						for (let i = 0; i <$scope.data.length; i++) {
							let dataAux = '{"data":[{"originapplication":"RProPrismWeb","itemsid":"'+$scope.data[i].itemsid+'","adjsid":"'+sid_adj+'","altcost":null,"adjvalue":'+$scope.data[i].adj+', "itemnote1":"'+$scope.data[i].obs+'"}]}';
							setTimeout(function (dataAux) {
							  var req = $http({
								 url: "/api/backoffice/adjustment/"+sid_adj+"/adjitem",
								 method: "POST",
								 data:dataAux						  
								 }).then(
								function(response2) {
								   console.log(response2);
									  var data2 = response2.data.data[0];
									// Procesar la respuesta del servidor
									if(data == undefined){
										 console.log("undefined");
									}else{	
										console.log("articulo OK");
									}
								},
								function(error) {
								  console.log("Error: " + error);
								}
							  );
							}, i * 500,dataAux);		
						}
						
						$scope.data = [];
						$scope.gridOptions.data = $scope.data;
						$scope.gridApi.core.refresh();
						$scope.v_asn_referencia = "";
						$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);
						var select = document.getElementById("amReasonSid");
						select.value = "";
						var div_asn_referencia = document.getElementById("div_asn_referencia");
						div_asn_referencia.style.display = "block";
						var inputElement = document.getElementById('asn_referencia');
						select.focus();
						arr = [];
						Toast.Success('Memo Ajuste OK', 'El ajuste se ha creado exitosamente', false, true);
            },
            function(error) {
              console.log(error);
            }
          );

	}
	
	$scope.actualizarAjusteRecepcion = function () {
		var select = document.getElementById("amReasonSid");
		var amReasonSid = select.value.replace("string:","");
		var inputElement = document.getElementById('asn_referencia');
		var asn_guardar = inputElement.value;

		console.log("actualizando");
		for (let i = 0; i <$scope.data.length; i++) {
			console.log($scope.data[i]);
			if($scope.data[i].sid !== undefined  ){
				
					let dataAux = '{"data":[{"originapplication":"RProPrismWeb","itemsid":"'+$scope.data[i].itemsid+'","adjsid":"'+ultimoparametro+'","altcost":null,"adjvalue":'+$scope.data[i].adj+', "itemnote1":"'+$scope.data[i].obs+'", "rowversion":'+$scope.data[i].rowversion+'   }]}';
					console.log(dataAux);
					setTimeout(function (dataAux,itemsid) {
						console.log("actualizando");
					  var req2 = $http({
						 url: "/api/backoffice/adjustment/"+ultimoparametro+"/adjitem/"+itemsid,
						 method: "PUT",
						 data:dataAux						  
						 }).then(
						function(response2) {
						   console.log(response2);
							  var data2 = response2.data.data[0];
							// Procesar la respuesta del servidor
							if(data == undefined){
								 console.log("undefined");
							}else{	
								console.log("articulo OK");
							}
						},
						function(error) {
						  console.log("Error: " + error);
						}
					  );
					}, i * 500,dataAux,$scope.data[i].sid);

			}else{
					let dataAux = '{"data":[{"originapplication":"RProPrismWeb","itemsid":"'+$scope.data[i].itemsid+'","adjsid":"'+ultimoparametro+'","altcost":null,"adjvalue":'+$scope.data[i].adj+', "itemnote1":"'+$scope.data[i].obs+'"}]}';
					setTimeout(function (dataAux) {
					  var req = $http({
						 url: "/api/backoffice/adjustment/"+ultimoparametro+"/adjitem",
						 method: "POST",
						 data:dataAux						  
						 }).then(
						function(response2) {
						   console.log(response2);
							  var data2 = response2.data.data[0];
							// Procesar la respuesta del servidor
							if(data == undefined){
								 console.log("undefined");
							}else{	
								console.log("articulo OK");
							}
						},
						function(error) {
						  console.log("Error: " + error);
						}
					  );
					}, i * 500,dataAux);
				
			}		
		}
		
		$scope.data = [];
		$scope.gridOptions.data = $scope.data;
		$scope.gridApi.core.refresh();
		$scope.v_asn_referencia = "";
		$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);
		var select = document.getElementById("amReasonSid");
		select.value = "";
		var div_asn_referencia = document.getElementById("div_asn_referencia");
		div_asn_referencia.style.display = "block";
		var inputElement = document.getElementById('asn_referencia');
		select.focus();
		arr = [];
		Toast.Success('Memo Ajuste OK', 'El ajuste se ha actualizado exitosamente', false, true);

	}
	
	$scope.EliminiarItem = function (adjsid,itemsid) {

		var reqUploadSettings = {
			   url: "/api/backoffice/adjustment/"+adjsid+"/adjitem/"+itemsid,
			   method: "DELETE",
			   dataType: "json",
			   headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
		};
		var resp =  $http(reqUploadSettings).then(function (responseUpload) {
			console.log(responseUpload);
		});	

	}
	
	$scope.AprobarAjusteRecepcion = function () {

		let dataAux = '{"data":[{"verified":1, "rowversion":'+$scope.adjrowversion+'   }]}';
					console.log(dataAux);
		var req2 = $http({
		 url: "/api/backoffice/adjustment/"+ultimoparametro,
		 method: "PUT",
		 data:dataAux						  
		 }).then(
		function(response2) {
		   Toast.Success('Memo Ajuste OK', 'El ajuste se ha aprobado exitosamente', false, true);
		   $scope.nuevoAjusteRecepcion();
		},
		function(error) {
		  console.log("Error: " + error);
		}
	  );

	}
	

	$scope.cambioASN = function (){
		//eliminarTodosItemsASN();
		//var asn_referencia = document.getElementById("asn_referencia");
		var valor_asn_referencia = $scope.v_asn_referencia;
		console.log(valor_asn_referencia);
			
		if(valor_asn_referencia != "" && valor_asn_referencia != null && valor_asn_referencia.length >= 8){
			$.ajax({
			  url: "/api/backoffice/receiving?cols=*,recvterm,recvterm.termtype,recvitem,recvitem.*&filter=asnno,eq,"+valor_asn_referencia,
			  method: "GET",
			  headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
			  success: function(response) {
				  console.log(response);
				  var data = response.data[0];
				  console.log(data);
				// Procesar la respuesta del servidor
				if(data == undefined){
					 sessionStorage.setItem("ARPIS_ASN", "");
					 var modalOptions =  {
											closeButtonText: 'Aceptar',
											headerText: 'Error',
											bodyText1: 'El ASN '+valor_asn_referencia+' no se encuentra registrado.',
											bodyText2: ''
										};
					setTimeout(	function () { waitingDialog.hide(); }, 0);
					alertService.showModal({}, modalOptions).then
					(function (result) 
						{ 
							$scope.v_storesid = prismSessionInfo.get().storesid;
							document.getElementById("asn_referencia").value = "";
							var inputElement = document.getElementById('asn_referencia');
							$scope.v_asn_referencia =  null;
							inputElement.focus();
							$scope.gridReady = false;
							
						}
					);
					 
				}else{	
					sessionStorage.setItem("ARPIS_ASN", JSON.stringify(data));
					$scope.v_asn_referencia = document.getElementById("asn_referencia").value;
					$scope.gridReady = true;
					console.log("tengo el storesid =" +$scope.v_storesid +" y pondre a "+data.storesid);
					$scope.v_storesid = data.storesid;
					var itemLookup = document.getElementById('itemLookup');
					itemLookup.focus();
					console.log("existe ASN");
				}
			  },
			  error: function(xhr, status, error) {
				// Manejar errores
				console.log("Error: " + error);
				$scope.gridReady = false;
				$scope.v_storesid = prismSessionInfo.get().storesid;
			  }
			});
		}else{
			sessionStorage.setItem("ARPIS_ASN", "");
			$scope.gridReady = false;
			$scope.v_storesid = prismSessionInfo.get().storesid;
		}	
				
	}
	
	var m = [],
		p = 0,
		f = 0;
	
	$scope.listenScannerInput = function (e) {
		f = new Date().getTime();
		var t = [8, 9, 16, 18, 19, 20, 27, 33, 34, 35, 36, 37, 38, 39, 40, 45, 46, 91, 92, 93, 112, 113, 114, 115, 116, 117, 118, 119, 120, 121, 122, 123, 144, 145];
		if (13 === e.which) {
			var select = document.getElementById("amReasonSid");
			var valorSeleccionado = "";
			try{
				valorSeleccionado =  select.options[select.selectedIndex].text;
			}catch(error){
					console.log(error);
			}	
			if( valorSeleccionado == "" ){
				var modalOptions =  {
											closeButtonText: 'Aceptar',
											headerText: 'Error',
											bodyText1: 'Debe seleccionar el Motivo',
											bodyText2: ''
										};
					setTimeout(	function () { waitingDialog.hide(); }, 0);
					alertService.showModal({}, modalOptions).then
					(function (result) 
						{ 
							select.focus();
						}
					);
			}else{
			
				var asn_referencia = document.getElementById('asn_referencia').value;
				if( asn_referencia == "" && valorSeleccionado !="Uniforme" ){
					var modalOptions =  {
												closeButtonText: 'Aceptar',
												headerText: 'Error',
												bodyText1: 'Debe seleccionar el ASN de referencia',
												bodyText2: ''
											};
						setTimeout(	function () { waitingDialog.hide(); }, 0);
						alertService.showModal({}, modalOptions).then
						(function (result) 
							{ 
								document.getElementById('asn_referencia').focus();
							}
						);
				}else{
					$.ajax({
						  url: "/v1/rest/inventory?cols=*&filter=(alu,eq,%22"+$scope.searchStr+"%22)AND(active,eq,true)",
						  method: "GET",
						  headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
						  success: function(response) {
							  console.log(response)
							  var data = response[0];
							// Procesar la respuesta del servidor
							if(data == undefined){
								
								 Toast.Error('Error Memo Ajuste', 'El articulo '+$scope.searchStr+' no se encuentra registrado', false, true);
							}else{	
								
								var item ={alu:data.alu
											,description4 :data.description4
											,description2 : data.description2
											,size: data.item_size
											,attribute:data.attribute
											,adj:0
											,obs:"-"
											,itemsid:data.sid
											};
								if(arr.find(element => element.alu === $scope.searchStr)){

									 Toast.Error('Error Memo Ajuste', 'El articulo '+$scope.searchStr+' ya se encuentra en el memo de ajuste', false, true);
								}else{		

									var select = document.getElementById("amReasonSid");
									var valorSeleccionado = select.options[select.selectedIndex].text;
									
									if( valorSeleccionado == "Ajuste Recepción Faltante" ){
										var var_arpis_asn = sessionStorage.getItem("ARPIS_ASN");
										var var_obj_arpis_asn = "";
										
										if(var_arpis_asn  != "" && var_arpis_asn != undefined && var_arpis_asn != null){
												var_obj_arpis_asn = JSON.parse(var_arpis_asn);
												if($scope.verificaExisteItem(var_obj_arpis_asn.recvitem,$scope.searchStr)){
													arr.push(item);
													$scope.data = arr;
													$scope.gridApi.core.refresh();
													$scope.searchStr = "";
													
													var itemLookup = document.getElementById('itemLookup');
													itemLookup.focus();
													
													$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);
												}else{
														Toast.Error('Error Memo Ajuste', 'El articulo '+$scope.searchStr +' no existe en el ASN '+asn_referencia , false, true);
												}		
										}else{
											Toast.Error('Error Memo Ajuste', 'Por favor verifique el ASN '+asn_referencia , false, true);
										}	
									}else{	
								
										arr.push(item);
										$scope.data = arr;
										$scope.gridApi.core.refresh();
										$scope.searchStr = "";
										
										var itemLookup = document.getElementById('itemLookup');
										itemLookup.focus();
										
										$scope.cantidadAjuste = $scope.cuentaCantAjuste($scope.data);
									}
								}

							}
						  },
						  error: function(xhr, status, error) {
							// Manejar errores
							console.log("Error: " + error);
							
						  }
						});

				}			
			}
			
		} else {
			if (-1 === t.indexOf(e.which)) {
				var r;
				switch (e.which) {
					case 190:
						r = String.fromCharCode("110");
						break;
					case 17:
						r = "--###--";
						break;
					default:
						r = String.fromCharCode(e.which);
				}
				m.push(r);
			}
			46 === e.which && m.splice(e.target.selectionStart, 1), 8 === e.which && m.pop();
		}
		p = f;
	}	
	
	deferred.resolve();
    return deferred.promise;


	 
}];


var app = window.angular.module('prismPluginsARPIS.controller.ARPISAjusteRecepcion', [])
	.controller('ARPISAjusteRecepcion', ARPISAjusteRecepcion);
	
window.angular.module('prismPluginsARPIS.module.ARPISAjusteRecepcionRouteModule', [], null)
    .config(function($stateProvider, $urlRouterProvider) {

		$stateProvider 
		  .state({
			name: "ARPISAjusteRecepcionName",
			url: "/ajusterecepcion",
			templateUrl: function() {
				return "/plugins/ARPIS/AjusteRecepcion/adj-memo/adj-memo.htm"
			},
			controller: ARPISAjusteRecepcion})
		  /* Pantalla de Ajuste Recepcion para abrir un memo existente (actualizar / aprobar).
		     En la version antigua de Prism este destino reemplazaba al estado core "store-ops.adjmemo";
		     aqui se registra como estado propio para no tocar el core. */
		  .state('store-ops.ajusterecepcion', {
			url: "/ajusterecepcion/:mode/:sid",
			templateUrl: function() {
				return "/plugins/ARPIS/AjusteRecepcion/adj-memo/adj-memo.htm"
			},
			controller: ARPISAjusteRecepcion});
	})
	/* Cuando se abre un memo desde "Buscar Memo de Ajuste" (estado core store-ops.adjmemo),
	   si el memo fue creado por Ajuste Recepcion se redirige a la pantalla del plugin para que
	   el district manager lo actualice o apruebe. Cualquier otro memo sigue en la pantalla core. */
	.run(['$injector', '$rootScope', '$state', '$http', '$q', 'ModelService', function ($injector, $rootScope, $state, $http, $q, ModelService) {
		'use strict';
		var ESTADO_CORE = 'store-ops.adjmemo';
		var ESTADO_PLUGIN = 'store-ops.ajusterecepcion';
		var ORIGEN_PLUGIN = 'PRISM_ADJ';
		var MOTIVOS_PLUGIN = ['dif recepción cargo a cd', 'dif recepción cargo a tienda', 'uniforme', 'ajuste recepción faltante'];

		function debeEvaluar(params) {
			return !!(params && params.sid && params.mode !== 'blank');
		}

		/* Resuelve true solo si el memo pertenece a Ajuste Recepcion; ante cualquier error resuelve false (pantalla core). */
		function esAjusteRecepcion(sid) {
			return $http.get('/api/backoffice/adjustment/' + sid + '?cols=sid,originapplication,adjreasonsid', {
				headers: { 'accept': 'application/json, text/plain, version=2', 'auth-session': sessionStorage.getItem('PRISMAUTH') }
			}).then(function (resp) {
				var memo = resp && resp.data && resp.data.data && resp.data.data[0];
				if (!memo) { return false; }
				if (String(memo.originapplication || '').toUpperCase() === ORIGEN_PLUGIN) { return true; }
				if (!memo.adjreasonsid) { return false; }
				return ModelService.get('Reason', { filter: '(sid,eq,' + memo.adjreasonsid + ')', cols: 'sid,name' })
					.then(function (motivos) {
						var nombre = motivos && motivos[0] && motivos[0].name ? String(motivos[0].name).trim().toLowerCase() : '';
						return MOTIVOS_PLUGIN.indexOf(nombre) !== -1;
					}, function () { return false; });
			}).catch(function (error) {
				console.log('Ajuste Recepcion: no se pudo validar el memo ' + sid + ', se abre la pantalla estandar', error);
				return false;
			});
		}

		if ($injector.has('$transitions')) {
			/* ui-router 1.x */
			$injector.get('$transitions').onBefore({ to: ESTADO_CORE }, function (trans) {
				var params = trans.params();
				if (!debeEvaluar(params)) { return true; }
				return esAjusteRecepcion(params.sid).then(function (esPlugin) {
					return esPlugin
						? trans.router.stateService.target(ESTADO_PLUGIN, { mode: params.mode, sid: params.sid }, trans.options())
						: true;
				});
			});
		} else {
			/* ui-router 0.x */
			var pasarAlCore = {};
			$rootScope.$on('$stateChangeStart', function (event, toState, toParams) {
				if (!toState || toState.name !== ESTADO_CORE || !debeEvaluar(toParams)) { return; }
				if (pasarAlCore[toParams.sid]) { delete pasarAlCore[toParams.sid]; return; }
				event.preventDefault();
				esAjusteRecepcion(toParams.sid).then(function (esPlugin) {
					if (esPlugin) {
						$state.go(ESTADO_PLUGIN, { mode: toParams.mode, sid: toParams.sid }, { reload: true });
					} else {
						pasarAlCore[toParams.sid] = true;
						$state.go(ESTADO_CORE, toParams, { reload: true });
					}
				});
			});
		}
	}]);
