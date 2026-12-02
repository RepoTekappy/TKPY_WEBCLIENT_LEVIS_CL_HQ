var EmployeeHandler = ['$rootScope', 'ModelEvent', 'ModelService', 'Toast', '$state', "$http", "$uibModal", "DocumentPersistedData", 
    function (scope, ModelEvent, ModelService, Toast, $state, $http, $uibModal, DocumentPersistedData, ) {

        var handlerOnBeforeSave = function ($q, employee) {
            var d = $q.defer();
			var sid = employee.sid;
			var rut = employee.emplno1;
			if(rut == "" || rut == "-" || rut == undefined){
				Toast.Error(
							"Prism",
							"El campo RUT es obligatorio",
							3000,
							false);
				d.reject();
			}else{	
				
				var getEmployee = $http({
					method:'GET',
					url:'/api/common/employeelist?filter=(emplno1,eq,%22'+rut+'%22)&cols=firstname,lastname,username,emplno1,locked,rowversion,sid'
				});
				getEmployee.then(function(response){
					var empleadoDB = response.data.data[0];
					if(empleadoDB == undefined){
						d.resolve();
					}else{
						var sidDB = empleadoDB.sid;
						var usernameDB = empleadoDB.username;
						if(sid == sidDB){
							d.resolve();
						}else{
							Toast.Error(
							"Prism",
							"El rut Ingresado "+rut+" se encuentra registrado para el usuario "+usernameDB,
							3000,
							false);
							d.reject();
						}		
					}		
				}, function(){
					Toast.Error(
							"Prism",
							"Ocurrio un error al validar RUT",
							3000,
							false);
					d.reject();
					
				});
			}	
            return d.promise;
        };


        var handlerOnBeforeInsert = function ($q, employee) {
            var d = $q.defer();
			var sid = employee.sid;
			var rut = employee.emplno1;
			if(rut == "" || rut == "-" || rut == undefined){
				Toast.Error(
							"Prism",
							"El campo RUT es obligatorio",
							3000,
							false);
				d.reject();
			}else{	
				
				var getEmployee = $http({
					method:'GET',
					url:'/api/common/employeelist?filter=(emplno1,eq,%22'+rut+'%22)&cols=firstname,lastname,username,emplno1,locked,rowversion,sid'
				});
				getEmployee.then(function(response){
					var empleadoDB = response.data.data[0];
					if(empleadoDB == undefined){
						d.resolve();
					}else{
						var sidDB = empleadoDB.sid;
						var usernameDB = empleadoDB.username;
						if(sid == sidDB){
							d.resolve();
						}else{
							Toast.Error(
							"Prism",
							"El rut Ingresado "+rut+" se encuentra registrado para el usuario "+usernameDB,
							3000,
							false);
							d.reject();
						}		
					}		
				}, function(){
					Toast.Error(
							"Prism",
							"Ocurrio un error al validar RUT",
							3000,
							false);
					d.reject();
					
				});
			}	
            return d.promise;
        };


        ModelEvent.addListener('employee', 'onBeforeSave', handlerOnBeforeSave);
		ModelEvent.addListener('employee', 'onBeforeInsert', handlerOnBeforeInsert);

    }];

ConfigurationManager.addHandler(EmployeeHandler);


function validaRutEmpleado(rut)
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

function procesaRutEmpleado(objeto)
{ 
	var msg_error = "Por Favor Ingrese un rut válido";
	var rut = document.getElementById(objeto.id).value;
	rut = rut.replaceAll(".","");
	rut = rut.replaceAll("-","");
	rut = rut.replaceAll(" ","");
	if(rut.length <= 1){
		document.getElementById(objeto.id).placeholder=rut;
		document.getElementById(objeto.id).value = "";
		document.getElementById("errorrut").innerHTML = msg_error;
	}else{	
		rut = rut.substring( 0, rut.length-1 )+"-"+rut.substring(rut.length-1, rut.length);
		if(validaRutEmpleado(rut)){
			document.getElementById(objeto.id).value = rut.toUpperCase();
			document.getElementById("errorrut").innerHTML = "";
		}else{
			document.getElementById(objeto.id).placeholder=rut;
			document.getElementById(objeto.id).value = "";
			document.getElementById("errorrut").innerHTML = msg_error;
		}	
	}	
	
}