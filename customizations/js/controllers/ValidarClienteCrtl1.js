/*
This directive allows us to pass a function in on an enter key to do what we want.
 */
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
						console.log(customers);
						$scope.customers = customers;
						if (customers.length > 0) {
							$scope.buildQuery($event);
						} else 
						{
							document.getElementById('inputSearch').disabled = true;
							//$scope.form.searchFilter.disable = true;
							formDialog.setDocumentId(strDocumentIdClient);
							formDialog.openForm('ValidarClienteForm');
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
			var filter = 'info1,eq,' + strDocumentIdClient;
			ModelService.get('Customer', {
					filter: filter
				})
				.then(function (customers) {
					console.log(customers);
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
						document.getElementById('nombre1').focus();
					}
				});

			deferred.resolve();
		}
    };

    $scope.GuardarCliente = function ($event) {

        //VALIDO TODOS LOS CMAPOS REQUERIDOS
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
                            var notas = document.getElementById('notas').value;
                            var ddlSexo = document.getElementById("sexo");
                            var selectedValueSexo = ddlSexo.options[ddlSexo.selectedIndex].value;
                            var ddlTipoCliente = document.getElementById("tipoCliente");
                            var selectedValueTipoCliente = ddlTipoCliente.options[ddlTipoCliente.selectedIndex].value;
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
                                if (notas != "")
                                    customer.Notes = notas;
                                var blnnewAdd = false;
                                var blnnewEml = false;
                                var blnnewPhn = false;
                                var blnnewPhnO = false;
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
                                    var comuna = document.getElementById('comuna').value;
                                    var ciudad = document.getElementById('ciudad').value;
                                    if (comuna != "")
                                        newAdd.Address_Line_2 = comuna;
                                    if (ciudad != "")
                                        newAdd.Address_Line_3 = ciudad;
                                    if (selectedValueSexo != "")
                                        newAdd.Address_Line_4 = selectedValueSexo;
                                    if (selectedValueTipoCliente != "")
                                        newAdd.Address_Line_5 = selectedValueTipoCliente;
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
                                var newPhnO = ModelService.create('Phone');
                                newPhnO.field = document.getElementById('telefonoO').value;
                                var phnType = null;
                                if ((newPhn.field != "") || (newPhnO.field != "")) {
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
                                    if (newPhnO.field != "") {
                                        blnnewPhnO = true;
                                        tflag++;
                                        newPhnO.Phone_No = newPhnO.field;
                                    }
                                }

                                var nflag = 0;
                                var cust_sid = "";
                                var promise = customer.insert().then(function (data) {
                                        console.log(customer.sid);
                                        cust_sid = customer.sid;
                                        if (blnnewAdd) {
                                            newAdd.Address_Type_SID = PrismUtilities.responseParser(addType)[0].sid;
                                            customer.addAddress(newAdd);
                                            nflag = 1;
                                        }
                                        if (blnnewPhn) {
											//comentado codigo original
                                            //newPhn.Phone_Type_SID = PrismUtilities.responseParser(phnType)[0].sid;
											newPhn.Phone_Type_SID = '570766163000156526'; // identificador del telefono movil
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
                                        if (blnnewPhnO) {
                                            newPhnO.Phone_Type_SID = PrismUtilities.responseParser(phnType)[1].sid;
                                            if (nflag == 0) {
                                                customer.addPhone(newPhnO);
                                                nflag = 4;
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
                                                } else {
                                                    if (blnnewPhnO) {
                                                        newCust.addPhone(newPhnO);
                                                        nflag = 4;
                                                    }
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
                                                } else {
                                                    if (blnnewPhnO) {
                                                        newCust.addPhone(newPhnO);
                                                        nflag = 4;
                                                    }
                                                }
                                            });
                                        }
                                        if (tflag == 4) {
                                            ModelService.get('Customer', {
                                                sid: cust_sid
                                            }).then(function (data) {
                                                var newCust = data[0];
                                                newCust.addPhone(newPhnO);
                                                nflag = 4;
                                            });
                                        }
                                    }
                                    $scope.buildQuery($event);
                                    document.getElementById('nombre1').value = "";
                                    document.getElementById('apellido').value = "";
                                    document.getElementById('direccion').value = "";
                                    document.getElementById('ciudad').value = "";
                                    document.getElementById('comuna').value = "";
                                    document.getElementById('correo').value = "";
                                    document.getElementById('telefono').value = "";
                                    document.getElementById('telefonoO').value = "";
                                    document.getElementById('notas').value = "";
                                    ddlSexo.selectedIndex = 0;
                                    ddlTipoCliente.selectedIndex = 0;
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