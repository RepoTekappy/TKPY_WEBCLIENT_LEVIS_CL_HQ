var PosFlagControlListener = ['ModelEvent','$http','prismSessionInfo','PosFlagControlMain','ModelService', 
	function(ModelEvent,$http,prismSessionInfo,PosFlagControlMain,ModelService) {

	
	//*****************************
	//ANTES DE GUARDAR EL DOCUMENTO
	//*****************************
	var handlerBeforeSaveDocument= function($q, documento){
        var d = $q.defer();	
		if(documento.pos_flag1!=undefined){
			sessionStorage.setItem('PFCONTROL_POSFGLAG1', documento.pos_flag1);	
		};

		d.resolve();
		return d.promise;
	};

	//******************
	//ANTES DE INSERTAR
	//******************
	var handlerBeforeInsert= function($q, documento){
		var d = $q.defer();	
		PosFlagControlMain.beforerInsertDocument().then(function(){
			documentSid = sessionStorage.getItem("VYV_UltDoc");


			if("" != documentSid && documentSid != undefined && documentSid != null){
				ModelService.get('Document', { sid: documentSid,cols:'sid,row_version,document_number,fiscal_document_number' })
			   .then(function(invoiceDoc){
				   var thisDocument= invoiceDoc[0];
				    if(thisDocument.fiscal_document_number != "" && thisDocument.fiscal_document_number != undefined && thisDocument.fiscal_document_number != null){
						thisDocument.document_number = thisDocument.fiscal_document_number;
						thisDocument.save().then(function(data){
							sessionStorage.setItem("VYV_UltDoc","");
							d.resolve();
						});
					}else{	
						d.resolve();
				    }
				   
			   },function(){deferred.reject('Error actualizando la informaci\u00F3n del documento');});
			}else {
				 sessionStorage.setItem("VYV_UltDoc","");
				 d.resolve();
			}	 
		}).catch(function(err){
			console.log(err);
			d.reject();
		});
		return d.promise;
	};


	ModelEvent.addListener('document', 'onBeforeSave', handlerBeforeSaveDocument);
	ModelEvent.addListener('document', 'onBeforeInsert', handlerBeforeInsert);
	

 }];
 
 ConfigurationManager.addHandler(PosFlagControlListener);