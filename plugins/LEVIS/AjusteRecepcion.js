var AjusteRecepcion = ['ModelEvent', 'ModelService', 'ModelService2','NotificationService', 'Toast', '$state','$http',
    function (ModelEvent, ModelService, ModelService2,NotificationService, Toast, $state,$http) {
		var var_arpis_asn = sessionStorage.getItem("ARPIS_ASN");
		var var_obj_arpis_asn = "";
	
		if(var_arpis_asn  != ""){
				var_obj_arpis_asn = JSON.parse(var_arpis_asn);	
		}
		
        var handlerBefore = function ($q, item) {
            var d = $q.defer();
            console.log('item Begin Save 1');
			var select = document.getElementById("amReasonSid");
			var valorSeleccionado = select.value;
			if( valorSeleccionado == "string:Dif Recepción cargo a CD" ){
				var asn_referencia = document.getElementById("asn_referencia");
				valor_asn_referencia = asn_referencia.value.trim();
				if(valor_asn_referencia == ""){
					NotificationService.addAlert('Debe ingresar el ASN de referencia', '1185');
				}else{	
				}		
			}
			if( valorSeleccionado == "string:Dif Recepción cargo a Tienda"){
				var asn_referencia = document.getElementById("asn_referencia");
				valor_asn_referencia = asn_referencia.value.trim();
				if(valor_asn_referencia == ""){
					NotificationService.addAlert('Debe ingresar el ASN de referencia', '1185');
				}else{	
				}		
			}	
			if( valorSeleccionado == "string:Manual" ){
				console.log("manual");
			}
			if( valorSeleccionado == "string:Uniforme" ){
				console.log("uniforme");
			}	
			
			d.resolve();
            return d.promise;
        };

       


        var handlerAfter = function ($q, item) {
            var d = $q.defer();
            console.log('item Begin Save 2');
			var select = document.getElementById("amReasonSid");
			var valorSeleccionado = select.value;
			if( valorSeleccionado == "string:Dif Recepción cargo a Tienda" ){
				var asn_referencia = document.getElementById("asn_referencia");
				valor_asn_referencia = asn_referencia.value.trim();
				if(valor_asn_referencia == ""){
					eliminarItemASN(item.adjsid,item.sid);
				}else{
					if(existeItemASN(var_obj_arpis_asn,item)){
						modificaCantItemASN(item.adjsid,item.sid,0, false);
					}else{
						eliminarItemASN(item.adjsid,item.sid);
						NotificationService.addAlert('El articulo '+item.alu+' no existe en el ASN '+var_obj_arpis_asn.asnno, '1185');
					}
				}		
			}
			if( valorSeleccionado == "string:Dif Recepción cargo a CD"){
				var asn_referencia = document.getElementById("asn_referencia");
				valor_asn_referencia = asn_referencia.value.trim();
				if(valor_asn_referencia == ""){
					eliminarItemASN(item.adjsid,item.sid);
				}else{
					modificaCantItemASN(item.adjsid,item.sid,0, false);
				}
			}	
			if( valorSeleccionado == "string:Manual" ){
				console.log("manual");
			}
			if( valorSeleccionado == "string:Uniforme" ){
				console.log("uniforme");
			}	
			
			d.resolve();
            return d.promise;
        };

        var handlerBeforeSave = function ($q, item) {
           var d = $q.defer();
            console.log('item Begin Save 3');
			var select = document.getElementById("amReasonSid");
			var valorSeleccionado = select.value;
			if( valorSeleccionado == "string:Dif Recepción cargo a Tienda" ){
				var asn_referencia = document.getElementById("asn_referencia");
				valor_asn_referencia = asn_referencia.value.trim();
				if(faltanteMayorItemASN(var_obj_arpis_asn,item)){
					setTimeout(function() {modificaCantItemASN(item.adjsid,item.sid,0,false);
								}, 1000);
					NotificationService.addAlert('No puede ingresar una cantidad faltante mayor que la enviada en el ASN ', '1185');

				}else{

				}
					
			}
			if( valorSeleccionado == "string:Dif Recepción cargo a CD"){
				
			}	
			if( valorSeleccionado == "string:Manual" ){
				console.log("manual");
			}
			if( valorSeleccionado == "string:Uniforme" ){
				console.log("uniforme");
			}	
			
			d.resolve();
            return d.promise;
        };
		
		function existeItemASN(objasn,item){
			var existe = "N";
			objasn.recvitem.forEach(function(elemento) {
				console.log(elemento.alu);
				console.log(item.alu);
				  if(elemento.alu == item.alu){
					existe = "S";  
				  }	  
			});
			
			if(existe == "S"){
				return true;
			}else{
				return false;
			}		
			
		}	
		
		function faltanteMayorItemASN(objasn,item){
			var existe = "N";
			objasn.recvitem.forEach(function(elemento) {
				console.log(elemento.origqty);
				console.log(item.adjvalue);
				  if(elemento.origqty < item.adjvalue){
					existe = "S";  
				  }	  
			});
			
			if(existe == "S"){
				return true;
			}else{
				return false;
			}		
		}

        ModelEvent.addListener('AdjItem', 'onBeforeInsert', handlerBefore);
        ModelEvent.addListener('AdjItem', 'onAfterInsert', handlerAfter);
        ModelEvent.addListener('AdjItem', 'onBeforeSave', handlerBeforeSave);

    }
];

ConfigurationManager.addHandler(AjusteRecepcion);

		
function cambioASN(){
	eliminarTodosItemsASN();
	var asn_referencia = document.getElementById("asn_referencia");
	valor_asn_referencia = asn_referencia.value.trim();
	
	$.ajax({
	  url: "/api/backoffice/receiving?cols=*,recvterm,recvterm.termtype,recvitem,recvitem.*&filter=asnno,eq,"+valor_asn_referencia,
	  method: "GET",
	  headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
	  success: function(response) {
		  var data = response.data[0];
		// Procesar la respuesta del servidor
		if(data == undefined){
			 sessionStorage.setItem("ARPIS_ASN", "");
			 alert('El ASN '+valor_asn_referencia+' no se encuentra registrado.');
			 document.getElementById("asn_referencia").value = "";
		}else{	
			sessionStorage.setItem("ARPIS_ASN", JSON.stringify(data));
		}
	  },
	  error: function(xhr, status, error) {
		// Manejar errores
		console.log("Error: " + error);
	  }
	});

			
}	


function eliminarTodosItemsASN(){
	
	var url = window.location.href;
	var parametros = url.split("/");
	var ultimoParametro = parametros[parametros.length - 1];
	console.log(ultimoParametro);
	
	$.ajax({
	  url: "/api/backoffice/adjustment/"+ultimoParametro+"/adjitem?cols=*",
	  method: "GET",
	  headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
	  success: function(response) {
			response.data.forEach(function(elemento) {
				  eliminarItemASN(ultimoParametro,elemento.sid);
				  setTimeout(function() {console.log("Han pasado 500 milisegundos");
					}, 500);
			});
							
			window.location.reload();				
	  },
	  error: function(xhr, status, error) {
		// Manejar errores
		console.log("Error: " + error);
	  }
	});
}



function eliminarItemASN(sid,siditem){
	
	$.ajax({
	  url: "/api/backoffice/adjustment/"+sid+"/adjitem/"+siditem,
	  method: "DELETE",
	  headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
	  success: function(response) {
		 	console.log(response);
	  },
	  error: function(xhr, status, error) {
		// Manejar errores
	  }
	});
}

function modificaCantItemASN(sid,siditem,cant,reload){

	$.ajax({
	  url: "/api/backoffice/adjustment/"+sid+"/adjitem/"+siditem+"?cols=*",
	  method: "GET",
	  headers: { "accept": "application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
	  success: function(response) {
			var data = response.data[0];
			var payload = {"data":[{"rowversion":data.rowversion,"adjvalue":cant}]};
			$.ajax({
			  url: "/api/backoffice/adjustment/"+sid+"/adjitem/"+siditem,
			  method: "PUT",
			  data: JSON.stringify(payload),
			  contentType: "application/json",
			  headers: { "accept": "application/json,  version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")  },
			  success: function(response) {
					if(reload){
						window.location.reload();	
					}	
			  },
			  error: function(xhr, status, error) {
				if(reload){
						window.location.reload();	
					}
			  }
			});
	  },
	  error: function(xhr, status, error) {
		// Manejar errores
		console.log("Error: " + error);
	  }
	});
	

	
}

function inicializarASN(){
	var var_arpis_asn = sessionStorage.getItem("ARPIS_ASN");
	
	if(var_arpis_asn  != ""){
			var var_obj_arpis_asn = JSON.parse(var_arpis_asn);
			document.getElementById("asn_referencia").value = var_obj_arpis_asn.asnno;
	}	
}


window.addEventListener('load', function() {
	var url = window.location.href;
	if (url.includes("/adjmemo/")) {
		 setTimeout(function() {inicializarASN();
					}, 1000);
		
	}
});