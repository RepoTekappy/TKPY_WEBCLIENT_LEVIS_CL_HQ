/*
This directive allows us to pass a function in on an enter key to do what we want.
 */
var placeSearch, autocomplete, autocomplete_textarea;
var componentForm = {
  street_number: 'short_name',
  route: 'long_name',
  locality: 'long_name',
  administrative_area_level_3: 'short_name',
  administrative_area_level_2: 'short_name',
  administrative_area_level_1: 'short_name',
  country: 'long_name',
  postal_code: 'short_name'
}; 
 
angular.module("prismApp").directive('dlEnterKey', function () {
    return function (scope, element, attrs) {
        element.bind("keydown keypress", function (event) {
            var keyCode = event.which || event.keyCode;
            // If enter key is pressed
            if (keyCode === 13) {
                scope.$apply(function () {
                    // Evaluate the expression
                    scope.$eval(attrs.dlEnterKey);
                });

                event.preventDefault();
            }
        });
    };
});
function validaRut(rut)
{ 
	var suma=0; 
	var arrRut = rut.split("-"); 
	var rutSolo = arrRut[0]; 
	var verif = arrRut[1]; 
	var continuar = true; 
	for(i=2;continuar;i++)
	{ 
		suma += (rutSolo%10)*i; 
		rutSolo = parseInt((rutSolo /10)); 
		i=(i==7)?1:i; 
		continuar = (rutSolo == 0)?false:true;
	}
	resto = suma%11; dv = 11-resto; 
	if(dv==10)
	{  
		if(verif.toUpperCase() == 'K') return true;
	}
	else 
	{
		if (dv == 11 && verif == 0)
		{
		   return true; 
		}
		else 
		{
			if (dv == verif) 
			{
				return true; 
			}
			else 
			{
				return false;
			}
		}
	}
}

function cargaAucompleteDirecciones(vyv_utiliza_api_dir_google_local){
	console.log("estoy en la funcion cargaAucompleteDirecciones con el valor " + vyv_utiliza_api_dir_google_local);
	vyv_utiliza_api_dir_google = vyv_utiliza_api_dir_google_local;

	if(vyv_utiliza_api_dir_google ){ 
		console.log("mostrando api google");
		$('#direccion').attr('readonly', true);
		$('#numero').attr('readonly', true);
		$('#depto').attr('readonly', true);
		$('#comuna').attr('readonly', true);
		$('#ciudad').attr('readonly', true);
		$('#region').attr('readonly', true);
	  
	}else{ 
		$(".buscardir").hide();
		$('#direccion').attr('readonly', false);
		$('#numero').attr('readonly', false);
		$('#depto').attr('readonly', false);
		$('#comuna').attr('readonly', false);
		$('#ciudad').attr('readonly', false);
		$('#region').attr('readonly', false);
	}

// Cree el objeto de autocompletado, restringiendo la búsqueda
	  autocomplete = new google.maps.places.Autocomplete(
		 (document.getElementById('dir_autocomplete')),
		  { types: ['geocode']
			,componentRestrictions: {country: "cl"}
			});
	  // Cuando el usuario selecciona una dirección en el menú desplegable
	  google.maps.event.addListener(autocomplete, 'place_changed', function() {
		fillInAddress();
	  });

}

function fillInAddress() {
  // Obtener los detalles de lugar el objeto de autocompletado.
  var place = autocomplete.getPlace();
 // console.log( JSON.stringify(place) );
  
  document.getElementById('direccion').value = '';
  document.getElementById('numero').value = '';
  document.getElementById('comuna').value = '';
  document.getElementById('ciudad').value = '';
  document.getElementById('region').value = '';
    

  // Recibe cada componente de la dirección de los lugares más detalles
  // y llena el campo correspondiente en el formulario.
  for (var i = 0; i < place.address_components.length; i++) {
    var addressType = place.address_components[i].types[0];
    if (componentForm[addressType]) {
		var val = place.address_components[i][componentForm[addressType]];
		
		switch(addressType) {
		  case 'street_number':
			document.getElementById('numero').value = val;
			break;
		  case 'route':
			document.getElementById('direccion').value = val;
			break;
		  case 'administrative_area_level_3':
			document.getElementById('comuna').value = val;
			break;	
		  case 'administrative_area_level_2':
			document.getElementById('ciudad').value = val;
			break;
		  case 'administrative_area_level_1':
			document.getElementById('region').value = val;
			break;	
		  case 'postal_code':
			document.getElementById('cod_postal').value = val;
			break;		
		  default:
			// code block
		}
		
		
    }
  }
}


prismApp.controller("ValidarClienteCtrl", ["alertService","$http", "$scope", "$window", "$q", "DocumentPersistedData", "ExternalDataService", "ModelService", "$state", "$stateParams", "$timeout", "$log", "NotificationService", "PrismUtilities", "prismSessionInfo", "$rootScope", 
function (alertService,$http, $scope, $window, $q, DocumentPersistedData, ExternalDataService, ModelService, $state, $stateParams, $timeout, $log, NotificationService, PrismUtilities, o, e) {
    var deferred = $q.defer();

    $scope.buildQueryVC = function ($event) {
        var strDocumentIdClient = $scope.form.searchFilter;
		var input = document.getElementById("inputSearch");
		var fill = input.placeholder;
		var resval = false;
		if (fill == 'RUT')
		{
			resval = validaRut(strDocumentIdClient);
			if (resval == true)
			{
				var filter = 'info1,eq,' + strDocumentIdClient;
				ModelService.get('Customer', {
						filter: filter
					})
					.then(function (customers) {
						$scope.customers = customers;
						if (customers.length > 0) {
							$scope.buildQuery($event);
						} else 
						{
							document.getElementById('inputSearch').disabled = true;
							//$scope.form.searchFilter.disable = true;
							formDialog.setDocumentId(strDocumentIdClient);
							formDialog.openForm('ValidarClienteForm');
							
							
							/*VERIFICACION para datos locales cuando se utilizan muchas tiendas apuntando a un solo webclient*/
							var vyv_dataConfiguracion;
							var vyv_utiliza_api_dir_google_local = vyv_utiliza_api_dir_google;
							ModelService.get('Proxy').then(function(datawk){
									workstation_name= datawk[0]['workstation_name'];
									ModelService.get('Proxy',{filter:'workstation_name,eq,'+ workstation_name,cols:'sid'}).then(function(data){
										ModelService.get('ProxyExtension',{proxy_sid:data[0].sid,cols:'*'}).then(function(datas){
											if(datas[0] === undefined || datas[0] === "undefined" || datas[0] === "" ){
												vyv_utiliza_api_dir_google_local = vyv_utiliza_api_dir_google;
												cargaAucompleteDirecciones(vyv_utiliza_api_dir_google_local);
											}else{
												vyv_dataConfiguracion = datas[0]['configuration'];
												if(vyv_dataConfiguracion === undefined || vyv_dataConfiguracion === "undefined" || vyv_dataConfiguracion === "" ){
													vyv_utiliza_api_dir_google_local = vyv_utiliza_api_dir_google;	
													cargaAucompleteDirecciones(vyv_utiliza_api_dir_google_local);
												}else{
													var lisconfiguration = JSON.parse(datas[0]['configuration']);
													try{
														var vyv_utiliza_api_google_proxy = lisconfiguration.UtilizaApiGoogle;
														if(vyv_utiliza_api_google_proxy == undefined || vyv_utiliza_api_google_proxy == "undefined" || vyv_utiliza_api_google_proxy === undefined || vyv_utiliza_api_google_proxy === "undefined" || vyv_utiliza_api_google_proxy === "" ){
															vyv_utiliza_api_dir_google_local = vyv_utiliza_api_dir_google;
															cargaAucompleteDirecciones(vyv_utiliza_api_dir_google_local);									
														}else{	
															if(vyv_utiliza_api_google_proxy == "NO"){
																vyv_utiliza_api_dir_google_local = false;
																cargaAucompleteDirecciones(vyv_utiliza_api_dir_google_local);
															}else{
																vyv_utiliza_api_dir_google_local = true;
																cargaAucompleteDirecciones(vyv_utiliza_api_dir_google_local);
															}
														}
													} catch (error) {
														vyv_utiliza_api_dir_google_local = true;
														cargaAucompleteDirecciones(vyv_utiliza_api_dir_google_local);
													}		
												}	
											}	
										})			
									})	
							}, function (error) {		
								console.log("error " + error);
							});					
							console.log("termine llamado al proxy");
							
							
							
							document.getElementById('nombre1').focus();
						}
					});

				deferred.resolve();
			}
			else
			{	
				var modalOptions =  {
										closeButtonText: 'Aceptar',
										headerText: 'Error',
										bodyText1: 'RUT incorrecto o invalido, ingréselo en el formato 11111111-1',
										bodyText2: ''
									};
				setTimeout(	function () { waitingDialog.hide(); }, 0);
				alertService.showModal({}, modalOptions).then
				(function (result) 
					{ 
						deferred.reject();
					}
				);
			}
		}
		else
		{
			var filter = 'fullname,lk' + strDocumentIdClient;
			ModelService.get('Customer', {
					filter: filter
				})
				.then(function (customers) {
					$scope.customers = customers;
					if (customers.length > 0) {
						$scope.buildQuery($event);
					} 
					else 
					{
						document.getElementById('inputSearch').disabled = true;
						//$scope.form.searchFilter.disable = true;
						formDialog.setDocumentId(strDocumentIdClient);
						formDialog.openForm('ValidarClienteForm');
						
						
						
						
						
						inicializarAutoCompleteDirecciones();
						document.getElementById('nombre1').focus();
					}
				});

			deferred.resolve();
		}
    };

    $scope.GuardarCliente = function ($event) {

        //VALIDO TODOS LOS CAMPOS REQUERIDOS
        var continuar = true;
        var camposRequeridos = "";
        var form = document.getElementById('frmValidaCliente');
        for (var i = 0; i < form.elements.length; i++) {
            if (form.elements[i].value === '' && form.elements[i].hasAttribute('required')) {
                camposRequeridos += "\r\n *" + form.elements[i].placeholder;                
                continuar = false;
            }
        }
        if (continuar) {
            var cedu = document.getElementById('info1').value;
            $scope.form.searchFilter = cedu;
            //BUSCA EN LA CONFIGURACION EL LISTADOS DE RUTs genericos
            var GeneralConfig = '';
            var RUTEsGenerico = false;
            var lstRutsGenericos = {};
            ModelService.get('Customization', {
                filter: 'name,eq,VyVProxy',
                cols: 'configuration'
            }).then(function (config) {
                if (config.length > 0) {
                    GeneralConfig = config[0].configuration;
                    if (GeneralConfig.length > 0) {
                        var RutsGenericos = GeneralConfig.split(';').find(configItem =>
                            configItem.split('=')[0].replace(/(\r\n|\n|\r)/gm, "") == "RutsGenericos"
                        );
                        if (!PrismUtilities.isNullOrEmpty(RutsGenericos)) {
                            lstRutsGenericos = RutsGenericos.split('=')[1].replace(/({|})/gm, "").split(',');
                            RUTEsGenerico = lstRutsGenericos.includes(cedu);
                        }
                    }
                }

                //CERTIFICA QUE EL NUMERO DE RUT NO ESTE CREADO PREVIAMENTE

                var filter = 'info1,lk,' + cedu + '*';
                ModelService.get('Customer', {
                        filter: filter
                    })
                    .then(function (customers) {
                        $scope.customers = customers;
                        if (customers.length > 0) {
                            NotificationService.addAlert("RUT ya registrado, por favor verifique", '1185');
                        } else {
                            var nomb = document.getElementById('nombre1').value;
                            var apel = document.getElementById('apellido').value;
                            var correo = document.getElementById('correo').value;
							var telefono = document.getElementById('telefono').value;
							var notas = document.getElementById('notas').value; /*Aqui se almacena el Giro*/
							var direccion = document.getElementById('direccion').value; 
							var numero = document.getElementById('numero').value;
							var depto = document.getElementById('depto').value;
							var cod_postal = document.getElementById('cod_postal').value;
							var comuna = document.getElementById('comuna').value;
							var ciudad = document.getElementById('ciudad').value;
							var region = document.getElementById('region').value;
							var fec_nacimiento = document.getElementById('fec_nacimiento').value;
                            var ddlSexo = document.getElementById("sexo");
                            var selectedValueSexo = ddlSexo.options[ddlSexo.selectedIndex].value;
                            var ddlEstadoCivil = document.getElementById("estadoCivil");
                            var selectedValueEstadoCivil = ddlEstadoCivil.options[ddlEstadoCivil.selectedIndex].value;
                            var msgValidation = "El (los) siguiente(s) campo(s) es(son) requerido(s): ";
                            var msgValidationTipoIdentidad = "\n\nEl campo RUT debe contener solo ";
                            var blnTodoOk = true;

                            if (nomb == "") {
                                msgValidation += "\n * Nombre";
                                blnTodoOk = false;
                            }
                            if (apel == "") {
                                msgValidation += "\n * Apellido";
                                blnTodoOk = false;
                            }
                            if (cedu == "") {
                                msgValidation += "\n * RUT";
                                blnTodoOk = false;
                            }
                            if (!RUTEsGenerico) {
                                info1.value = info1.value.replace(/\./g, "");
                                info1.value = info1.value.replace(/-/g, "");
                                var strDigitoRUT = info1.value.substr(-1).toUpperCase();
                                if (info1.value.length > 9) {
                                    msgValidation += "El campo RUT no puede ser mayor a 9 caracteres. ";
                                    blnTodoOk = false;
                                } else if (info1.value.length < 7) {
                                    msgValidation += "El campo RUT no puede ser menor a 7 caracteres. ";
                                    blnTodoOk = false;

                                } else {
                                    var numbers = /^[-+]?[0-9]+$/;
                                    if (!info1.value.substring(0, info1.value.length - 1).match(numbers)) {
                                        msgValidation += msgValidationTipoIdentidad + "numeros. Solo en el Dígito Verificador puede haber una K.";
                                        blnTodoOk = false;
                                    } else {
                                        var intRUT = info1.value.substring(0, info1.value.length - 1);
                                        var Digito;
                                        var Contador = 2;
                                        var Multiplo;
                                        var Acumulador = 0;
                                        var RutDigito;

                                        while (intRUT != 0) {
                                            var parteentera = (intRUT % 10);
                                            Multiplo = parteentera * Contador;
                                            Acumulador = Acumulador + Multiplo;
                                            intRUT = Math.floor(intRUT / 10);
                                            Contador = Contador + 1;
                                            if (Contador == 8) {
                                                Contador = 2;
                                            }

                                        }
                                        Digito = 11 - (Acumulador % 11);
                                        RutDigito = Digito.toString().trim();
                                        if (Digito == 10) {
                                            RutDigito = "K";
                                        }
                                        if (Digito == 11) {
                                            RutDigito = "0";
                                        }
                                        if (strDigitoRUT == RutDigito) {
                                            info1.value = info1.value.substring(0, info1.value.length - 1) + "-" + strDigitoRUT;

                                        } else {
                                            msgValidation += "Dígito Verificador del RUT no corresponde.";
                                            blnTodoOk = false;
                                        }
                                    }

                                }
                            }
                            if (blnTodoOk) msgValidation = "";

                            if (document.getElementById('correo').validity.patternMismatch) {
                                msgValidation += "\n Formato de correo inválido.";
                                blnTodoOk = false;
                            }
							if (document.getElementById('telefono').validity.patternMismatch) {
                                msgValidation += "\n Formato de telefono inválido. debe contener 9 digitos-";
                                blnTodoOk = false;
                            }
                            if (blnTodoOk) {

                                var customer = ModelService.create('Customer');
                                customer.first_name = nomb.toUpperCase();
                                customer.last_name = apel.toUpperCase();
								customer.info1 = cedu.toUpperCase();
								var valorRut = cedu.replace('-','');
								valorRut = valorRut.replace('.','');
								var cuerpo = valorRut.slice(0,-1);
								customer.customer_id = cuerpo;								
								customer.max_discount_percent = 100;
                                if (notas != ""){
                                    customer.Notes = notas;
									customer.udffield05 = notas;
								}
								if (fec_nacimiento != "")
									customer.udf1_date = fec_nacimiento;
								if(selectedValueSexo)
									customer.udffield03 = selectedValueSexo;
								if (selectedValueEstadoCivil)
									customer.udffield04 = selectedValueEstadoCivil;
								
								
                                var blnnewAdd = false;
                                var blnnewEml = false;
                                var blnnewPhn = false;
                                var tflag = 0;

                                var newAdd = ModelService.create('Address');
                                newAdd.field = document.getElementById('direccion').value;

                                var addType = null;
                                if (newAdd.field != "") {
                                    blnnewAdd = true;
                                    tflag++;
                                    ModelService.get("Addresstype", {
                                        cols: "sid,type_name",
                                        filter: "subsidiary_sid,eq," + o.get().subsidiarysid,
                                        sort: "type_name,ASC"
                                    }).then(function (t) {
                                        addType = t;
                                    });
                                    newAdd.Address_Line_1 = newAdd.field;
                                    if (numero != "")
                                        newAdd.Address_Line_2 = numero;
                                    if (depto != "")
                                        newAdd.Address_Line_3 = depto;
                                    if (comuna != "")
                                        newAdd.Address_Line_4 = comuna;
                                    if (ciudad != "")
                                        newAdd.Address_Line_5 = ciudad;
									if (region != "")
                                        newAdd.Address_Line_6 = region;
									if (cod_postal != "")
                                        newAdd.postal_code = cod_postal;
									
                                    newAdd.Primary_Flag = true;
                                    newAdd.active = true;
                                }

                                var newEml = ModelService.create('Email');
                                newEml.field = document.getElementById('correo').value;

                                var emlType = null;
                                if (newEml.field != "") {
                                    blnnewEml = true;
                                    tflag++;
                                    ModelService.get("Emailtype", {
                                        cols: "sid,email_type",
                                        filter: "sbs_sid,eq," + o.get().subsidiarysid,
                                        sort: "email_type,asc"
                                    }).then(function (t) {
                                        emlType = t;
                                    });
                                    newEml.Email_Address = newEml.field;
                                    newEml.Primary_Flag = true;

                                }

                                var newPhn = ModelService.create('Phone');
                                newPhn.field = document.getElementById('telefono').value;
                                var phnType = null;
                                if (newPhn.field != "") {
                                    blnnewPhn = true;
                                    tflag++;
                                    ModelService.get("Phonetype", {
                                        cols: "sid,phone_type",
                                        filter: "sbs_sid,eq," + o.get().subsidiarysid,
                                        sort: "phone_type,asc"
                                    }).then(function (t) {
                                        phnType = t;
                                    });
                                    if (newPhn.field != "") {
                                        newPhn.Phone_No = newPhn.field;
                                        newPhn.Primary_Flag = true;
                                    }
                                }

                                var nflag = 0;
                                var cust_sid = "";
                                var promise = customer.insert().then(function (data) {
                                        cust_sid = customer.sid;
                                        if (blnnewAdd) {
                                            newAdd.Address_Type_SID = PrismUtilities.responseParser(addType)[0].sid;
                                            customer.addAddress(newAdd);
                                            nflag = 1;
                                        }
                                        if (blnnewPhn) {
											//comentado codigo original
                                            newPhn.Phone_Type_SID = PrismUtilities.responseParser(phnType)[0].sid;
                                            if (nflag == 0) {
                                                customer.addPhone(newPhn);
                                                nflag = 2;
                                            }
                                        }
                                        if (blnnewEml) {
                                            newEml.Email_type_SID = PrismUtilities.responseParser(emlType)[0].sid;
                                            if (nflag == 0) {
                                                customer.addEmail(newEml);
                                                nflag = 3;
                                            }
                                        }
                                    },
                                    function () {
                                        NotificationService.addAlert("No se pudo crear el cliente", '1185');
                                    });
                                promise.then(function () {

                                    if (tflag > 1) {
                                        ModelService.get('Customer', {
                                            sid: cust_sid
                                        }).then(function (data) {
                                            var newCust = data[0];
                                            if (blnnewPhn && (nflag != 2)) {
                                                newCust.addPhone(newPhn);
                                                nflag = 2;
                                            } else {
                                                if (blnnewEml && (nflag != 3)) {
                                                    newCust.addEmail(newEml);
                                                    nflag = 3;
                                                } 
                                            }
                                        });
                                        if (tflag > 2) {
                                            ModelService.get('Customer', {
                                                sid: cust_sid
                                            }).then(function (data) {
                                                var newCust = data[0];
                                                if (blnnewEml && (nflag != 3)) {
                                                    newCust.addEmail(newEml);
                                                    nflag = 3;
                                                }
                                            });
                                        }
                                    }
                                    $scope.buildQuery($event);
                                    document.getElementById('nombre1').value = "";
                                    document.getElementById('apellido').value = "";
									document.getElementById('correo').value = "";
									document.getElementById('telefono').value = "";
									document.getElementById('notas').value = "";
                                    document.getElementById('direccion').value = "";
                                    document.getElementById('comuna').value = "";
									document.getElementById('ciudad').value = "";
									document.getElementById('region').value = "";
                                    document.getElementById('numero').value = "";
                                    document.getElementById('depto').value = "";
									document.getElementById('cod_postal').value = "";
									document.getElementById('fec_nacimiento').value = "";
									document.getElementById('dir_autocomplete').value = "";
                                    ddlSexo.selectedIndex = 0;
                                    ddlEstadoCivil.selectedIndex = 0;
									
									
                                });

                                formDialog.closeForm('ValidarClienteForm');
                                deferred.resolve();


                            } else {
                                NotificationService.addAlert(msgValidation, '1185');
                            }

                        }
                    });
            });
        }
        else
        {
            NotificationService.addAlert("El (los) siguiente(s) campo(s) es(son) requerido(s): " + camposRequeridos, '1185');
        }

    };
	
	
	 
}]);