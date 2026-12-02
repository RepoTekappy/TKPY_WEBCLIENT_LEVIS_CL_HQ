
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

function inicializarAutoCompleteDirecciones() {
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
