<?php 
require_once("Rest.php");
class Api extends Rest 
{  
	private $_conn = NULL;  
	private $_connCMS = NULL;  
	private $_metodo;  
	private $_argumentos; 
	
	public function __construct()
	{  
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: *");
		header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
		header("Allow: GET, POST, PUT, DELETE");
		parent::__construct();  
		//$this->conectarDBOracle();  
		//$this->conectarDBOracleCms("127.0.0.1"); 
	} 
	private function conectarDBOracle() { 
		$db ="(DESCRIPTION=
					(ADDRESS=
					  (PROTOCOL=TCP)
					  (HOST=127.0.0.1)
					  (PORT=1521)
					)
					(CONNECT_DATA=
					  (SERVER=dedicated)
					  (SERVICE_NAME=RPROODS)
					)
				  )";
		$usuario_db = "RPS";
		$pwd_db = "s3ku01a";
		try
		{	
			$_conn = oci_connect($usuario_db, $pwd_db, $db, 'AL32UTF8');
			if ($_conn) 
			{    
				return $_conn;
			}
		}
		catch (PDOException $e) 
		{  
			var_dump(PDOException);
			echo 'Falló la conexión: ' . $e->getMessage();  
		}  
	}
	private function conectarDBOracleCms($ip) { 
		$db ="(DESCRIPTION=
					(ADDRESS=
					  (PROTOCOL=TCP)
					  (HOST=$ip)
					  (PORT=1521)
					)
					(CONNECT_DATA=
					  (SERVER=dedicated)
					  (SERVICE_NAME=RPROODS)
					)
				  )";
		$usuario_db = "RPS";
		$pwd_db = "s3ku01a";
		try
		{	
			$_conn = oci_connect($usuario_db, $pwd_db, $db, 'AL32UTF8');
			if ($_conn) 
			{    
				return $_conn;
			}
		}
		catch (PDOException $e) 
		{  
			var_dump(PDOException);
			echo 'Falló la conexión: ' . $e->getMessage();  
		}  
	}
	
	private function conectarDBOracleIP($ip) { 
		$db ="(DESCRIPTION=
					(ADDRESS=
					  (PROTOCOL=TCP)
					  (HOST=$ip)
					  (PORT=1521)
					)
					(CONNECT_DATA=
					  (SERVER=dedicated)
					  (SERVICE_NAME=RPROODS)
					)
				  )";
		$usuario_db = "RPS";
		$pwd_db = "s3ku01a";
		try
		{	
			$_conn = oci_connect($usuario_db, $pwd_db, $db, 'AL32UTF8');
			if ($_conn) 
			{    
				return $_conn;
			}
		}
		catch (PDOException $e) 
		{  
			var_dump(PDOException);
			echo 'Falló la conexión: ' . $e->getMessage();  
		}  
	}
	
	private function devolverError($id) 
	{  
		$errores = array
		(  
			array('estado' => "error", "msg" => "petición no encontrada"),  
			array('estado' => "error", "msg" => "petición no aceptada"),  
			array('estado' => "error", "msg" => "petición sin contenido"),
			array('estado' => "error", "msg" => "Coordenadas no coinciden"),
			array('estado' => "error", "msg" => "Documento no fue encontrado"),
			array('estado' => "error", "msg" => "No se puede volver a inyectar un documento que ya se encuentra en Prism"),
			array('estado' => "error", "msg" => "El documento no posee items activos"),
			array('estado' => "error", "msg" => "El funcionario no posee saldo disponible para aplicar este descuento"),
			array('estado' => "error", "msg" => "Error al buscar documento"),
			array('estado' => "error", "msg" => "El cupón que esta intentando ingresar ya fue utilizado con anterioridad, no puede ser utilizado en esta transacción."),
			array('estado' => "error", "msg" => "El cupón que esta intentando ingresar no se encuentra registrado, por favor verifique el código ingresado.")
		);  
		return $errores[$id];  
	}
	public function procesarLLamada() 
	{  
		if (isset($_REQUEST['url'])) 
		{  
			//si por ejemplo pasamos explode('/','////controller///method////args///') el resultado es un array con elem vacios;
			//Array ( [0] => [1] => [2] => [3] => [4] => controller [5] => [6] => [7] => method [8] => [9] => [10] => [11] => args [12] => [13] => [14] => )
			$url = explode('/', trim($_REQUEST['url'])); 
			//con array_filter() filtramos elementos de un array pasando función callback, que es opcional.
			//si no le pasamos función callback, los elementos false o vacios del array serán borrados 
			//por lo tanto la entre la anterior función (explode) y esta eliminamos los '/' sobrantes de la URL
			$url = array_filter($url);  
			$this->_metodo = strtolower(array_shift($url));  
			$this->_argumentos = $url;  
			$func = $this->_metodo; 
			
			if ((int) method_exists($this, $func) > 0) 
			{  
				if (count($this->_argumentos) > 0) 
				{  
					call_user_func_array(array($this, $this->_metodo), $this->_argumentos);  
				} 
				else 
				{//si no lo llamamos sin argumentos, al metodo del controlador  
					call_user_func(array($this, $this->_metodo));  
				}  
			}  
			else 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(0)), 404);  
			}
		} {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(0)), 404); 
		}		
		 
	}
	
	private function escribe_log($archivo,$texto){ 
	 $ddf = fopen("Logs/".date("Ymd")."_".$archivo.'.log','a'); 
	 fwrite($ddf,"[".date("r")."] $texto\r\n"); 
	 fclose($ddf); 
	} 
	
	private function convertirJson($data) 
	{  
		return json_encode($data);  
	} 
	private function getCoordenadas() 
	{  	
		if ($_SERVER['REQUEST_METHOD'] != "POST") 
		{  
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
		}else{
			if (isset($_REQUEST['json'])) 
			{
				$dia_de_la_semana = date('N');
				
				
				$json =$_REQUEST['json'];
				$tienda =$_REQUEST['tienda'];
				$opcion =$_REQUEST['opcion'];
				$where = null;
				$array =json_decode($json, true);
				$contador = 0;
				foreach($array as $key => $val) {
					/*Para evitar que un usuario que no sepa la logica d elas coordenada obtenga una foto de la tarjeta se aplica el siguiente criterio
					en la primera coordena se le solicita al usuario que transforme en numero el dia de la semana donde 1 representa el lunes y 7 representa el domingo
					entonces si en la tarjeta impresa la coordenada es 20 y el dia es Lunes el usuario debera ingresar como primera coordena el 21
					el algoritomo de valicacion restara el dia de la semana para poder compararlo con el de la coordenada que se encuentra en la BBDD
					*/
					$contador = $contador + 1;
					if($contador == 1){
						$val = $val - $dia_de_la_semana;
					}	
					
					$where = $where."t.$key = $val AND ";
				}
				$where = substr($where,0,-4);
				
				$where = $where." AND t.ACTIVO = 'S'";
				$where = $where." AND p.ID_TARJETA = t.ID_TARJETA";
				$where = $where." AND (p.TIENDA = '$tienda' or p.TIENDA = '0')";
				$where = $where." AND p.ID_ACCION = '$opcion'";
				$where = $where." AND p.ACTIVO = 'S'";
				$where = $where." AND p.ID_ACCION = a.ID_ACCION";
				$where = $where." AND a.ACTIVO = 'S'";
				$where = $where." AND p.ID_USUARIO = u.ID_USUARIO";
				$where = $where." AND u.ACTIVO = 'S'";

				
				$conn = $this->conectarDBOracle();
				try {
					$stid = oci_parse($conn, "	SELECT count(*) estado, 
									CASE WHEN count(*) > 0 THEN 'Coordenadas correctas' 
									ELSE 'Error en coordenadas' 
									END msg 
									FROM REPORTUSER.TC_TARJETA t, REPORTUSER.TC_PERMISO p,REPORTUSER.TC_ACCION a,REPORTUSER.TC_USUARIO u
									WHERE ".$where);
									
					$r = oci_execute($stid);
					if (!$r) {
						$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}
					$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
					if($nrows  > 0)
					{
					   $this->mostrarRespuesta($this->convertirJson($res), 200); 
					}
					else
					{
						$this->mostrarRespuesta($this->convertirJson($this->devolverError(3)), 200); 		
					}
					
				} catch (Exception $e) {
					
				}	
							
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}		
		}		
	}  	
	
	
	private function getDirTiendas() 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select controller_no store_no ,controller_name nombre,address direccion
										from RPS.controller
										where address is not null ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   $this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(3)), 200); 		
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	private function obtieneRowversion($tabla,$sid) 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select  row_version as ROWVERSION
										from $tabla
										where sid = $sid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$obj_json = json_decode($this->convertirJson($res), true);
				$obj_json2 = $obj_json[0];
				$row_version = $obj_json2["ROWVERSION"];
			   return $row_version ; 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function getCabVenta() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	SELECT FOLIO,to_char(FECHA,'yyyy-mm-dd')||'T09:00:00.000-04:00' FECHA,PAYMENT,DOCUMENTO
											FROM REPORTUSER.HIST_VENTAS_V1
											WHERE FOLIO = '$numdocumento' 
											AND ROWNUM = 1 ");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
				   $stid2 = oci_parse($conn, "	SELECT 'S' EXISTE
												FROM RPS.DOCUMENT 
												WHERE TRACKING_NO = '$numdocumento' 
												AND ROWNUM = 1 ");
				   
				   $r2 = oci_execute($stid2);
					if (!$r2) {
						$e = oci_error($stid2);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}
					$nrows2 = oci_fetch_all($stid2, $res2, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				    
					if($nrows2  > 0)
					{
						$this->mostrarRespuesta($this->convertirJson($this->devolverError(5)), 200); 	
					}
					else
					{
						$this->mostrarRespuesta($this->convertirJson($res), 200); 
					}
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(4)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	}

	
	
	private function getDetVenta() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	SELECT V.FOLIO,V.SKU,V.ITEMPRICE,V.IVA,I.SID,V.QTY
											FROM REPORTUSER.HIST_VENTAS_V1 V, RPS.INVN_SBS_ITEM I
											WHERE V.FOLIO = '$numdocumento' 
											AND I.ALU = V.SKU
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	private function ipTienda($store_sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select controller_name nombre,address direccion
										from RPS.controller
										where address is not null 
										and STORE_SID = '$store_sid' ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function getCierraVentaOld() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				$store_sid = $_REQUEST['store_sid'];
				$json_tienda = $this->ipTienda($store_sid);

				if($json_tienda != ""){
					$obj_json = json_decode($json_tienda, true);
					$obj_json2 = $obj_json[0];
					$ip = $obj_json2["DIRECCION"];
				}else{
					$ip = "127.0.0.1";
				}		
				
				$conn = $this->conectarDBOracleCms($ip);
				$stid = oci_parse($conn, "	UPDATE RPS.DOCUMENT
											SET STATUS = 4,
												DOC_NO = FISCAL_DOC_NO,
												TRACKING_NO = FISCAL_DOC_NO,
												INVC_POST_DATE = CREATED_DATETIME,
												MODIFIED_DATETIME = CURRENT_TIMESTAMP+ (24/3600) ,
												TENDER_TYPE = 0
											WHERE FISCAL_DOC_NO = '$numdocumento' 
											AND STATUS = 3
											AND ORIGIN_APPLICATION = 'HISTORICO'
											");
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
						$stid = oci_parse($conn, "	UPDATE RPS.DOCUMENT_ITEM
													SET DIP_PRICE = PRICE,
														DIP_TAX_AMT = TAX_AMT
													WHERE DOC_SID IN (SELECT SID FROM RPS.DOCUMENT
																	WHERE FISCAL_DOC_NO = '$numdocumento' 
																	AND STATUS = 4
																	AND ORIGIN_APPLICATION = 'HISTORICO')
											    ");

						$r = oci_execute($stid);
					
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
						}else {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 
						}
					}	
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	
	
	
	private function getDescuentoFuncCloudPromo() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$objetoJson =json_decode($stringJson, true);
					$mensaje_cupon = $objetoJson['mensaje_cupon'];
					$cupon = $objetoJson['cupon'];
					
					$url = "https://IP/api/coupons/$cupon/employee/validate";
					
					$curl = curl_init();

					curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_CUSTOMREQUEST => "POST",
					CURLOPT_POSTFIELDS => json_encode($mensaje_cupon, true),
					CURLOPT_HTTPHEADER => [
					"Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIzIiwic2VsZWN0ZWRSb2xlIjoiMiIsInNlbGVjdGVkUm9sZU5hbWUiOiJyb2xfYWRtaW5pc3RyYWRvciJ9.6niAeyChyX8YkYq9UCAOQTBN4H4u6zQp0xVIfOQ7uac",
					"Content-Type: application/json",
					"token: Bearer eyJhbGciOiJIUzI1NiJ9.eyJqdGkiOiJhcnBpc0pXVCIsInN1YiI6ImY4NGQyMzc2ZTM5MzIwZTQzMGU0OTIwYmNlMDM0MjVjIiwiYXV0aG9yaXRpZXMiOiJST0xfVVNFUiIsImlhdCI6MTY4NDYxNTU4NywiZXhwIjoxNjg0NzAxOTg3fQ.BnvItndYZS-HMzcvG1f4b0Mc92T6LX65A5F1XKUUFno"
					],
					]);

					$response = curl_exec($curl);
					$err = curl_error($curl);

					curl_close($curl);

					if ($err) {
					  $this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
					} else {
					  $this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 
					}
				}else{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				}		
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
		}	
	} 
	
	
	private function getConsumeCloudPromo() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$objetoJson =json_decode($stringJson, true);
					$mensaje_cupon = $objetoJson['mensaje_cupon'];
					$cupon = $objetoJson['cupon'];
					
					$url = "https://IP/api/coupons/$cupon/employee/complete";
					
					$curl = curl_init();

					curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_CUSTOMREQUEST => "PATCH",
					CURLOPT_POSTFIELDS => json_encode($mensaje_cupon, true),
					CURLOPT_HTTPHEADER => [
					"Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIzIiwic2VsZWN0ZWRSb2xlIjoiMiIsInNlbGVjdGVkUm9sZU5hbWUiOiJyb2xfYWRtaW5pc3RyYWRvciJ9.6niAeyChyX8YkYq9UCAOQTBN4H4u6zQp0xVIfOQ7uac",
					"Content-Type: application/json",
					"token: Bearer eyJhbGciOiJIUzI1NiJ9.eyJqdGkiOiJhcnBpc0pXVCIsInN1YiI6ImY4NGQyMzc2ZTM5MzIwZTQzMGU0OTIwYmNlMDM0MjVjIiwiYXV0aG9yaXRpZXMiOiJST0xfVVNFUiIsImlhdCI6MTY4NDYxNTU4NywiZXhwIjoxNjg0NzAxOTg3fQ.BnvItndYZS-HMzcvG1f4b0Mc92T6LX65A5F1XKUUFno"
					],
					]);

					$response = curl_exec($curl);
					$err = curl_error($curl);

					curl_close($curl);

					if ($err) {
					  $this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
					} else {
					  $this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 
					}
				}else{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				}		
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
		}	
	} 
	
	private function getReversaCloudPromo() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$objetoJson =json_decode($stringJson, true);
					$mensaje_cupon = $objetoJson['mensaje_cupon'];
					$cupon = $objetoJson['cupon'];
					
					$url = "https://IP/api/coupons/$cupon/employee/reverse";
					
					$curl = curl_init();

					curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_CUSTOMREQUEST => "PATCH",
					CURLOPT_POSTFIELDS => json_encode($mensaje_cupon, true),
					CURLOPT_HTTPHEADER => [
					"Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIzIiwic2VsZWN0ZWRSb2xlIjoiMiIsInNlbGVjdGVkUm9sZU5hbWUiOiJyb2xfYWRtaW5pc3RyYWRvciJ9.6niAeyChyX8YkYq9UCAOQTBN4H4u6zQp0xVIfOQ7uac",
					"Content-Type: application/json",
					"token: Bearer eyJhbGciOiJIUzI1NiJ9.eyJqdGkiOiJhcnBpc0pXVCIsInN1YiI6ImY4NGQyMzc2ZTM5MzIwZTQzMGU0OTIwYmNlMDM0MjVjIiwiYXV0aG9yaXRpZXMiOiJST0xfVVNFUiIsImlhdCI6MTY4NDYxNTU4NywiZXhwIjoxNjg0NzAxOTg3fQ.BnvItndYZS-HMzcvG1f4b0Mc92T6LX65A5F1XKUUFno"
					],
					]);

					$response = curl_exec($curl);
					$err = curl_error($curl);

					curl_close($curl);

					if ($err) {
					  $this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
					} else {
					  $this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 
					}
				}else{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				}		
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
		}	
	} 
	
	private function getDisponibleDctoFuncionario() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				$monto =$_REQUEST['monto'];
				
				$conn = $this->conectarDBOracleCms('192.168.171.26');
				$stid = oci_parse($conn, "	SELECT DISPONIBLE
											FROM REPORTUSER.TKPY_DCTO_FUNCIONARIO df
											WHERE df.ID_FUNCIONARIO = '$numdocumento' 
											AND df.ACTIVO = 'S' 
											AND TO_NUMBER(df.DISPONIBLE) >= $monto
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(7)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	private function getAplicaDctoFuncionario() 
	{  	

			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				$monto =$_REQUEST['monto'];
				$tipo_documento =$_REQUEST['tipo_documento'];
				$sid =$_REQUEST['sid'];

				$conn = $this->conectarDBOracleCms('192.168.171.26');
				$stid = oci_parse($conn, "	UPDATE REPORTUSER.TKPY_DCTO_FUNCIONARIO
											SET DISPONIBLE = DISPONIBLE - $monto,
												FECHA_ULT_MODIFICACION = sysdate
											WHERE ID_FUNCIONARIO = '$numdocumento' 
											AND ACTIVO = 'S'
											");
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
						$stid = oci_parse($conn, "	INSERT INTO  REPORTUSER.TKPY_DCTO_CUENTA_CORRIENTE
													(FECHA,TIPO_MOVIMIENTO,TIPO_DOCUMENTO,ID_DOCUMENTO,MONTO,ID_FUNCIONARIO)
													VALUES
													(SYSDATE,'EGRESO','$tipo_documento','$sid',$monto,'$numdocumento')
											    ");

						$r = oci_execute($stid);
					
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
						}else {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 
						}
					}	
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		
	} 
	
	private function getAplicaDevFuncionario() 
	{  	

			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				$monto =$_REQUEST['monto'];
				$tipo_documento =$_REQUEST['tipo_documento'];
				$sid =$_REQUEST['sid'];

				$conn = $this->conectarDBOracleCms('192.168.171.26');
				$stid = oci_parse($conn, "	UPDATE REPORTUSER.TKPY_DCTO_FUNCIONARIO
											SET DISPONIBLE = DISPONIBLE - $monto,
												FECHA_ULT_MODIFICACION = sysdate
											WHERE ID_FUNCIONARIO = '$numdocumento' 
											AND ACTIVO = 'S'
											");
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
						$stid = oci_parse($conn, "	INSERT INTO  REPORTUSER.TKPY_DCTO_CUENTA_CORRIENTE
													(FECHA,TIPO_MOVIMIENTO,TIPO_DOCUMENTO,ID_DOCUMENTO,MONTO,ID_FUNCIONARIO)
													VALUES
													(SYSDATE,'DEVOLUCION','$tipo_documento','$sid',$monto,'$numdocumento')
											    ");

						$r = oci_execute($stid);
					
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
						}else {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 
						}
					}	
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		
	} 
	
	
	private function getMovimientosEmpleado() 
	{  	
		try {
			if (isset($_REQUEST['rut'])) 
			{
				$rut =$_REQUEST['rut'];
				$fechadesde =$_REQUEST['fechadesde'];
				$fechahasta =$_REQUEST['fechahasta'];
				
				$conn = $this->conectarDBOracleCms('192.168.171.26');
				$stid = oci_parse($conn, "	SELECT TO_CHAR(df_cc.FECHA,'yyyy-mm-dd') fecha, d.store_name,df_cc.TIPO_MOVIMIENTO, df_cc.TIPO_DOCUMENTO,d.tracking_no,df_cc.MONTO
											FROM REPORTUSER.TKPY_DCTO_CUENTA_CORRIENTE df_cc, RPS.DOCUMENT d
											WHERE df_cc.ID_FUNCIONARIO = '$rut' 
											AND d.sid = df_cc.ID_DOCUMENTO
											AND df_cc.FECHA >= to_date('$fechadesde','yyyy-mm-dd')
											AND df_cc.FECHA <= to_date('$fechahasta','yyyy-mm-dd')
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(7)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}			
	} 
	
	
	
	
	private function getDatosDctoFuncionario() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				
				$conn = $this->conectarDBOracleCms('192.168.171.26');
				$stid = oci_parse($conn, "	SELECT NOMBRE,CUPO, DISPONIBLE
											FROM REPORTUSER.TKPY_DCTO_FUNCIONARIO df
											WHERE df.ID_FUNCIONARIO = '$numdocumento' 
											AND df.ACTIVO = 'S' 
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(7)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	
	private function getDocumentoReferencia() 
	{  	
		try {
			if (isset($_REQUEST['sid'])) 
			{
				$sid =$_REQUEST['sid'];
				
				$conn = $this->conectarDBOracleCms('192.168.171.26');
				$stid = oci_parse($conn, "	SELECT d.STORE_NO STORE_NO, nvl(S.PHONE2,'N') PHONE2, s.STORE_NAME
								FROM RPS.DOCUMENT d, RPS.STORE s
								WHERE d.SID = '$sid'
								AND s.store_no = d.store_no
											");
				
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200);
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(8)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	}
	
	
	private function tokenBBDD($sbs_no = null, $store_no = null) 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();

			if ($sbs_no !== null && $store_no !== null) {
				$stid = oci_parse($conn, "	select TOKEN
											from REPORTUSER.TKPY_RS_TOKEN_TIENDA
											where SBS_NO = :sbs_no
											and STORE_NO = :store_no
											and ACTIVO = 'S'
											and FECHA_TOKEN >= sysdate - 16/24");
				oci_bind_by_name($stid, ':sbs_no', $sbs_no);
				oci_bind_by_name($stid, ':store_no', $store_no);
			} else {
				// Compatibilidad con las llamadas antiguas que todavía usan el token global.
				$stid = oci_parse($conn, "	select valor TOKEN
											from REPORTUSER.TKPY_RS_PARAMETROS
											where TIPO = 'TOKEN'
											and ACTIVO = 'S'
											and FECHA >= sysdate - 16/24");
			}
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function guardarTokenTienda($sbs_no, $store_no, $endpoint, $token)
	{
		$conn = $this->conectarDBOracle();
		$stid = oci_parse($conn, "
			MERGE INTO REPORTUSER.TKPY_RS_TOKEN_TIENDA dst
			USING (SELECT :sbs_no SBS_NO, :store_no STORE_NO FROM dual) src
			ON (dst.SBS_NO = src.SBS_NO AND dst.STORE_NO = src.STORE_NO)
			WHEN MATCHED THEN UPDATE SET
				dst.ENDPOINT = :endpoint,
				dst.TOKEN = :token,
				dst.FECHA_TOKEN = SYSDATE,
				dst.ACTIVO = 'S',
				dst.FECHA_MODIFICACION = SYSDATE
			WHEN NOT MATCHED THEN INSERT
				(SBS_NO, STORE_NO, ENDPOINT, TOKEN, FECHA_TOKEN, ACTIVO, FECHA_CREACION, FECHA_MODIFICACION)
			VALUES
				(:sbs_no, :store_no, :endpoint, :token, SYSDATE, 'S', SYSDATE, SYSDATE)");
		oci_bind_by_name($stid, ':sbs_no', $sbs_no);
		oci_bind_by_name($stid, ':store_no', $store_no);
		oci_bind_by_name($stid, ':endpoint', $endpoint);
		oci_bind_by_name($stid, ':token', $token);
		if (!oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
			$e = oci_error($stid);
			throw new Exception('No fue posible guardar el token de tienda: '.$e['message']);
		}
	}
	
	private function obtenerToken($ip, $sbs_no = null, $store_no = null) 
	{  	
		try {	
			$json_token = $this->tokenBBDD($sbs_no, $store_no);
			if($json_token == "" || ($json_token && json_decode($json_token, true)[0]["TOKEN"] == null)){
				if ($sbs_no === null || $store_no === null) {
					$conn = $this->conectarDBOracleCms($ip);
					$stid = oci_parse($conn, "DELETE FROM REPORTUSER.TKPY_RS_PARAMETROS WHERE TIPO = 'TOKEN'");
					oci_execute($stid);
				}
				
			
				$url = 'http://'.$ip.'/v1/rest/auth';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				if ($err || !preg_match('/^Auth-Nonce:\s*(.+)$/mi', $header, $matches)) {
					curl_close($curl);
					throw new Exception($err ?: 'Prism no retornó Auth-Nonce para '.$ip);
				}
				$AuthNonce = trim($matches[1]);

				$AuthNonceNumerico = intval($AuthNonce,10);
				$AuthNonceResponse =(intval($AuthNonceNumerico/13,10)%99999)*17;

				curl_close($curl);
				


				$url = 'http://'.$ip.'/v1/rest/auth?usr=sysadmin&pwd=sysadmin';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Nonce: $AuthNonce",
						"Auth-Nonce-Response: $AuthNonceResponse",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				if ($err || !preg_match('/^Auth-Session:\s*(.+)$/mi', $header, $matches)) {
					curl_close($curl);
					throw new Exception($err ?: 'Prism no retornó Auth-Session para '.$ip);
				}
				$AuthSession = trim($matches[1]);
				curl_close($curl);				

				if ($sbs_no !== null && $store_no !== null) {
					$this->guardarTokenTienda($sbs_no, $store_no, $ip, $AuthSession);
				} else {
					$conn = $this->conectarDBOracleCms($ip);
					$stid = oci_parse($conn, "INSERT INTO REPORTUSER.TKPY_RS_PARAMETROS (TIPO,VALOR,FECHA,ACTIVO) VALUES ('TOKEN',:token,SYSDATE,'S')");
					oci_bind_by_name($stid, ':token', $AuthSession);
					oci_execute($stid);
				}
				
				$url = 'http://'.$ip.'/v1/rest/sit?ws=webclient';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Session: $AuthSession",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
								
				curl_close($curl);				

				
				
				return $AuthSession;
			}else{
				$obj_json = json_decode($json_token, true);
				$obj_json2 = $obj_json[0];
				$token = $obj_json2["TOKEN"];
				return $token;
			}	
		} catch (Exception $e) {
				
		}				
	}
	
	private function obtieneSid() 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select  RPS.GetSid SID
										from DUAL
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$obj_json = json_decode($this->convertirJson($res), true);
				$obj_json2 = $obj_json[0];
				$sid = $obj_json2["SID"];
			   return $sid ; 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosBase($idVendedor) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	SELECT
									  decode('$idVendedor','DEFAULT',NVL((select valor from reportuser.TKPY_RS_PARAMETROS where tipo = 'USER_DEFAULT' and activo = 'S'),'SYSADMIN'),'$idVendedor') created_by
									  , d.controller_sid controller_sid
									  ,'AUTOATENCION' origin_application
									  ,1 ROW_VERSION
									  ,0 STATUS
									  ,1 USE_VAT
									  ,d.sbs_no SBS_NO
									  ,d.store_no STORE_NO
									  ,d.subsidiary_sid SUBSIDIARY_SID
									  ,d.store_sid STORE_SID
									  ,SYSDATE CREATED_DATETIME
									FROM rps.document d
									WHERE  rownum = 1
									AND D.STORE_NO = nvl((select valor from reportuser.TKPY_RS_PARAMETROS where tipo = 'STORE_DEFAULT' and activo = 'S'),D.STORE_NO)
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtieneDatosVendedor($user_name) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select e.user_name ID_VENDEDOR
										, Upper(e.full_name) NOMBRE 
										from rps.employee e
										where LOWER(e.user_name) = LOWER('$user_name')
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function redondeaPrecio($sid,$item,$ip,$rownumber,$precio) 
	{  	

		try {
				$token = $this->obtenerToken($ip); 

				$mensaje = '[{"manual_disc_value": '.$precio.', "manual_disc_type": 0}]';

				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/item/'.$item.'?filter=row_version,eq,'.$rownumber;
				
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "PUT",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);
				var_dump($url);
				var_dump($mensaje);
				var_dump($response);
				if ($err) {
					return "$err";					
				} else {
					return "OK";
				}

		} catch (Exception $e) {
			return "$e";	
		}				
	}
	
	private function getVentaDetalle($sid,$ip) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select di.sid token
											,di.sid id_empresa_producto
											,di.alu sku
											,di.scan_upc ean
											,di.description2 descripcion_corta 
											,di.description1 descripcion_larga
											,di.orig_price valor_unitario
											,di.orig_price valor_unitario
											,NVL(di.item_size,'&nbsp;') talla
											,NVL(di.attribute,'&nbsp;')  color
											,null temporada
											,disc_perc porc_descuento
											,Round(orig_price * di.qty,0) precio_full
											,Round(price * di.qty,0) precio_final
											,to_char(di.created_datetime,'dd/mm/yyyy HH24:mi:ss') fecha
											,di.qty cantidad
											,row_version row_version
											from rps.document_item di
											where di.doc_sid = $sid
											order by di.created_datetime desc
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$recalcular = "N";
					foreach ($res as $col) {
						$precio = intval($col["PRECIO_FINAL_EXTENDIDO_CON_IMP"]);
						$resto = $precio % 10;
						if($resto > 0 ){
							$precio_redondeado = $precio - $resto ;
							if($this->redondeaPrecio($sid,$col["TOKEN"],$ip,$col["ROW_VERSION"],$precio_redondeado) == "OK"){
								$recalcular = "S";
							}			
						}	
					}

					if($recalcular == "N"){
						return $this->convertirJson($res);
					}else{
						return $this->getVentaDetalle($sid,$ip);
					}		
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	private function getVenta($sid,$ip) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select d.sid id_venta
											,d.store_sid id_tienda 
											,c.sid id_cliente
											,Trim(NVL(c.first_name,'Cliente Autoatencion')||' '||NVL(c.last_name,''))  nombre_cliente
											,nvl((select SUM(di.qty) from rps.document_item di where di.doc_sid = d.sid),0) total_productos
											,nvl((select sum(orig_price * qty) from rps.document_item di where di.doc_sid = d.sid),0) total_sin_descuento
											,nvl((select sum(dip_disc_amt) from rps.document_item di where di.doc_sid = d.sid),0) total_descuento
											,nvl(d.transaction_total_amt,0) monto
											,nvl(d.sale_total_tax_amt,0) iva
											,nvl(d.transaction_total_amt,0) - nvl(d.sale_total_tax_amt,0) neto
											,null es_reserva
											,c.info1 rut
											,Trim(NVL(c.first_name,'Cliente Autoatencion')||' '||NVL(c.last_name,''))  nombre
											,d.bt_email correo
											,d.eft_invc_no id_pago
											,d.employee1_sid id_vendedor
											,d.employee1_full_name  nombre_vendedor
											,'#ITEMS#' items
											from rps.document d, RPS.customer c,rps.employee e
											where d.sid = $sid
											and d.origin_application = 'AUTOATENCION'
											and c.sid(+) = d.bt_id
											and e.sid(+) = d.employee1_sid
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$json_cabecera = $this->convertirJson($res);
					$json_items = $this->getVentaDetalle($sid,$ip); 
					$json_cabecera_final = str_replace("#ITEMS#",$json_items,$json_cabecera);
					
					return $json_cabecera_final;
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	
	private function getCrearVenta() 
	{  	

		try {
			$this->escribe_log("CrearVenta", "************** getCrearVenta  ****************" );

			$ip =$_REQUEST['ip'];
			$id_vendedor =$_REQUEST['id_vendedor'];
			$this->escribe_log("CrearVenta", $ip);
			$this->escribe_log("CrearVenta", $id_vendedor);

			$token = $this->obtenerToken($ip); 
			$this->escribe_log("CrearVenta", $token);

			$sid = $this->obtieneSid(); 
			$this->escribe_log("CrearVenta", $sid );

			$json_base = $this->obtieneDatosBase($id_vendedor); 
			
			$this->escribe_log("CrearVenta", $json_base );

			$obj_json = json_decode($json_base, true);
			$obj_json2 = $obj_json[0];

			
			$created_by = $obj_json2["CREATED_BY"];
			$origin_application = $obj_json2["ORIGIN_APPLICATION"];
			$sbs_no = $obj_json2["SBS_NO"];
			$store_no = $obj_json2["STORE_NO"];
			$subsidiary_sid = $obj_json2["SUBSIDIARY_SID"];
			$store_sid = $obj_json2["STORE_SID"];

			$mensaje = '[{"sid": "'.$sid.'",
						"created_by": "'.$created_by.'",
						"origin_application": "'.$origin_application.'",
						"subsidiary_uid":"'.$subsidiary_sid.'",
						"store_uid":"'.$store_sid.'",
						"original_store_uid":"'.$store_sid.'",
						"pos_flag1": "39 BOLETA ELECT",
						"status": 3,
						"comment2": "AUTOATENCION"
						}]';
			
			
			$url = 'http://'.$ip.'/v1/rest/document';
		
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			
			$this->escribe_log("CrearVenta", $response );

			curl_close($curl);
			
			
			/*Actualizar datos de vendedor*/
			$json_base = $this->obtieneDatosVendedor($created_by); 
			$obj_json = json_decode($json_base, true);
			$obj_json2 = $obj_json[0];
			$user_name = $obj_json2["ID_VENDEDOR"];
			$full_name = $obj_json2["NOMBRE"];
			
			$query_update = "	update RPS.document T
										set (employee1_login_name, employee1_full_name,employee1_sid,cashier_login_name,cashier_full_name,cashier_sid) 
										= (select e.user_name, Upper(cust.first_name ||' '||cust.last_name),e.sid,e.user_name, Upper(cust.first_name ||' '||cust.last_name),e.sid
											from rps.employee e,rps.CUSTOMER cust
											where LOWER(e.user_name) = LOWER('$created_by')
											and cust.sid = e.cust_sid
											)
										where T.SID = $sid
									";

			$this->escribe_log("CrearVenta", $query_update );
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, $query_update);
	
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}else {
				$json_base = $this->getVenta($sid,$ip); 
				$json_base = strtolower($json_base);
				$json_base = str_replace('"[]"','[]',$json_base);
				$json_base = str_replace('"[','[',$json_base);
				$json_base = strtolower(str_replace(']"',']',$json_base));
				$this->escribe_log("CrearVenta", $json_base );
				

				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
				}
			}

			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function existeProducto($sku,$sid) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select i.sid invn_sbs_item_sid 
												   ,d.store_sid fulfill_store_sid
												   ,d.sbs_no fulfill_store_sbs_no
												  ,d.store_no fulfill_store_no
											from rps.invn_sbs_item i, rps.document d
											where d.sid = $sid
											and (UPPER(i.alu) = UPPER('$sku') or to_char(i.upc) = '$sku')
											
										 ");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					
					return $this->convertirJson($res);
				}
				else
				{
					return "N";		
				}		

		} catch (Exception $e) {
			return "N";
		}				
	}
	
	
	private function getAddProducto() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$sku =$_REQUEST['sku'];
			$ip =$_REQUEST['ip'];
			
			$this->escribe_log("BuscaProducto",$sid);
			$this->escribe_log("BuscaProducto",$sku);
			$this->escribe_log("BuscaProducto",$ip);
			
			$existe_producto = $this->existeProducto($sku,$sid); 

			if ($existe_producto == "N") {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No existe el producto o no tiene stock")), 200); 
			} else {
				$this->escribe_log("BuscaProducto","voy a obtener token");
				$token = $this->obtenerToken($ip); 
				$this->escribe_log("BuscaProducto","el token es $token");
				
				$obj_json = json_decode($existe_producto, true);
				$obj_json2 = $obj_json[0];

												  
				$invn_sbs_item_sid = $obj_json2["INVN_SBS_ITEM_SID"];
				$fulfill_store_sid = $obj_json2["FULFILL_STORE_SID"];
				$fulfill_store_sbs_no = $obj_json2["FULFILL_STORE_SBS_NO"];
				$fulfill_store_no = $obj_json2["FULFILL_STORE_NO"];


				$mensaje = '[{"origin_application": "AUTOATENCION",
							"invn_sbs_item_sid": "'.$invn_sbs_item_sid.'",
							"fulfill_store_sid": "'.$fulfill_store_sid.'",
							"document_sid":"'.$sid.'",
							"fulfill_store_sbs_no":"'.$fulfill_store_sbs_no.'",
							"fulfill_store_no":"'.$fulfill_store_no.'",
							"quantity": 1,
							"item_type": 1
							}]';
				
				$this->escribe_log("BuscaProducto","mensaje $mensaje");
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/item';
				$this->escribe_log("BuscaProducto","url $url");
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);
				$this->escribe_log("BuscaProducto","response $response");	
				
				$this->escribe_log("BuscaProducto","voy a buscar la venta");	
				$json_base = $this->getVenta($sid,$ip); 
				$this->escribe_log("BuscaProducto","respuesta venta $json_base");
				$json_base = str_replace('"[]"','[]',$json_base);
				$json_base = str_replace('"[','[',$json_base);
				$json_base = strtolower(str_replace(']"',']',$json_base));
				

				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
				}

				
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getAddProductoQty() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$sku =$_REQUEST['sku'];
			$ip =$_REQUEST['ip'];
			$qty =$_REQUEST['qty'];
			
			$this->escribe_log("BuscaProducto",$sid);
			$this->escribe_log("BuscaProducto",$sku);
			$this->escribe_log("BuscaProducto",$ip);
			$this->escribe_log("BuscaProducto",$qty);
			
			$existe_producto = $this->existeProducto($sku,$sid); 

			if ($existe_producto == "N") {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No existe el producto o no tiene stock")), 200); 
			} else {
				$token = $this->obtenerToken($ip); 
				
				$obj_json = json_decode($existe_producto, true);
				$obj_json2 = $obj_json[0];

												  
				$invn_sbs_item_sid = $obj_json2["INVN_SBS_ITEM_SID"];
				$fulfill_store_sid = $obj_json2["FULFILL_STORE_SID"];
				$fulfill_store_sbs_no = $obj_json2["FULFILL_STORE_SBS_NO"];
				$fulfill_store_no = $obj_json2["FULFILL_STORE_NO"];


				$mensaje = '[{"origin_application": "AUTOATENCION",
							"invn_sbs_item_sid": "'.$invn_sbs_item_sid.'",
							"fulfill_store_sid": "'.$fulfill_store_sid.'",
							"document_sid":"'.$sid.'",
							"fulfill_store_sbs_no":"'.$fulfill_store_sbs_no.'",
							"fulfill_store_no":"'.$fulfill_store_no.'",
							"quantity": '.$qty.',
							"item_type": 1
							}]';
				
				
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/item';
				
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);

				$json_base = $this->getVenta($sid,$ip); 
				$json_base = str_replace('"[]"','[]',$json_base);
				$json_base = str_replace('"[','[',$json_base);
				$json_base = strtolower(str_replace(']"',']',$json_base));
				

				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
				}

				
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getBorrarProducto() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			
			$token = $this->obtenerToken($ip); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/item/'.$sid;
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "DELETE",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			

			$json_base = $this->getVenta($docsid,$ip); 
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));
			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getBorrarProductoTodos() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			
			$token = $this->obtenerToken($ip); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/item/';
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "DELETE",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			

			$json_base = $this->getVenta($docsid,$ip); 
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));
			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getModificarCantidadProducto() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			$cantidad =$_REQUEST['cantidad'];
			
			$mensaje = '[{
							"quantity": '.$cantidad.'
							}]';
							
			
			$token = $this->obtenerToken($ip); 
			$row_version = $this->obtieneRowversion("RPS.DOCUMENT_ITEM",$sid); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/item/'.$sid.'?filter=row_version,eq,'.$row_version;
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "PUT",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			
			

			
			$json_base = $this->getVenta($docsid,$ip); 
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));
			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function obtieneTED($xml_b64) 
	{  	
		try {

			$xml = base64_decode($xml_b64);
			$pos_ini = strpos($xml, "<TED version=\"1.0\">");
			$pos_fin = strpos($xml, "</TED>");
			$ted = substr($xml,$pos_ini, $pos_fin - $pos_ini);
			
			return str_replace("<TED version=\"1.0\">","<TED>",$ted."</TED>");
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosCabVentaDTE($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select c.info1 RUT_CLIENTE
											  , TRIM(c.first_name ||' '||c.last_name) NOMBRE_CLIENTE
											  , d.employee1_login_name ID_USUARIO
											  , d.transaction_total_amt MONTO
											  , d.store_no NUMERO_TIENDA
										from rps.document d,rps.customer c
										where d.sid = $sid
										and c.sid(+) = d.bt_cuid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosDetVentaDTE($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select i.alu SKU
											, description1 NOMBRE
											, description1 DESCRIPCION
											, i.qty CANTIDAD
											, i.price PRECIO_UNITARIO
											, i.qty * i.price PRECIO_TOTAL
										from rps.document d, rps.document_item i
										where d.sid = $sid
										and i.doc_sid = d.sid
										order by i.item_pos asc
									  ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosTiendaDTE($num_tienda) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select s.fiscal_code RUT_EMPRESA
											  ,replace(replace(replace(REPLACE(s.address1,'º',''),'ñ','n'),'Ñ','N'),'''','') DIRECION_DTE
											  ,s.udf2_string  GIRO_DTE
											  ,'2008-03-24'  FECHA_RESOLUCION
											  ,s.udf1_string  RAZON_SOCIAL
											  ,s.udf4_string  COD_SII_SUCURSAL
											  ,replace(replace(replace(REPLACE(s.address2,'º',''),'ñ','n'),'Ñ','N'),'''','') COMUNA
											  ,replace(replace(replace(REPLACE(s.address3,'º',''),'ñ','n'),'Ñ','N'),'''','') ciudad
										from rps.store s
										where s.store_no = $num_tienda
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	
	private function emitirDTE($tipo_dte,$rut_cliente,$nombre_cliente,$id_usuario, $monto,$json_datos_tienda,$json_productos)
	{	
		if($tipo_dte!="" && $monto !="" && $json_datos_tienda !=""){
			$urldte = "http://localhost:81/WSFactLocal/DteLocal.asmx?WSDL";
			
			$this->escribe_log("CierraVenta", $urldte);
			$this->escribe_log("CierraVenta", $json_productos);
			$this->escribe_log("CierraVenta", "Recuperando datos de tienda");
			
			$obj_json = json_decode($json_datos_tienda, true);
			$result	 = $obj_json[0];
			$this->escribe_log("CierraVenta", $json_datos_tienda);
				
			$rut_empresa = $result["RUT_EMPRESA"];
			$direcion_dte = $result["DIRECION_DTE"];
			$giro_dte = $result["GIRO_DTE"];
			$fecha_resolucion = $result["FECHA_RESOLUCION"];
			$razon_social = $result["RAZON_SOCIAL"];
			$cod_sii_sucursal = $result["COD_SII_SUCURSAL"];
			$comuna = $result["COMUNA"];
			$ciudad =  $result["CIUDAD"];
			$porc_iva = 19;
			$date = date("d/m/Y"); 
			$boleta = "";
			$mensaje_error  = "";
			$mensaje_boleta = "";
			$detalleProd = "";
			$detalleProdDte = "";
			$emaildte="";
				
			$monto_total = round($monto);
			$cont = 1;

					$result_json = json_decode($json_productos, true);
					foreach ($result_json as $k => $producto) {

						$sku = $producto["SKU"];
						$nombre = $producto["NOMBRE"];
						$descripcion = $producto["DESCRIPCION"];
						$cantidad = $producto["CANTIDAD"];
						$precio_unitario = $producto["PRECIO_UNITARIO"];
						$precio_total = $producto["PRECIO_TOTAL"];
						
						$detalleProdDte = $detalleProdDte."<Detalle>
										<NroLinDet>$cont</NroLinDet>
										<CdgItem>
											<TpoCodigo>ALU</TpoCodigo>
											<VlrCodigo>$sku</VlrCodigo>
										</CdgItem>
										<NmbItem>$nombre</NmbItem>
										<DscItem>$descripcion</DscItem>
										<QtyItem>$cantidad</QtyItem>
										<UnmdItem>Un.</UnmdItem>
										<PrcItem>$precio_unitario</PrcItem>
										<MontoItem>$precio_total</MontoItem>
									</Detalle>";
									
									$cont = $cont  + 1;
					}
					
					if($rut_cliente == ""){
						$rut_cliente = "66666666-6";
						$nombre_cliente = "CLIENTE AUTOATENCION";
					};	
					
					$client = new SoapClient(trim($urldte));
					$resultdte = $client->Solicitar_Folio(array('RutEmpresa' => str_replace("-","",$rut_empresa) ,'TipoDocto' => $tipo_dte));
					$status_dte = $resultdte->Solicitar_FolioResult->Estatus;
					if($status_dte  == "0"){
						$boleta = $resultdte->Solicitar_FolioResult->Folio;

						$sysdatetime = date("YmdHis", time());
						$timestamp = date("Y-m-d")."T".date("H:i:s");
						$fecha_emision = date("Y-m-d");
						$rut_receptor = $rut_cliente;
						$nombre_receptor = $nombre_cliente;
						$direcion_receptor = "";
						$comuna_receptor = "";
						$ciudad_receptor = "";
						
						$monto_neto = round($monto_total / (1 + ($porc_iva/100) ));
						$monto_exento = 0;
						$monto_iva = round($monto_total - $monto_neto) ;
						$idcabecera = "R".$rut_empresa."T".$tipo_dte."F".$boleta;
						$vendedor = $id_usuario;
						$direcion_dte = $direcion_dte;// substr($direcion_dte,0,70);
						$giro_dte = $giro_dte; //substr($giro_dte,0,80);	
						$mto_email = "";
						if($emaildte != ""){
							$mto_email = "<Referencia>
											<NroLinRef>2</NroLinRef>
											<CodRef>MTO</CodRef>
											<RazonRef>$emaildte</RazonRef>
											<CodVndor ></CodVndor>
											<CodCaja ></CodCaja>
										</Referencia>";
						}
										
						$plantillaDTEBoleta = "<EnvioBOLETA version=\"1.0\"  xmlns=\"http://www.sii.cl/SiiDte\" xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\" xsi:schemaLocation = \"http://www.sii.cl/SiiDte EnvioBOLETA_v11.xsd\">
												<SetDTE ID = \"ENVBOL-$sysdatetime\">
													<Caratula version = \"1.0\">
														<RutEmisor>$rut_empresa</RutEmisor>
														<RutEnvia>$rut_empresa</RutEnvia>
														<RutReceptor>$rut_receptor</RutReceptor>
														<FchResol>$fecha_resolucion</FchResol>
														<NroResol>1</NroResol>
														<TmstFirmaEnv>$timestamp</TmstFirmaEnv>
														<SubTotDTE>
															<TpoDTE>$tipo_dte</TpoDTE>
															<NroDTE>$boleta</NroDTE>
														</SubTotDTE>
													</Caratula>
													<DTE version = \"1.0\">
														<Documento ID = \"$idcabecera\">
															<Encabezado>
																<IdDoc>
																	<TipoDTE>$tipo_dte</TipoDTE>
																	<Folio>$boleta</Folio>
																	<FchEmis>$fecha_emision</FchEmis>
																	<IndServicio>1</IndServicio>
																	<FchVenc>$fecha_emision</FchVenc>
																</IdDoc>
																<Emisor>
																	<RUTEmisor>$rut_empresa</RUTEmisor>
																	<RznSocEmisor>$razon_social</RznSocEmisor>
																	<GiroEmisor>$giro_dte</GiroEmisor>
																	<CdgSIISucur>$cod_sii_sucursal</CdgSIISucur>
																	<DirOrigen>$direcion_dte</DirOrigen>
																	<CmnaOrigen>$comuna</CmnaOrigen>
																	<CiudadOrigen>$ciudad</CiudadOrigen>
																</Emisor>
																<Receptor>
																	<RUTRecep>$rut_receptor</RUTRecep>
																	<RznSocRecep>$nombre_receptor</RznSocRecep>
																	<DirRecep>$direcion_receptor</DirRecep>
																	<CmnaRecep>$comuna_receptor</CmnaRecep>
																	<CiudadRecep>$ciudad_receptor</CiudadRecep>
																</Receptor>
																<Totales>
																	<MntNeto>$monto_neto</MntNeto>
																	<MntExe>$monto_exento</MntExe>
																	<IVA>$monto_iva</IVA>
																	<MntTotal>$monto_total</MntTotal>
																</Totales>
															</Encabezado>
															$detalleProdDte
															<Referencia>
																<NroLinRef>1</NroLinRef>
																<CodRef>CAJA</CodRef>
																<RazonRef ></RazonRef>
																<CodVndor>$vendedor</CodVndor>
																<CodCaja>RS</CodCaja>
															</Referencia>
															$mto_email
														</Documento>
													</DTE>
												</SetDTE>
											</EnvioBOLETA>";
															
							$plantillaDTEBoleta = str_replace(
										array('ñ', 'Ñ','Á','É','Í','Ó','Ú','á','é','í','ó','ú','&'),
										array('n', 'N','A','E','I','O','U','a','e','i','o','u','Y'),
										$plantillaDTEBoleta
									);					
							
							$this->escribe_log("CierraVenta", $plantillaDTEBoleta);
							
							$soap_data = array('ArchivoTXT' => $plantillaDTEBoleta,'TipoArchivo' => 'XML');	
							$resultdte2 = $client->Carga_TXTBoleta($soap_data);
							$status_dte2 = $resultdte2->Carga_TXTBoletaResult->Estatus;
							$this->escribe_log("CierraVenta", "llegue al final del DTE ");
							if($status_dte2  != "0"){
									return "ERROR|No se pudo generar la boleta, por favor contactese con el administrador. Codigo error =".$result2->Carga_TXTBoletaResult->Estatus;	
							}else{
								//$env_xml = base64_encode($plantillaDTEBoleta);
								//$resp_pdf = base64_encode($resultdte2->Carga_TXTBoletaResult->PDF);
								$resp_xml = base64_encode($resultdte2->Carga_TXTBoletaResult->XML);
								return "OK|$boleta|$resp_xml";	
							}		
					}else{
						return "ERROR|No se pudo obtener folio para el DTE, por favor contactese con el administrador";	
					}					
			//}else{
			//	$this->escribe_log("CierraVenta", "ERROR|El monto de la boleta debe ser mayor que 0");
			//	return "ERROR|El monto de la boleta debe ser mayor que 0";	
			//}		
		
		}else{
			return "ERROR|No se han ingresado parametros";	
		}//fin el if($tipo_dte!="" && $monto !="")
	}//fin de la funcion
	
	
	
	private function getCierraVenta() 
	{  	
		/*el mensaje debe devolver
		estado --> el ok o error
		imprimir --> flag que imprime boleta debe ser "si"
		data --> base64 con el xml del dte
		*/	
		try {
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			$mensaje =$_REQUEST['mensaje'];

			$this->escribe_log("CierraVenta", "************** getCierraVenta  ****************" );
			$this->escribe_log("CierraVenta", $sid);
			$this->escribe_log("CierraVenta", $ip);
			$this->escribe_log("CierraVenta", $mensaje);
			$imprimir = "si";
			$xml_dte = "";

			$json_data_pago = base64_decode($mensaje);
			$obj_data_pago  = json_decode($json_data_pago, true);
			
			
			$datos_cab_venta = $this->obtieneDatosCabVentaDTE($sid);
			$datos_det_venta = $this->obtieneDatosDetVentaDTE($sid);
			
			$obj_cab_venta = json_decode($datos_cab_venta, true);
			

			$obj_json2 = $obj_cab_venta[0];
			$rut_cliente =  $obj_json2["RUT_CLIENTE"];
			$nombre_cliente =  $obj_json2["NOMBRE_CLIENTE"];
			$id_usuario =  $obj_json2["ID_USUARIO"];
			$monto = $obj_json2["MONTO"];
			$num_tienda = $obj_json2["NUMERO_TIENDA"];
			
			$datos_tienda = $this->obtieneDatosTiendaDTE($num_tienda) ;

			$resp_dte = $this->emitirDTE("39",$rut_cliente,$nombre_cliente,$id_usuario, $monto,$datos_tienda,$datos_det_venta);
			
			$this->escribe_log("CierraVenta", $resp_dte);
			
			$explode_resp = explode("|", $resp_dte);

			if ($explode_resp[0] != "OK") {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $explode_resp[1])), 200); 
			} else {
				$folio = $explode_resp[1];
				$xml_b64 = $explode_resp[2];

				$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"];
				
				$medio_pago = "";
				$rdc_medio_pago = $obj_data_pago["medio_pago"];
				if($rdc_medio_pago == "DB"){
					$medio_pago = "Debito";
				}else{
					$medio_pago = "CreditCard";
				}		

				$mensaje = '[{"origin_application":"AUTOATENCION"
							 ,"taken":'.$monto.'
							 ,"document_sid":"'.$sid.'"
							 ,"creditAuth":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
							 ,"authorization_code":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
							 ,"eftdata0":"'.str_replace(' ', '', $rdc_datos_adquirencia["DATA_TRX"]).'"
							 ,"tender_type":2
							 ,"tender_name":"'.$medio_pago.'"
							 ,"creditType":"'.$medio_pago.'"
							 ,"card_number":"'.str_replace("*","",$rdc_datos_adquirencia["NUM_TARJETA"]).'"
							 ,"card_type_name":"'.$medio_pago.'"}]';
							
				$this->escribe_log("CierraVenta",$mensaje);
				$token = $this->obtenerToken($ip); 
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/tender/?sort=created_datetime,asc';
				$this->escribe_log("CierraVenta",$url);	
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);			
				$this->escribe_log("CierraVenta",$response);	
				
				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$ted = $this->obtieneTED($xml_b64);
					
					$mensaje2 = '[{"tracking_number":"'.$folio.'"
								  ,"fiscal_document_number":"'.$folio.'"
								  ,"udf_clob1":"'.str_replace('"','\"',$ted).'"
								  ,"comment2":"AUTOATENCION"}]';
								
					$this->escribe_log("CierraVenta",$mensaje2);
					$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
					$url2 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
					$this->escribe_log("CierraVenta",$url2);	
					$curl2 = curl_init();

					curl_setopt_array($curl2, [
					CURLOPT_URL => $url2,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_CUSTOMREQUEST => "PUT",
					CURLOPT_POSTFIELDS => $mensaje2,
					CURLOPT_HTTPHEADER => [
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
					],
					]);

					$response2 = curl_exec($curl2);
					$err2 = curl_error($curl2);
					curl_close($curl2);			
					$this->escribe_log("CierraVenta",$response2);
					if ($err2) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err2)), 200); 
					} else {
						$mensaje3 = '[{"status":4}]';
									
						$this->escribe_log("CierraVenta",$mensaje3);
						$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
						$url3 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
						$this->escribe_log("CierraVenta",$url3);	
						$curl3 = curl_init();

						curl_setopt_array($curl3, [
						CURLOPT_URL => $url3,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_ENCODING => "",
						CURLOPT_MAXREDIRS => 10,
						CURLOPT_TIMEOUT => 30,
						CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
						CURLOPT_SSL_VERIFYPEER => false,
						CURLOPT_CUSTOMREQUEST => "PUT",
						CURLOPT_POSTFIELDS => $mensaje3,
						CURLOPT_HTTPHEADER => [
						"Auth-Session: $token",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
						],
						]);

						$response3 = curl_exec($curl3);
						$err3 = curl_error($curl3);
						curl_close($curl3);			
						$this->escribe_log("CierraVenta",$response3);
						if ($err3) {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err3)), 200); 
						}else{
							$sbssid = "743128126000189257";
							$storesid = "601983999000183576";
							$workstationsid = "743752994030529212";
							$printareasid = "30";
							$ipCajaAutoAtencion = "pchiononeo";
							
							$this->escribe_log("CierraVenta","Llamando a printareavalue");
							$url4 = 'http://'.$ipCajaAutoAtencion.':8080/api/common/printareavalue?cols=sid,printareasid,overrideflag&filter=(sbssid,eq,'.$sbssid.')AND(storesid,eq,'.$storesid.')';
							$this->escribe_log("CierraVenta",$url4);	
							$curl4 = curl_init();

							curl_setopt_array($curl4, [
							CURLOPT_URL => $url4,
							CURLOPT_RETURNTRANSFER => true,
							CURLOPT_ENCODING => "",
							CURLOPT_MAXREDIRS => 10,
							CURLOPT_TIMEOUT => 30,
							CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							CURLOPT_SSL_VERIFYPEER => false,
							CURLOPT_CUSTOMREQUEST => "GET",
							CURLOPT_HTTPHEADER => [
							"Auth-Session: $token",
							"Content-Type: application/json; charset=UTF-8",
							"Accept: application/json,version=2"
							],
							]);

							$response4 = curl_exec($curl4);
							$err4 = curl_error($curl4);
							curl_close($curl4);			
							$this->escribe_log("CierraVenta",$response4);
							if ($err4) {
								$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err4)), 200); 
							}else{
								$this->escribe_log("CierraVenta","Llamando a printareavalue");
								$url5 = 'http://'.$ipCajaAutoAtencion.':8080/api/common/printareavalue?cols=*,printertypesetting.*&filter=(printareasid,eq,'.$printareasid.')AND(storesid,eq,'.$storesid.')AND(sbssid,eq,'.$sbssid.')';
								$this->escribe_log("CierraVenta",$url5);	
								$curl5 = curl_init();

								curl_setopt_array($curl5, [
								CURLOPT_URL => $url5,
								CURLOPT_RETURNTRANSFER => true,
								CURLOPT_ENCODING => "",
								CURLOPT_MAXREDIRS => 10,
								CURLOPT_TIMEOUT => 30,
								CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
								CURLOPT_SSL_VERIFYPEER => false,
								CURLOPT_CUSTOMREQUEST => "GET",
								CURLOPT_HTTPHEADER => [
								"Auth-Session: $token",
								"Content-Type: application/json; charset=UTF-8",
								"Accept: application/json,version=2"
								],
								]);

								$response5 = curl_exec($curl5);
								$err5 = curl_error($curl5);
								curl_close($curl5);			
								$this->escribe_log("CierraVenta",$response5);
								if ($err5) {
									$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err5)), 200); 
								}else{
									$obj_printareavalue = json_decode($response5, true);
									
								    $printerSetting = $obj_printareavalue['data'][0]['printertypesetting'][0];
									$printdesignsid = $printerSetting["printdesignsid"];
									$reportgroupsid = $printerSetting["reportgroupsid"];
									$printertypesid = $printerSetting["printertypesid"];
									
									$this->escribe_log("CierraVenta","Llamando a reportgroupitem");
									$url6 = 'http://'.$ipCajaAutoAtencion.':8080/api/common/reportgroupitem?cols=*&filter=groupsid,eq,'.$reportgroupsid;
									$this->escribe_log("CierraVenta",$url6);	
									$curl6 = curl_init();

									curl_setopt_array($curl6, [
									CURLOPT_URL => $url6,
									CURLOPT_RETURNTRANSFER => true,
									CURLOPT_ENCODING => "",
									CURLOPT_MAXREDIRS => 10,
									CURLOPT_TIMEOUT => 30,
									CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
									CURLOPT_SSL_VERIFYPEER => false,
									CURLOPT_CUSTOMREQUEST => "GET",
									CURLOPT_HTTPHEADER => [
									"Auth-Session: $token",
									"Content-Type: application/json; charset=UTF-8",
									"Accept: application/json,version=2"
									],
									]);

									$response6 = curl_exec($curl6);
									$err6 = curl_error($curl6);
									curl_close($curl6);			
									$this->escribe_log("CierraVenta",$response6);
									if ($err56) {
										$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err6)), 200); 
									}else{
										$obj_reportgroupitem = json_decode($response6, true);
										
										foreach ($obj_reportgroupitem['data'] as $item) {
											$designsid = $item['designsid'];
											$designname = $item['designname'];

											$this->escribe_log("CierraVenta","Llamando a printertypeassignment");
											$url7 = 'http://'.$ipCajaAutoAtencion.':8080/api/common/printertypeassignment?cols=*&filter=(printertypesid,eq,'.$printertypesid.')AND(workstationsid,eq,'.$workstationsid.')';
											$this->escribe_log("CierraVenta",$url7);	
											$curl7 = curl_init();

											curl_setopt_array($curl7, [
											CURLOPT_URL => $url7,
											CURLOPT_RETURNTRANSFER => true,
											CURLOPT_ENCODING => "",
											CURLOPT_MAXREDIRS => 10,
											CURLOPT_TIMEOUT => 30,
											CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
											CURLOPT_SSL_VERIFYPEER => false,
											CURLOPT_CUSTOMREQUEST => "GET",
											CURLOPT_HTTPHEADER => [
											"Auth-Session: $token",
											"Content-Type: application/json; charset=UTF-8",
											"Accept: application/json,version=2"
											],
											]);

											$response7 = curl_exec($curl7);
											$err7 = curl_error($curl7);
											curl_close($curl7);			
											$this->escribe_log("CierraVenta",$response7);
											if ($err7) {
												$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err7)), 200); 
											}else{
												$obj_printertypeassignment = json_decode($response7, true);
												
												foreach ($obj_printertypeassignment['data'] as $item2) {
													$printersid = $item2['printersid'];
													$printername = $item2['printername'];
													
													$this->escribe_log("CierraVenta","Llamando a printer");
													$url8 = 'http://'.$ipCajaAutoAtencion.':8080/api/common/printer?cols=*&filter=sid,eq,'.$printersid;
													$this->escribe_log("CierraVenta",$url8);	
													$curl8 = curl_init();

													curl_setopt_array($curl8, [
													CURLOPT_URL => $url8,
													CURLOPT_RETURNTRANSFER => true,
													CURLOPT_ENCODING => "",
													CURLOPT_MAXREDIRS => 10,
													CURLOPT_TIMEOUT => 30,
													CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
													CURLOPT_SSL_VERIFYPEER => false,
													CURLOPT_CUSTOMREQUEST => "GET",
													CURLOPT_HTTPHEADER => [
													"Auth-Session: $token",
													"Content-Type: application/json; charset=UTF-8",
													"Accept: application/json,version=2"
													],
													]);

													$response8 = curl_exec($curl8);
													$err8 = curl_error($curl8);
													curl_close($curl8);			
													$this->escribe_log("CierraVenta",$response8);
													if ($err8) {
														$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err8)), 200); 
													}else{
														$obj_printer = json_decode($response8, true);
														
														foreach ($obj_printer['data'] as $item3) {
															$printersid = $item3['sid'];
															$printername = $item3['printername'];
															
															
															$this->escribe_log("CierraVenta","Llamando a transform");
															$url9 = 'http://'.$ipCajaAutoAtencion.':8080/v1/rest/document/transform/'.$designsid.'?filter=(SID,eq,'.$sid.')&type=print&sort=item.ENHANCED_ITEM_POS,%20desc';
															$this->escribe_log("CierraVenta",$url9);	
															$curl9 = curl_init();

															curl_setopt_array($curl9, [
															CURLOPT_URL => $url9,
															CURLOPT_RETURNTRANSFER => true,
															CURLOPT_ENCODING => "",
															CURLOPT_MAXREDIRS => 10,
															CURLOPT_TIMEOUT => 30,
															CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
															CURLOPT_SSL_VERIFYPEER => false,
															CURLOPT_CUSTOMREQUEST => "GET",
															CURLOPT_HTTPHEADER => [
															"Auth-Session: $token",
															"Content-Type: application/json; charset=UTF-8",
															"Accept: application/json,version=2"
															],
															]);

															$response9 = curl_exec($curl9);
															$err9 = curl_error($curl9);
															curl_close($curl9);			
															$this->escribe_log("CierraVenta",$response9);
															if ($err9) {
																$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err9)), 200); 
															}else{
																$obj_transform = json_decode($response9, true);
																$obj_transform2 = $obj_transform[0];
																$payload = $obj_transform2["payload"];
																$payload_con_escapes = str_replace('\\', '\\\\', $payload);
																$pictureindexfilename = $obj_transform2["pictureindexfilename"];
																
																$date = new DateTime("now", new DateTimeZone("UTC"));
																$formatted = $date->format("Y-m-d\TH:i:s.v\Z");
																
																$mensaje5 = '[{"date":"'.$formatted.'","jobtype":"FastReports","payload":"'.$payload_con_escapes.'","title":"Your Former Document","copies":1,"collate":true}]';
																$this->escribe_log("CierraVenta","Generando JOB de Impresion");
																$this->escribe_log("CierraVenta",$mensaje5);
																$url10 = 'http://'.$ipCajaAutoAtencion.':8080/v1/rest/printer/'.$printersid.'/job';
																$this->escribe_log("CierraVenta",$url10);	
																$curl10 = curl_init();

																curl_setopt_array($curl10, [
																CURLOPT_URL => $url10,
																CURLOPT_RETURNTRANSFER => true,
																CURLOPT_ENCODING => "",
																CURLOPT_MAXREDIRS => 10,
																CURLOPT_TIMEOUT => 30,
																CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
																CURLOPT_SSL_VERIFYPEER => false,
																CURLOPT_CUSTOMREQUEST => "POST",
																CURLOPT_POSTFIELDS => $mensaje5,
																CURLOPT_HTTPHEADER => [
																"Auth-Session: $token",
																"Content-Type: application/json; charset=UTF-8",
																"Accept: application/json,version=2"
																],
																]);

																$response10 = curl_exec($curl10);
																$err10 = curl_error($curl10);
																curl_close($curl10);			
																$this->escribe_log("CierraVenta",$response10);
															}

														}
														
													}
													
												}
												
											}
									
										}
										
										
										$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'imprimir'=> "si",'folio'=> "$folio", "data" => "$xml_b64")), 200);

										
									}
									
								}

							}
						}
					}
				}

			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getObtieneVendedoresTienda() 
	{  	
		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select e.user_name ID_VENDEDOR
										, Upper(cust.first_name ||' '||cust.last_name) NOMBRE 
										, e.empl_no2 CODIGO
										from rps.employee e,rps.employee_store es,rps.controller c,rps.CUSTOMER cust
										where e.empl_no2 is not null
										and e.active = 1
										and es.empl_sid = e.sid
										and es.store_sid = c.store_sid
										and c.active = 1
										and cust.sid = e.cust_sid
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta([], 200); 		
				}		
		} catch (Exception $e) {
			$this->mostrarRespuesta([], 200); 	
		}
		

	}
	
	
	private function getActualizaTicketCambio() 
	{  	
		try {
			if (isset($_REQUEST['sid'])) 
			{
				$numdocumento =$_REQUEST['sid'];
				$valor = $_REQUEST['valor'];
				$ip =$_REQUEST['ip'];

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	UPDATE RPS.DOCUMENT
											SET GIFT_RECEIPT_TYPE = '$valor' 
											WHERE sid = '$numdocumento'
											");
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 

				}	
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}	
		} catch (Exception $e) {
			
		}			
	}

private function getValidaCupon() 
	{  	
		try {
			if (isset($_REQUEST['cupon'])) 
			{
				$cupon =$_REQUEST['cupon'];
				
				/*Verifico si el cupon existe*/
				$conn = $this->conectarDBOracleIP('10.105.2.8');
				$stid = oci_parse($conn, "	select 'S' existe
											from  rps.PCP_VALIDATION_COUPON pvc,RPS.PCP_PROMOTION p
											where PVC.COUPON_CODE = '$cupon'
											and p.sid = PVC.PROMO_SID
											and rownum = 1
										");
				
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  < 1)
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(10)), 200); 	
				}
				else
				{
					/*Busco el cupon en la tienda*/
					$conn = $this->conectarDBOracleIP('127.0.0.1');
					$stid = oci_parse($conn, "	select 'S' existe
												from rps.document_coupon dc, rps.PCP_VALIDATION_COUPON pvc,RPS.PCP_PROMOTION p,rps.document d
												where dc.coupon_code = '$cupon'
												and PVC.COUPON_CODE = dc.coupon_code 
												and p.sid = PVC.PROMO_SID
												and p.VALIDATION_COUPON_COUNT = 1
												and d.sid = dc.doc_sid
												and d.status = 4
												and rownum = 1
											");
					
									
					$r = oci_execute($stid);
					if (!$r) {
						$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}
					$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
					if($nrows  > 0)
					{
						$this->mostrarRespuesta($this->convertirJson($this->devolverError(9)), 200); 	
					}
					else
					{
						/*si el cupon no se encuentra en la tienda lo busco en el servidor*/
						$conn = $this->conectarDBOracleIP('192.168.171.26');
						$stid = oci_parse($conn, "	select 'S' existe
													from rps.document_coupon dc, rps.PCP_VALIDATION_COUPON pvc,RPS.PCP_PROMOTION p,rps.document d
													where dc.coupon_code = '$cupon'
													and PVC.COUPON_CODE = dc.coupon_code 
													and p.sid = PVC.PROMO_SID
													and p.VALIDATION_COUPON_COUNT = 1
													and d.sid = dc.doc_sid
													and d.status = 4
													and rownum = 1
												");
						
										
						$r = oci_execute($stid);
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
						}
						$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
						if($nrows  > 0)
						{
							$this->mostrarRespuesta($this->convertirJson($this->devolverError(9)), 200); 	
						}
						else
						{
							/*si el cupon no se encuentra en la tienda ni en el servidor, entonces si se puede utilizar*/
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "El cupon puede ser utilizado")), 200); 					
						}		
					}			
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}			
	}	
	
private function getIngresaCupon() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$cupon =$_REQUEST['cupon'];
			$ip =$_REQUEST['ip'];
			
			$mensaje = '[{"origin_application":"RProPrismWeb","coupon_code":"'.$cupon.'","in_or_out":1,"doc_sid":"'.$docsid.'"}]';
							
			
			$token = $this->obtenerToken($ip); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/coupon';
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			
			

			
			$json_base = $this->getVenta($docsid,$ip); 
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));
			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}	
	
	private function getDatosMediosPagoDocument()
	{
		try {

			if (!isset($_REQUEST['doc_no'])) {
				$this->mostrarRespuesta(
					$this->convertirJson($this->devolverError(2)),
					200
				);
				return;
			}

			$doc_no = $_REQUEST['doc_no'];

			// Primero intenta en AZ4APP04
			$res = $this->consultarMediosPago('AZ4APP04', $doc_no);
			// Si no hay resultados, intenta en el segundo servidor
			if (empty($res)) {
				$res = $this->consultarMediosPago('192.168.171.26', $doc_no);
			}

			if (!empty($res)) {

				$this->mostrarRespuesta(
					$this->convertirJson($res),
					200
				);

			} else {	
				$this->mostrarRespuesta(
					$this->convertirJson($this->devolverError(7)),
					200
				);
			}

		} catch (Exception $e) {

			$this->mostrarRespuesta(
				$this->convertirJson([
					'estado' => 'error',
					'msg' => $e->getMessage()
				]),
				500
			);
		}
	}


	private function consultarMediosPago($servidor, $doc_no)
	{
		$conn = $this->conectarDBOracleIP($servidor);

		$sql = "
			SELECT 
				d.store_name nombretienda,
				t.tender_name TipoPago,
				t.taken MontoPagado,
				t.given MontoDevuelto,
				CASE t.tender_type
					WHEN 11 THEN SUBSTR(to_char(td.card_no), -4)
					WHEN 2 THEN SUBSTR(to_char(tc.card_no), -4)
					ELSE ''
				END Tarjeta,
				CASE t.tender_type
					WHEN 11 THEN to_char(td.auth_code)
					WHEN 2 THEN to_char(tc.auth_code)
					ELSE ''
				END CodigoAutorizacion,
				CARD_TYPE_NAME NOMBRETARJETA,
				NVL(d.comment1, D.NOTES_ORDER) ID_PEDIDO
			FROM rps.tender t
			JOIN rps.document d
				ON d.SID = t.doc_sid
			LEFT OUTER JOIN rps.tender_credit_card tc
				ON tc.tender_sid = t.sid
			LEFT OUTER JOIN rps.tender_debit_card td
				ON td.tender_sid = t.sid
			WHERE d.status = 4
			  AND d.tracking_no = :doc_no
			  AND d.created_datetime >= TO_DATE('01/10/2023','dd/mm/yyyy')
			ORDER BY t.tender_pos ASC
		";

		$stid = oci_parse($conn, $sql);

		oci_bind_by_name($stid, ':doc_no', $doc_no);

		$r = oci_execute($stid);

		if (!$r) {

			$e = oci_error($stid);

			throw new Exception($e['message']);
		}

		$res = [];
		$nrows = oci_fetch_all(
			$stid,
			$res,
			null,
			null,
			OCI_FETCHSTATEMENT_BY_ROW
		);

		oci_free_statement($stid);
		oci_close($conn);

		return ($nrows > 0) ? $res : [];
	}
	
	private function getDDocRefPadres() 
	{  	
		try {
			if (isset($_REQUEST['doc_no'])) 
			{
				$doc_no =$_REQUEST['doc_no'];
				$tipo_doc =$_REQUEST['tipo_doc'];
				
				$conn = $this->conectarDBOracle('AZ4APP04');
				$stid = oci_parse($conn, "	SELECT 
												'PADRE' AS TIPO, 
												LEVEL AS NIVEL,
												D.SID,
												D.ref_sale_sid,
												LPAD(' ', LEVEL * 2, ' ') || D.TRACKING_NO AS JERARQUIA,
												d.TRACKING_NO,
												d.POS_FLAG1,
												d.STORE_NAME,
												(SELECT d2.TRACKING_NO from rps.document d2 where d2.sid = D.ref_sale_sid) DOC_REF,
												(SELECT d2.POS_FLAG1 from rps.document d2 where d2.sid = D.ref_sale_sid) TIPO_DOC_REF
											FROM 
												rps.document d
											START WITH 
												D.SID = (SELECT SID FROM RPS.DOCUMENT WHERE TRACKING_NO = '$doc_no'  AND POS_FLAG1 LIKE '$tipo_doc%' ) 
											CONNECT BY 
												PRIOR D.ref_sale_sid = D.SID 
											");
					
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(7)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	}
	
	
	
	
	private function getDDocRefHijos() 
	{  	
		try {
			if (isset($_REQUEST['doc_no'])) 
			{
				$doc_no =$_REQUEST['doc_no'];
				$tipo_doc =$_REQUEST['tipo_doc'];
				
				$conn = $this->conectarDBOracle('AZ4APP04');
				$stid = oci_parse($conn, "	SELECT 
												'HIJO' AS TIPO, 
												LEVEL AS NIVEL,
												D.SID,
												D.ref_sale_sid,
												LPAD(' ', LEVEL * 2, ' ') || D.TRACKING_NO AS JERARQUIA,
												d.TRACKING_NO,
												d.POS_FLAG1,
												d.STORE_NAME,
												(SELECT d2.TRACKING_NO from rps.document d2 where d2.sid = D.ref_sale_sid) DOC_REF,
												(SELECT d2.POS_FLAG1 from rps.document d2 where d2.sid = D.ref_sale_sid) TIPO_DOC_REF
											FROM 
											   rps.document d
											START WITH 
												D.SID = (SELECT SID FROM RPS.DOCUMENT WHERE TRACKING_NO = '$doc_no'  AND POS_FLAG1 LIKE '$tipo_doc%' ) 
											CONNECT BY 
												PRIOR SID = ref_sale_sid 
											");
					
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(7)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	}	


	// ============================================================
	// Funciones incorporadas desde Api(9).php
	// ============================================================
	
	private function formatea_rut( $rut ) {
		$rut_resp = str_replace('.','',$rut);
		$rut_resp = str_replace('-','',$rut_resp);
		
		$nuevo_rut = strtoupper(substr ( $rut_resp, 0 , -1 ). '-' . substr ( $rut_resp, strlen($rut_resp) -1 , 1 ));

		return $nuevo_rut;

	}

	
	
	private function getNCRechazada() 
	{  	

		try {
			//	var_dump("paso 1");
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select REPORTUSER.TKPY_GENERA_nc (sid) TRAMA, TRACKING_NO from rps.document 
											where status = 4 and ORIGIN_APPLICATION = 'MNC' 
											and created_datetime >= to_date('01/06/2014','dd/mm/yyyy')
											and tracking_no >= 78925			
											order by created_datetime asc
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$recalcular = "N";
					foreach ($res as $col) {
						$mensaje = $col["TRAMA"];
						var_dump($col["TRACKING_NO"]);
						$curl_tci = curl_init();
						curl_setopt_array($curl_tci, array(
							CURLOPT_URL => 'http://localhost:8089/borrar/api/DTE',
							CURLOPT_RETURNTRANSFER => true,
							CURLOPT_ENCODING => '',
							CURLOPT_MAXREDIRS => 10,
							CURLOPT_TIMEOUT => 0,
							CURLOPT_FOLLOWLOCATION => true,
							CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							CURLOPT_CUSTOMREQUEST => 'POST',
							CURLOPT_POSTFIELDS => $mensaje,
							CURLOPT_HTTPHEADER => array(
								'Authorization: Basic SW50ZWdyYXRpb25QUkQ6ekFiTEVWYXFhNHl3RXlkR0QxOA==',
								'Content-Type: application/json'
							),
						));
						$response = curl_exec($curl_tci);
						curl_close($curl_tci);
									

						var_dump($response);
					}

				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				}		

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}

	
	
		private function getNCQuintuplicada() 
	{  	

		try {
			//	var_dump("paso 1");
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select * from
											(select REPORTUSER.TKPY_GENERA_JSON_NC (d.sid) TRAMA,to_char(d.sid) sid
											from rps.document d,
											(select pos_flag1,tracking_no,doc_no, count(*) 
											from rps.document
											where doc_no > 0
											and pos_flag1 = '61 NOTA CRED ELECT'
											and origin_application = 'MNC'
											group by pos_flag1,tracking_no,doc_no
											having count(*) > 1) vista
											where d.doc_no = vista.doc_no
											and d.created_datetime >= sysdate -90
											and d.EFT_INVC_NO <> (select min(d2.EFT_INVC_NO) from rps.document d2
																  where d2.doc_no = d.doc_no
																  )
										--	and sid = '715335960000048166'					  
											order by d.doc_no asc,d.EFT_INVC_NO asc
											) v
											where rownum <= 50


											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					foreach ($res as $col) {
						$mensaje = $col["TRAMA"];
						$doc_sid = $col["SID"];
						var_dump($doc_sid);
						
						$curl_tci = curl_init();
						curl_setopt_array($curl_tci, array(
							CURLOPT_URL => 'http://192.168.171.26:8089/intbeflowPRISM/api/DTE',
							CURLOPT_RETURNTRANSFER => true,
							CURLOPT_ENCODING => '',
							CURLOPT_MAXREDIRS => 10,
							CURLOPT_TIMEOUT => 0,
							CURLOPT_FOLLOWLOCATION => true,
							CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							CURLOPT_CUSTOMREQUEST => 'POST',
							CURLOPT_POSTFIELDS => $mensaje,
							CURLOPT_HTTPHEADER => array(
								'Authorization: Basic SW50ZWdyYXRpb25QUkQ6ekFiTEVWYXFhNHl3RXlkR0QxOA==',
								'Content-Type: application/json'
							),
						));
						$response = curl_exec($curl_tci);
						curl_close($curl_tci);
							
						var_dump($response);	
							//$response = '{"status":"OK","descripcion":"Nota de credito Electronica Generada exitosamente","folio":"76753","ted":"PFRFRD48REQ+PFJFPjc3MDQxOTQ4LTQ8L1JFPjxURD42MTwvVEQ+PEY+NzY3NTM8L0Y+PEZFPjIwMjQtMDYtMTA8L0ZFPjxSUj4xNDYwNDYwNS0zPC9SUj48UlNSPkNyaXN0aW5hIFJpcXVlbG1lIE1lbGxhZG88L1JTUj48TU5UPjEyOTk8L01OVD48SVQxPkxFVklTIE1FTlMgMTY4Q0EgTk8gU0hPVyBCQVRXSTwvSVQxPjxDQUYgdmVyc2lvbj0iMS4wIj48REE+PFJFPjc3MDQxOTQ4LTQ8L1JFPjxSUz5MRVZJIFNUUkFVU1MgQ0hJTEUgTElNSVRBREE8L1JTPjxURD42MTwvVEQ+PFJORz48RD43NTE2NTwvRD48SD43ODE2NDwvSD48L1JORz48RkE+MjAyNC0wNS0yNDwvRkE+PFJTQVBLPjxNPnZsc1F5UzQybzNncS85U0JSM1YyK2FWaDBISlNkUWJ0bVRSOWpCaC9DbFZXR01icE5UQmNvaXFCUzJwUmJtb1k3YmNYYmcxSk04SHlUN2V6eVdQUDN3PT08L00+PEU+QXc9PTwvRT48L1JTQVBLPjxJREs+MzAwPC9JREs+PC9EQT48RlJNQSBhbGdvcml0bW89IlNIQTF3aXRoUlNBIj5sYXYwTVJEWDhDcHh3WWdrL0xaUk9NcEoxTWdhVDZMVDZmWDVHbTI0SnpaZE1lQlprZmhnUGxDRVZGNi90YzF1aHFGaEFsdTdXNm1MK0ladDNnQmdKUT09PC9GUk1BPjwvQ0FGPjxUU1RFRD4yMDI0LTA2LTEwVDIwOjAzOjU2PC9UU1RFRD48L0REPjxGUk1UIGFsZ29yaXRtbz0iU0hBMXdpdGhSU0EiPlVRcUZ3Yi9xODlpOWIzYUJmMGs1eTJZRFRRUTVncFl0bVlSM2g2SXhwaS9LWjRZR0p5VEhnUHpwVlp0M2JvbFBaRGZEOTE5ZXFvU0RJZ1k3NmxNVmVBPT08L0ZSTVQ+PC9URUQ+","pdf":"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MCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMCA2MDAgNjAwIDYwMF0+PgplbmRvYmoKMTUgMCBvYmoKPDwvQmFzZUZvbnQvRERFU0JDK0FyaWFsTVQvRW5jb2RpbmcvV2luQW5zaUVuY29kaW5nL0ZpcnN0Q2hhciAwL0ZvbnREZXNjcmlwdG9yIDMwIDAgUi9MYXN0Q2hhciAyNTUvU3VidHlwZS9UcnVlVHlwZS9UeXBlL0ZvbnQvV2lkdGhzWzc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgMjc4IDI3OCAzNTUgNTU2IDU1NiA4ODkgNjY3IDE5MSAzMzMgMzMzIDM4OSA1ODQgMjc4IDMzMyAyNzggMjc4IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiAyNzggMjc4IDU4NCA1ODQgNTg0IDU1NiAxMDE1IDY2NyA2NjcgNzIyIDcyMiA2NjcgNjExIDc3OCA3MjIgMjc4IDUwMCA2NjcgNTU2IDgzMyA3MjIgNzc4IDY2NyA3NzggNzIyIDY2NyA2MTEgNzIyIDY2NyA5NDQgNjY3IDY2NyA2MTEgMjc4IDI3OCAyNzggNDY5IDU1NiAzMzMgNTU2IDU1NiA1MDAgNTU2IDU1NiAyNzggNTU2IDU1NiAyMjIgMjIyIDUwMCAyMjIgODMzIDU1NiA1NTYgNTU2IDU1NiAzMzMgNTAwIDI3OCA1NTYgNTAwIDcyMiA1MDAgNTAwIDUwMCAzMzQgMjYwIDMzNCA1ODQgMzUwIDU1NiAzNTAgMjIyIDU1NiAzMzMgMTAwMCA1NTYgNTU2IDMzMyAxMDAwIDY2NyAzMzMgMTAwMCAzNTAgNjExIDM1MCAzNTAgMjIyIDIyMiAzMzMgMzMzIDM1MCA1NTYgMTAwMCAzMzMgMTAwMCA1MDAgMzMzIDk0NCAzNTAgNTAwIDY2NyAyNzggMzMzIDU1NiA1NTYgNTU2IDU1NiAyNjAgNTU2IDMzMyA3MzcgMzcwIDU1NiA1ODQgMzMzIDczNyA1NTIgNDAwIDU0OSAzMzMgMzMzIDMzMyA1NzYgNTM3IDMzMyAzMzMgMzMzIDM2NSA1NTYgODM0IDgzNCA4MzQgNjExIDY2NyA2NjcgNjY3IDY2NyA2NjcgNjY3IDEwMDAgNzIyIDY2NyA2NjcgNjY3IDY2NyAyNzggMjc4IDI3OCAyNzggNzIyIDcyMiA3NzggNzc4IDc3OCA3NzggNzc4IDU4NCA3NzggNzIyIDcyMiA3MjIgNzIyIDY2NyA2NjcgNjExIDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDg4OSA1MDAgNTU2IDU1NiA1NTYgNTU2IDI3OCAyNzggMjc4IDI3OCA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTQ5IDYxMSA1NTYgNTU2IDU1NiA1NTYgNTAwIDU1NiA1MDBdPj4KZW5kb2JqCjE2IDAgb2JqCjw8L0Jhc2VGb250L0pNQkNIUStBcmlhbC1Cb2xkTVQvRW5jb2RpbmcvV2luQW5zaUVuY29kaW5nL0ZpcnN0Q2hhciAwL0ZvbnREZXNjcmlwdG9yIDMxIDAgUi9MYXN0Q2hhciAyNTUvU3VidHlwZS9UcnVlVHlwZS9UeXBlL0ZvbnQvV2lkdGhzWzc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgNzUwIDc1MCA3NTAgMjc4IDMzMyA0NzQgNTU2IDU1NiA4ODkgNzIyIDIzOCAzMzMgMzMzIDM4OSA1ODQgMjc4IDMzMyAyNzggMjc4IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiAzMzMgMzMzIDU4NCA1ODQgNTg0IDYxMSA5NzUgNzIyIDcyMiA3MjIgNzIyIDY2NyA2MTEgNzc4IDcyMiAyNzggNTU2IDcyMiA2MTEgODMzIDcyMiA3NzggNjY3IDc3OCA3MjIgNjY3IDYxMSA3MjIgNjY3IDk0NCA2NjcgNjY3IDYxMSAzMzMgMjc4IDMzMyA1ODQgNTU2IDMzMyA1NTYgNjExIDU1NiA2MTEgNTU2IDMzMyA2MTEgNjExIDI3OCAyNzggNTU2IDI3OCA4ODkgNjExIDYxMSA2MTEgNjExIDM4OSA1NTYgMzMzIDYxMSA1NTYgNzc4IDU1NiA1NTYgNTAwIDM4OSAyODAgMzg5IDU4NCAzNTAgNTU2IDM1MCAyNzggNTU2IDUwMCAxMDAwIDU1NiA1NTYgMzMzIDEwMDAgNjY3IDMzMyAxMDAwIDM1MCA2MTEgMzUwIDM1MCAyNzggMjc4IDUwMCA1MDAgMzUwIDU1NiAxMDAwIDMzMyAxMDAwIDU1NiAzMzMgOTQ0IDM1MCA1MDAgNjY3IDI3OCAzMzMgNTU2IDU1NiA1NTYgNTU2IDI4MCA1NTYgMzMzIDczNyAzNzAgNTU2IDU4NCAzMzMgNzM3IDU1MiA0MDAgNTQ5IDMzMyAzMzMgMzMzIDU3NiA1NTYgMzMzIDMzMyAzMzMgMzY1IDU1NiA4MzQgODM0IDgzNCA2MTEgNzIyIDcyMiA3MjIgNzIyIDcyMiA3MjIgMTAwMCA3MjIgNjY3IDY2NyA2NjcgNjY3IDI3OCAyNzggMjc4IDI3OCA3MjIgNzIyIDc3OCA3NzggNzc4IDc3OCA3NzggNTg0IDc3OCA3MjIgNzIyIDcyMiA3MjIgNjY3IDY2NyA2MTEgNTU2IDU1NiA1NTYgNTU2IDU1NiA1NTYgODg5IDU1NiA1NTYgNTU2IDU1NiA1NTYgMjc4IDI3OCAyNzggMjc4IDYxMSA2MTEgNjExIDYxMSA2MTEgNjExIDYxMSA1NDkgNjExIDYxMSA2MTEgNjExIDYxMSA1NTYgNjExIDU1Nl0+PgplbmRvYmoKMTcgMCBvYmoKPDwvVHlwZS9Gb250L1N1YnR5cGUvVHlwZTEvQmFzZUZvbnQvSGVsdmV0aWNhL0VuY29kaW5nL1dpbkFuc2lFbmNvZGluZz4+CmVuZG9iagoxOCAwIG9iago8PC9UeXBlL0ZvbnQvRW5jb2RpbmcvV2luQW5zaUVuY29kaW5nL1N1YnR5cGUvVHJ1ZVR5cGUvQmFzZUZvbnQvQXJpYWwvRmlyc3RDaGFyIDMyL0xhc3RDaGFyIDI1NS9XaWR0aHNbMjc4IDI3OCAzNTUgNTU2IDU1NiA4ODkgNjY3IDE5MSAzMzMgMzMzIDM4OSA1ODQgMjc4IDMzMyAyNzggMjc4IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiAyNzggMjc4IDU4NCA1ODQgNTg0IDU1NiAxMDE1IDY2NyA2NjcgNzIyIDcyMiA2NjcgNjExIDc3OCA3MjIgMjc4IDUwMCA2NjcgNTU2IDgzMyA3MjIgNzc4IDY2NyA3NzggNzIyIDY2NyA2MTEgNzIyIDY2NyA5NDQgNjY3IDY2NyA2MTEgMjc4IDI3OCAyNzggNDY5IDU1NiAzMzMgNTU2IDU1NiA1MDAgNTU2IDU1NiAyNzggNTU2IDU1NiAyMjIgMjIyIDUwMCAyMjIgODMzIDU1NiA1NTYgNTU2IDU1NiAzMzMgNTAwIDI3OCA1NTYgNTAwIDcyMiA1MDAgNTAwIDUwMCAzMzQgMjYwIDMzNCA1ODQgNzUwIDU1NiA3NTAgMjIyIDU1NiAzMzMgMTAwMCA1NTYgNTU2IDMzMyAxMDAwIDY2NyAzMzMgMTAwMCA3NTAgNjExIDc1MCA3NTAgMjIyIDIyMiAzMzMgMzMzIDM1MCA1NTYgMTAwMCAzMzMgMTAwMCA1MDAgMzMzIDk0NCA3NTAgNTAwIDY2NyAyNzggMzMzIDU1NiA1NTYgNTU2IDU1NiAyNjAgNTU2IDMzMyA3MzcgMzcwIDU1NiA1ODQgMzMzIDczNyA1NTIgNDAwIDU0OSAzMzMgMzMzIDMzMyA1NzYgNTM3IDMzMyAzMzMgMzMzIDM2NSA1NTYgODM0IDgzNCA4MzQgNjExIDY2NyA2NjcgNjY3IDY2NyA2NjcgNjY3IDEwMDAgNzIyIDY2NyA2NjcgNjY3IDY2NyAyNzggMjc4IDI3OCAyNzggNzIyIDcyMiA3NzggNzc4IDc3OCA3NzggNzc4IDU4NCA3NzggNzIyIDcyMiA3MjIgNzIyIDY2NyA2NjcgNjExIDU1NiA1NTYgNTU2IDU1NiA1NTYgNTU2IDg4OSA1MDAgNTU2IDU1NiA1NTYgNTU2IDI3OCAyNzggMjc4IDI3OCA1NTYgNTU2IDU1NiA1NTYgNTU2IDU1NiA1NTYgNTQ5IDYxMSA1NTYgNTU2IDU1NiA1NTYgNTAwIDU1NiA1MDBdL0ZvbnREZXNjcmlwdG9yIDMyIDAgUj4+CmVuZG9iagoxOSAwIG9iago8PC9UeXBlL0ZvbnQvU3VidHlwZS9UeXBlMS9CYXNlRm9udC9IZWx2ZXRpY2EtQm9sZC9FbmNvZGluZy9XaW5BbnNpRW5jb2Rpbmc+PgplbmRvYmoKMjAgMCBvYmoKPDwvVHlwZS9Gb250L1N1YnR5cGUvVHlwZTEvQmFzZUZvbnQvVGltZXMtQm9sZC9FbmNvZGluZy9XaW5BbnNpRW5jb2Rpbmc+PgplbmRvYmoKMjEgMCBvYmoKPDwvVHlwZS9Gb250L1N1YnR5cGUvVHlwZTEvQmFzZUZvbnQvQ291cmllci1Cb2xkL0VuY29kaW5nL1dpbkFuc2lFbmNvZGluZz4+CmVuZG9iagoyMiAwIG9iago8PC9CaXRzUGVyQ29tcG9uZW50IDgvQ29sb3JTcGFjZS9EZXZpY2VSR0IvRGVjb2RlWzAgMSAwIDEgMCAxXS9GaWx0ZXIvRENURGVjb2RlL0hlaWdodCA4MDAvTGVuZ3RoIDE5NDA3Mi9TdWJ0eXBlL0ltYWdlL1R5cGUvWE9iamVjdC9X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AAAAAAAAAAAAAABCbGQgVW50RiNSbHQAAAAAAAAAAAAAAABSc2x0VW50RiNQeGxAcsAAAAAAAAAAAAp2ZWN0b3JEYXRhYm9vbAEAAAAAUGdQc2VudW0AAAAAUGdQcwAAAABQZ1BDAAAAAExlZnRVbnRGI1JsdAAAAAAAAAAAAAAAAFRvcCBVbnRGI1JsdAAAAAAAAAAAAAAAAFNjbCBVbnRGI1ByY0BZAAAAAAAAAAAAEGNyb3BXaGVuUHJpbnRpbmdib29sAAAAAA5jcm9wUmVjdEJvdHRvbWxvbmcAAAAAAAAADGNyb3BSZWN0TGVmdGxvbmcAAAAAAAAADWNyb3BSZWN0UmlnaHRsb25nAAAAAAAAAAtjcm9wUmVjdFRvcGxvbmcAAAAAADhCSU0D7QAAAAAAEAEsAAAAAQACASwAAAABAAI4QklNBCYAAAAAAA4AAAAAAAAAAAAAP4AAADhCSU0EDQAAAAAABAAAAHg4QklNBBkAAAAAAAQAAAAeOEJJTQPzAAAAAAAJAAAAAAAAAAABADhCSU0nEAAAAAAACgABAAAAAAAAAAI4QklNA/UAAAAAAEgAL2ZmAAEAbGZmAAYAAAAAAAEAL2ZmAAEAoZmaAAYAAAAAAAEAMgAAAAEAWgAAAAYAAAAAAAEANQAAAAEALQAAAAYAAAAAAAE4QklNA/gAAAAAAHAAAP////////////////////////////8D6AAAAAD/////////////////////////////A+gAAAAA/////////////////////////////wPoAAAAAP////////////////////////////8D6AAAOEJJTQQAAAAAAAACAAE4QklNBAIAAAAAAAQAAAAAOEJJTQQwAAAAAAACAQE4QklNBC0AAAAAAAYAAQAAAAI4QklNBAgAAAAAABAAAAABAAACQAAAAkAAAAAAOEJJTQQeAAAAAAAEAAAAADhCSU0EGgAAAAADTQAAAAYAAAAAAAAAAAAAAyAAAAs7AAAADABTAGkAbgAgAHQA7QB0AHUAbABvAC0AMQAAAAEAAAAAAAAAAAAAAAAAAAAAAAAAAQAAAAAAAAAAAAALOwAAAyAAAAAAAAAAAAAAAAAAAAAAAQAAAAAAAAAAAAAAAAAAAAAAAAAQAAAAAQAAAAAAAG51bGwAAAACAAAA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IGJlZ2luPSLvu78iIGlkPSJXNU0wTXBDZWhpSHpyZVN6TlRjemtjOWQiPz4gPHg6eG1wbWV0YSB4bWxuczp4PSJhZG9iZTpuczptZXRhLyIgeDp4bXB0az0iQWRvYmUgWE1QIENvcmUgNS4zLWMwMTEgNjYuMTQ1NjYxLCAyMDEyLzAyLzA2LTE0OjU2OjI3ICAgICAgICAiPiA8cmRmOlJERiB4bWxuczpyZGY9Imh0dHA6Ly93d3cudzMub3JnLzE5OTkvMDIvMjItcmRmLXN5bnRheC1ucyMiPiA8cmRmOkRlc2NyaXB0aW9uIHJkZjphYm91dD0iIiB4bWxuczp4bXA9Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC8iIHhtbG5zOnhtcE1NPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvbW0vIiB4bWxuczpzdEV2dD0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wL3NUeXBlL1Jlc291cmNlRXZlbnQjIiB4bWxuczpkYz0iaHR0cDovL3B1cmwub3JnL2RjL2VsZW1lbnRzLzEuMS8iIHhtbG5zOnBob3Rvc2hvcD0iaHR0cDovL25zLmFkb2JlLmNvbS9waG90b3Nob3AvMS4wLyIgeG1wOkNyZWF0b3JUb29sPSJBZG9iZSBQaG90b3Nob3AgQ1M2IChNYWNpbnRvc2gpIiB4bXA6Q3JlYXRlRGF0ZT0iMjAxNy0wMy0wOVQxNjo1OTo1Ni0wMzowMCIgeG1wOk1ldGFkYXRhRGF0ZT0iMjAxNy0wMy0wOVQxNjo1OTo1Ni0wMzowMCIgeG1wOk1vZGlmeURhdGU9IjIwMTctMDMtMDlUMTY6NTk6NTYtMDM6MDAiIHhtcE1NOkluc3RhbmNlSUQ9InhtcC5paWQ6MDY4MDExNzQwNzIwNjgxMTgwODM5RDY3OTc4NkI1RTQiIHhtcE1NOkRvY3VtZW50SUQ9InhtcC5kaWQ6MDU4MDExNzQwNzIwNjgxMTgwODM5RDY3OTc4NkI1RTQiIHhtcE1NOk9yaWdpbmFsRG9jdW1lbnRJRD0ieG1wLmRpZDowNTgwMTE3NDA3MjA2ODExODA4MzlENjc5Nzg2QjVFNCIgZGM6Zm9ybWF0PSJpbWFnZS9qcGVnIiBwaG90b3Nob3A6Q29sb3JNb2RlPSIzIj4gPHhtcE1NOkhpc3Rvcnk+IDxyZGY6U2VxPiA8cmRmOmxpIHN0RXZ0OmFjdGlvbj0iY3JlYXRlZCIgc3RFdnQ6aW5zdGFuY2VJRD0ieG1wLmlpZDowNTgwMTE3NDA3MjA2ODExODA4MzlENjc5Nzg2QjVFNCIgc3RFdnQ6d2hlbj0iMjAxNy0wMy0wOVQxNjo1OTo1Ni0wMzowMCIgc3RFdnQ6c29mdHdhcmVBZ2VudD0iQWRvYmUgUGhvdG9zaG9wIENTNiAoTWFjaW50b3NoKSIvPiA8cmRmOmxpIHN0RXZ0OmFjdGlvbj0ic2F2ZWQiIHN0RXZ0Omluc3RhbmNlSUQ9InhtcC5paWQ6MDY4MDExNzQwNzIwNjgxMTgwODM5RDY3OTc4NkI1RTQiIHN0RXZ0OndoZW49IjIwMTctMDMtMDlUMTY6NTk6NTYtMDM6MDAiIHN0RXZ0OnNvZnR3YXJlQWdlbnQ9IkFkb2JlIFBob3Rvc2hvcCBDUzYgKE1hY2ludG9zaCkiIHN0RXZ0OmNoYW5nZWQ9Ii8iLz4gPC9yZGY6U2VxPiA8L3htcE1NOkhpc3Rvcnk+IDwvcmRmOkRlc2NyaXB0aW9uPiA8L3JkZjpSREY+IDwveDp4bXBtZXRhPiAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgIDw/eHBhY2tldCBlbmQ9InciPz7/7gAOQWRvYmUAZEAAAAAB/9sAhAACAgIDAgMEAgIEBQQDBAUGBQUFBQYIBwcHBwcICwkJCQkJCQsLCwsLCwsLDAwMDAwMDAwMDAwMDAwMDAwMDAwMAQMDAwcEBw0HBw0PDQ0NDw8ODg4ODw8MDAwMDA8PDAwMDAwMDwwMDAwMDAwMDAwMDAwMDAwMDAwMDAwMDAwMDAz/wAARCAMgCzsDAREAAhEBAxEB/90ABAFo/8QBogAAAAcBAQEBAQAAAAAAAAAABAUDAgYBAAcICQoLAQACAgMBAQEBAQAAAAAAAAABAAIDBAUGBwgJCgsQAAIBAwMCBAIGBwMEAgYCcwECAxEEAAUhEjFBUQYTYSJxgRQykaEHFbFCI8FS0eEzFmLwJHKC8SVDNFOSorJjc8I1RCeTo7M2F1RkdMPS4ggmgwkKGBmElEVGpLRW01UoGvLj88TU5PRldYWVpbXF1eX1ZnaGlqa2xtbm9jdHV2d3h5ent8fX5/c4SFhoeIiYqLjI2Oj4KTlJWWl5iZmpucnZ6fkqOkpaanqKmqq6ytrq+hEAAgIBAgMFBQQFBgQIAwNtAQACEQMEIRIxQQVRE2EiBnGBkTKhsfAUwdHhI0IVUmJy8TMkNEOCFpJTJaJjssIHc9I14kSDF1STCAkKGBkmNkUaJ2R0VTfyo7PDKCnT4/OElKS0xNTk9GV1hZWltcXV5fVGVmZ2hpamtsbW5vZHV2d3h5ent8fX5/c4SFhoeIiYqLjI2Oj4OUlZaXmJmam5ydnp+So6SlpqeoqaqrrK2ur6/9oADAMBAAIRAxEAPwD7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//Q+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV//0fv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9L7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//T+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV//1Pv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdiqWarq9to0Jub5+I/ZUbsx8AMwe0O0cWhhx5DXcOp9w/Hm3YMEsxqLzFvzHvPVZkgi9GvwqeXID3NafhnCS9ts3ESIR4eg3v53+h3Q7IjXM2mEH5lKdrm0I90kr+BA/XmZi9uB/Hj+Uv0EfpaZdj90vsTeD8wtMk2lWaM/5Sgj8Cc2OL2x00+YkPeB+glol2VkHKim8Hm3SJ/sXSD/XDL/xIDNli9otJk5THxsfeA48tBlj/AA/pTeHUbW5/3nnik/1XU/qObHFrcWX6JRPuILRLDKPMEfBGZktbsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdir/9X7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FWI+YvNtvogMENJbymyA7L7sf4dflnOdte0WPQDhj6p93Qf1v1c/dzc/SaCWfc7Dv/U8U1DUbjVJjdXrl5D49APADsM8v1mtyaufHkNn7vIdwejxYo4hUVG3tJ7slLSJ5WAqQiliB47ZVh088xqETL3An7mU8ghzNe9bLbywGk6Mh/wAoEfrwZMMsf1Aj3ikxmJcipZWl2KuxVFQ39zbf7zzSR/6jkfqOZGLV5cX0SkPcSPuYSxRlzAPwTeHzZq8H2Lpz/r0b/iQObHF7Q6vHyyH41L7wXHlocUv4R9ybwfmDqkX94IpP9ZCP+IkZscXtjqoc+E+8fqIaJdlYzysfFN4PzKcbXNop90cj8CD+vNji9uJD68Y+Eq+8H73Hl2OOkvsTeD8xdPfaeKZD7BWH66/hmyxe2mnl9UZD5H9P6GiXZExyIKbwedNHm2+scD4OjD8aUzY4vafSZP4694I/RTRLs7LHp9ybwazYXP8AcXULHwEi1+6ubHF2ngy/TOJ/zg48tPOPMH5JiCGHJTUeIzNBvk0t4VdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/1vv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVaZggLMQFAqSegGAkRFlQLeW+ZPPX2rHQ29mn/5o/r93jnBdt+1nPHpj75/8T/xXy73d6Psz+LJ8v1/qeWsxcl3JLE1JPUnOBlIyNl3YFMl8v8Ale511+Y/d2oPxSkfgvic3fY/YOTtA3yh1l+gd5+wOHqtbHAO89z27S9JttHhFtYpxX9on7THxJ756poOz8eihwYxXeep8yfx5PN5s8sxuSYkBhRhUe+ZhF82lLptGsLn+/toWPiY1r99MwsvZmDL9UIn/NDdHUTjyJ+aUT+S9Hm3+r8D4ozD8K0zXZfZjSZP4K9xI/TTfHtHLHr9yUTfl1p77wyzIfcqw/VX8c12X2L08vplIfI/o/S5Ee15jmAlE35auN7e7B9nSn4gn9Wa7L7Dn+DIPjGvuJ+5vj2wOsftSib8vtUi/uzFJ/quR+sDNbl9jtVDlwn3H9YDkR7VxnnY+CUTeU9Xg+3auf8AUo3/ABEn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q7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX/9P7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FUj1vX7XQovUujylI+CNftN/Qe+artTtjF2fG5myeURzP6h5uTptLLOaHLveH61r11rkvq3TUjB+CNfsr/U++eVdqdr5e0JcUzt0iOQ/b5vS6bSxwCh80qggkuZFgt1LyMaKqipJzX4sUsshGAsnkA3ykIiy9f8t+SI7Hje6sBJcdVj6qnz8T+H689I7E9lo6esmejLpH+GP6z9g8+boNZ2kZ+mGw7+pehZ2TqXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FVrqHUo24IofpwSiJCikGnzBPEYJXgbqjFT9Bpng2XGccjE9CR8ntIy4hb1D8triq3VqexRx9NQf1DO99iM22SHuP3g/cHSdsQ+k+8PUc710rsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdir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Jqdz0h0/zu/3cu/udFrO079OP5/qemgACg2AzugKdM3hV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV5b+ZVvtaXQ/y0P4EfxzgfbfD/dz94+4j9Lu+x5/UPcXmNtMbeWO4XqjKw+g1zhMGTwpiQ6EH5F3M48QI730+rBgGXcEVGe8A2LDxZFN4VdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9f7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYqket+YLXQovUujylI+CNftN/Qe+artTtjF2fG5myeURzP6h5uTptLLOaHLveH61r11rkvq3bUjB+CNfsr/U++eVdqdr5e0JcUzt0iOQ/b5vS6bSxwCh80qggkuZFgt1LyMaKqipJzX4sUsshGAsnkA3ykIiy9f8ALfkiOx43urASXHVY+qp8/E/h+vPSOxPZaOnrJn3l0j0j+s/YPPm6DWdpGfphsO/qWfSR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2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KpXq2s2uiw/WL16V+yo3Zj4AZgdo9p4tDDjyH3DqfcPwG/Bp5ZjUXh+veZbrXXpKfTtwfhiU7fM+J/wAxnlfa/bmXtGW+0ekRy+PefwHpNLo44Btue9j6I0jCOMFmY0AAqSc00YmZobk9HLJrcvVvLfkYR8b7WwGfqsPYf63j8vv8M9B7E9lBGsmp3PSHT/O7/dy7+50Ws7Tv04/n+p6aAAKDYDO6Ap0zeFXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FWiK7HpiRavmK8g+q3Etsf91uyf8CaZ4RqcXg5JQ7iR8jT2mOXFEHvD0n8tbijXdqe4Rx9FQf1jO39iM2+SHuP3g/odP2xH6T73quegOjdirFPO1v6+kTkdYyjj6GFfwJznvajD4mkl5UftH6Lc7s6fDlHns8EzyN6h9CeU7j6zpNq/dU4f8ASv8M9j9ns3i6SB7hX+lJH6HlNdDhyy+fz3ZFm6cR2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KvnPzHb/AFbU7uLoPVZh8mPIfrzxXtrD4WpyR/pE/Pf9L12knxY4nyZL+Xdx6eoSQHpJCfvUg/qrm89jM3DqJR74/aCP0W4fa0bgD3F7PnpzzrsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirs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1TJodirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdir//S+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxVCahb/AFq1mtf9+Run3gjMbWYfGxSh3xI+YpsxT4JA9xD5kzwt7J7J+XNxzsZrc9Y5a/QwH8Qc9L9is3FglDul94H6i8/2vCpg94ehZ2TqXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq8T/MK39LU1mHSWJT9IJH8Bnlvtjh4NSJfzog/Kx+gPR9lTvHXcUk8rXH1bVrSTxkCf8ABjj/ABzV9gZvC1WM/wBKv9N6f0uTrY8WKQ8vu3fQ+ezPJuxVogMKHocBFq+YbqE208luesbsn3GmeEajF4U5Q7iR8jT2kJcQB73pf5a3G93an/IcfiD/AAzufYjN/eQ9x+8H9Dpu2IfSfeHqmd+6R2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxVLtT1W20iE3V84Vew7sfADvmFrtfj0UOPIaH2nyAbcOCWY1F4l5h803OusY94rUH4Ywevux7n8BnlvbPb+TtA19MOkf0y7z9g+16TSaKODfme/8AUxhVLEKoqTsAM0IBJoOaTT1Dy35F5cb7WxQdVg/5r/p9/hne9ieyl1k1I90P+K/4n59zpdZ2n/Dj+f6v1vU1VUARAAoFABsAM7+MREUOTpCbXYUOxV2KuxVCX19Bp0LXV64jjXuf1AdzmPqtXDSwM8hoD8bd5bMeKWQ1HcvFvMfm+fWSba2rFZ/y/tP/AK39P155f237ST13oh6Yd3WX9b9X3vRaPQRw7nc/d7mG5zTsHovlvyO93xvdYBSDqsXRm+fgPx+Wdp2J7KyzVk1G0ekep9/cPt9zqdZ2kIemG57+567DCluiwwKEjUUVVFABno2PHHHERiKA5AOglIyNlDz6daXP+9EEUn+sin9YynLosWX64xPvALOOaUeRI+KUT+UtIn+3aoP9Qsv6iM12X2d0mTnAfCx9xDfHX5Y/xfpSib8vdMk3iaaM/wCSwI/EHNbl9jtNLkZD3EfpBciPauQc6KUT/lqp3trsj2eOv4gj9Wa7L7Dj+DJ84/pB/Q3x7Y74/alE/wCXeoJvDJC4+bA/qp+Oa7L7F6iP0yifiR+j9LkR7WgeYISifybrEG5tyw8UZT+Fa5rcvszq8f8ABfuIP6bb49oYpdfvSifSL62/v7aZB4mNqffTNdl7Oz4vqhIf5p/U5EdRCXIj5peQRsdjmGRTa7FXYquR2jPJCVPiDTDGRibGykWmcGu6jb/3N1MB4cyR9x2zPxdrajF9OSX+mP3NEtLjlziPkm8HnfV4djMHHg6L+sAHNji9qdXD+K/eB+oFol2biPSviU3g/Me9Xa4ghf8A1eSn9ZzY4vbXMPqjE+6x+kuPLsiB5EpvB+ZMJ/3ptXX/AFHDfrAzZYvbeB+vGR7iD94DRLsc9JfYzXRtag12A3dmGCqxQhwAagA9ifHOo7M7Tx9oQ8THdA1vzvY9Ce91uo08sB4ZJvmxaHYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//0/v5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdir5o1a3+q3txbdkldR8gxpnhvaGHwc04d0iPtexwT44A+QZ1+W9xxuLm1/njV/+BNP+Ns6z2IzVknDvAP8ApTX++dZ2xD0g+f3/ANj13PRnQuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV5d+ZVv8NpdDsXQ/TQj+OcF7b4dsc/ePuI/S7vsef1D3F5fbzG3lSdeqMGH0GucHhyeHISHQg/J3U48Qp9PqwcB13BFRnvEZcQsPFkUuwodir5682W/1bVrpPF+f/BgN/HPG/aHD4WryDvN/6YcX6Xq9DPixR91fLZD6Hrc2gztdWqq5ZChD1pSoPYjfbKOyu1Z9nTM4AGxRBvvB6EdzPU6YZxRZxB+ZTDa5tAfdJKfgR/HOrxe3B/jx/KX6CP0utl2P3S+xN4fzE059po5oz8lI/A1/DNji9s9PL6hIfAH9P6HHl2TkHIgptB5y0efYXIU+Dqw/EimbHF7TaTJ/HXvBH6KaJdn5Y9PuTeDV7G5/uLmFz4CRSfurmxxdo4Mv0zifdIfrceWCceYPyTAEHcdMzQbam8VdirsVdirsVdirsVdirsVdirsVYr5h8122hqYVpLdkbRg9Pdj2+XU/jnP9s+0GPs8cI9U/5vd5y7vdzP2udpNDLPvyHf8AqeJalqdzq0xur5y7noOwHgB2GeW63XZNZPjyGz9g8gOj0eHDHEKissNPuNTmW1skLyN2HQDxJ7DI6TR5NXMQxiyfxZ7gnLljiFy2e1eXPKNvooFxPSW8/n7L7KP49flnqHYvs5j0A45eqff0H9X9fP3PO6vXyzbDYff72YZ0jr3Yq7FXYq7FWPa95ktdCj/fHnOw+CJTufc+A9/uzTdrdt4uzo+reR5RHP49w8/lbl6XRyznbl3vD9X1q61qb6xetUD7KD7Kj2H8c8r7R7Ty6+fFkPuHQe78W9Jg08cIqKBtbWa9lW2tUMkrGgVeuYmDTzzyEICyeQDbOYgLOweyeW/JcOl8bzUaS3fUDqqfLxPv93jnpnYnsxDSVky1Kf8AsY/rPn8u957WdonL6Y7D7SzvOsdY7FXYq7FXYq7FXYq7FXYqoTW0NxtPGjj/AClB/XlWTBDJ9QB94BZRmY8jSUz+WdKuP7y0iH+qvH/iNM12XsLS5OeOPwHD91N8dbkjykfv+9KJvIWky/3ayR/6jk/8Srmuy+yOknyEo+4/8VbkR7UyjuPw/UlE/wCW0Df7zXTr/rqG/VxzXZfYjGfomR7wD93C3x7Yl1A/HzSif8uLxf8AeeeJ/wDW5L+oHNbl9icw+icT77H6C5Ee14HmClM3kfV4fswrIP8AIdf4kHNdl9lNXDlEH3EfpIb49pYj1r4JRPoGpW/97aTAeIQkfeK5rsvY+pxfVjl8ifuciOqxy5SHzSkgqSrChGxBzXEVsW96p+W1xVbq1PYo4+moP6hnoHsRm2yQ9x+8H9Do+2I/Sfe9RzvXSuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2Kv8A/9T7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq8D862/oavOR0kCOPpUV/GueRe1GHw9XLzo/MD9NvUdnT4sQ8tlTyNcehq8S9pFdD/wADX9YyXspm8PVxH84EfZf3hHaUOLEfKi94z1t5h2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KvMPzA1a0mhXS4253KSBzx3C0BFCfHfpnB+2HaGKcBgBuQle3TYjfz35fN3XZWCQPGeVPKM8+d4+j9AuPrWm2s3UmFAfmBQ/iM9s7IzeLpscv6I+YFF5HVQ4ckh5lN82LjuxV5n5v8qXuq3n17T1VlMahgWAPIV8famcL7R+z+bWZvFxAEUAd6Ni+/wAqdzoNdDFDhl3sFn8q6tb/AG7SQ/6lH/4iTnKZfZ/V4+eM/Cpf7m3Zx12KX8Q+770omsri2/3ohkj/ANdSP15rsulyYvriR7wR97fHJGXIgobKGbsVdiqtDczW+8Ejof8AJYj9WW4888f0kj3EhjKAlzFpvD5n1W3/ALu7lP8ArHl/xKubDF27qsfLJL4ni/3VtEtFjlziPu+5N4PPurRf3jRy/wCugH/EaZssXtdq4czGXvH/ABNOPLsvEe8fH9abQfmTOv8AvRao3+oxX9YObHF7b5B9cAfcSPv4miXY8ehP4+SbwfmPZt/vRBKn+rxb+IzY4vbbCfrhIe6j+kOPLsiY5EJvB540ib7UzRnwdG/gCM2WL2q0k+ciPeD+gFol2blHS/im8Ov6bcf3V3CT4FwD9xzY4u19Nl+nJH5gfe48tLkjzifkmiSLIOUbBh4g1zPjMTFg20kEc1+SQ7FWiQo5NsB1OAmleY+ZPPIj5WOiEFujTdh/q+Pz+7xzhe2/asRvHpufWf8AxP6/l3u60fZl+rJ8v1vKndpGMkhLMxqSTUk559KRkbO5LvAK2DIdA8tXWuvWMenbA0aUjb5DxP8Amc3PZHYeXtGW20esj9w7z+C4mq1kcA33Pc9v0nR7XRofq9klP5mO7MfEnPVOz+zcWhhwYx7z1PvP4DzefUSzG5Jpme0OxV2KuxV2KvPPMnneOx5WWkkSXHRpOqp8vE/h+rON7b9qY6e8eDeXWXSPu7z9g8+TttH2aZ+qew7upeQzzyXMjT3DF5GNWZjUk55vlyyyyMpGyeZLv4xERQTXRdAutcl9O1WkYPxyN9lf6n2zY9l9kZe0JVAbDnI8h+3yaNTqo4BZ+T3HRNAtdCi9O1WshHxyN9pv6D2z1TsvsfF2fGoDc85Hmf1Dyea1OqlnNnl3J3m1cZ2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV87+aLf6tqt3H4yF/8Ag/i/jnjHb2HwtVkH9K/9N6v0vWaKfFjifL7tk8/L249LU2hPSWJh9IIP6gc23sbm4NSY/wA6J+yj+txu1oXjvuL2zPUXnHYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//1fv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirx78x7fhd29z/PEV/4E1/42zzb22w1lhPvjX+lP/HnoOyJXEjz+/8AsYbotx9Vv7a47LMhPyrv+Gcz2Xm8HUQl3SHyvf7HYamHFAjyL6Tz29492KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KrJJFiUyysFRRUkmgA98jOYgLkaA6lIF7B5P5k88tNysdFJWPo03Qn/AFfAe/X5Z57237Vmd49NsOsup/q93v591O90fZlerJ8v1vNCa7nrnDE27hlnl3ynca2RPJWK0B3cjdvZR/Hp+rOh7F9nsmvPEfTDv7/6v6+Q+xwdXro4Nhue79b3CxsotOgSytRxijFFBNffPVNLpYaaAxw2A5PNZMhyHiPMorMhg7FXYq7FXYqgZ9Ms7n/ei3if/WRT+sZi5dDhy/XCJ94B/Q2RzSjyJHxSmbyhpE/2rVVP+QWX9RGa3L7OaTJzgB7iR9xciOvyx6pRN+XumybxNNGfZgR+I/jmuy+xuml9JkPiD94/S3x7WyDnRSif8tR1t7v6Hj/iD/DNdl9h/wCZk+cf0g/ociPbHfH7Uon/AC71GPeGSGQf6xB/EU/HNdl9jNRH6TE/Ej7x+lvj2tjPMEJRN5O1eDc2xYeKMrfqNc1uX2a1eP8Agv3EH7jbkR7QxS6/elE+lXtt/vRbTJ7sjAfqzXZez82L6oSHvif1N8c8JciPmgOmxzEbXYq7FVySNGeUbFT4g0yUZmBsGkEA800g1/Urf+6u5gPAuSPuO2Z+LtfU4vpyS+ZP3tMtLjlziPkm8PnjV4ftTLIPB0X+ABzY4varVw5yB94H6AHHl2biPSvio6t5u1DWIhazlY4v2hGCOXzqT93TKu0faPUa2HBKgOojYv37n5cmWDQQwmxufPoxjNE5r0Xy35He743usApB1WLozfPwH4/LO07E9lZZ6yajaPSPU+/uH2+51Os7SEPTDc9/c9dhhS3RYYFCRqKKqigAz0bHjjjiIxFAcgHQSkZGyqZNDsVdirsVULm5itI2uLlwkSipZjQDKs2eOGJnMgAcyWUIGZobl475k86y6lys9MJitehboz/0Ht9/hnmvbftRLVXjw3GHU/xS/UPLn39z0Gj7OGP1T3P2BgWci7RnPlvyZNqvG81CsVp1A6M/y8B7/d451fYnsxPWVky3GH2y93cPP5d7rdZ2iMXpjufsD2W1tIbKJba0QRxKKBVz0zT6eGCIhAAAdA89OZmbluURlzB2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KvEvzBt/S1MSjpLErfSCV/gM8t9scPBqeL+dEH5WP0B6Tsqd467ikvlW4+ratayeMnD/AIMcf45q+wM3havGfOv9N6f0uRrocWKQ8vu3fQ+ezPJuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2Kv/9b7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq86/Me352dvc/ySlfoZa/wzi/bbDeGE+6Vf6Yf8ddv2RKpEeX3f2vHgaGo655sDTv309Zz/WoIrkdJEV/+CFc9302XxccZ94B+Yt4zJHhkR3FEZcwdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdiqXanqttpEJur5+K9h3Y+AHfMLXdoY9FDjyGh9p8gG3DglmNReJeYfNNzrrGP+6tQfhjB6+7HufwGeW9s9v5O0DX0w6R/TLvP2D7XpNJoo4N+Z7/ANTGFUsQqipOwAzQgEmg5pNPUPLfkXlxvtbFB1WD/mv+n3+Gd72J7KXWTUj3Q/4r/ifn3Ol1naf8OP5/q/W9TVVQBEACgUAGwAzv4xERQdITa7Ch2KuxV2KuxV2KuxV2KuxV2KuxV2KuxVDzWkFxtcRJJ/rKD+vKcunhl+uIPvALKMzHkaSmfyvpVx/eWkQ/1Bw/4jTNdl7B0uTnjj8PT/uaciOtyx5SP3/elE/kHSpf7sSx/wCo9f8AiVc12X2Q0s+XFH3H/irb49qZRzo/D9SUT/ltC3+8106/66Bv1EZrsvsRA/RkI94B+4hyI9sHrH7Uom/Li9X/AHnnhf8A1uSn9RzW5fYrMPplE++x+gt8e14HmClE3kjV4ekIceKOv8SDmuy+yurh/DfuI/SQXIj2liPWvgUsPl3U1cRG0m5MaD4DT7+mYJ7F1IPD4ct/I18+Td+bx1fEPm9S8t+S4dL43mo0lu+oHVU+Xiff7vHO+7E9mIaSsmWpT/2Mf1nz+Xe6TWdonL6Y7D7SzvOsdY7FXYq7FXYqk2s67a6HF6123xn7EY+03y9vfNZ2n2ti7PjxZDv0iOZ/He5Gn00s5qPzeH655hutdk53J4xKfgiX7I/qffPK+1e2cvaErnsByiOQ/WfP7npdNpI4Btz70mihed1hgUvIxoqqKknNZjxyyERiLJ5AORKQiLL1zy35HS043usAPN1WLqq/PxP4fPPRew/ZUYayajeXSPQe/vP2e90Os7SM/TDYd70bO1dQ7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXlv5lW+1pdDxdD+BH8c4H23w7Y5+8fcR+l3fY8/qHuLzG3mNvLHcL1RlYfQa5wmHJ4UxIdCD8i7mceIEd76fVg4DLuCKjPeImxYeLIpvCrsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/1/v5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirFfOtv6+kT06pxcfQwr+Fc5/2ow+JpJeVH5EfotzuzpcOUebwPPInqH0H5SuPrOkWr91Qp/wAASv8ADPY/Z3N4ukge4V/pSR+h5TXw4cp+fzZHm6cR2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxVivmHzXbaGphWkt2RtGD092Pb5dT+Oc/2z7QY+zxwj1T/m93nLu93M/a52k0Ms+/Id/wCp4lqWp3OrTG6vnLueg7AeAHYZ5brddk1k+PIbP2DyA6PR4cMcQqKyw0+41OYWtkheQ9h0A8SewyOk0eTVzEMYsn8We4Jy5Y4hctntXlzyjb6KBcT0lvP56bL7KP49flnqHYvs5j0Hrl6p9/Qf1f18/c87q9fLNsNh9/vZhnSOvdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVYR5k85Q6TytLGkt30P8qfPxPt9+ct237TQ0V48fqn9kff5+Xzdlo+zzl9Uth97xm7vJr+Vrq8cySt1Y/59M8x1GpnqJGeQ2T1L0WPGMYqOwRWlaPdazMLaySp/aY7Ko8ScyOz+zcuunwYx7z0HvP4LXn1EcIuT2/QPLNroSckHqXJHxSkb/IeA/wAznqnZHYWLs4WN5dZH7h3D8F5vVayWc77DuZJm7cN2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxVhHn+39bSvV/31KjffVf45y3thh49LxfzZA/fH9Lsuyp1krvB/W8Qzyt6R9IaDcfWtOtZ+pMKA/MCh/HPbOyM3i6fHL+iPmBR+15DVQ4ckh5lNs2LQ7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX/9D7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYqgNVt/rVlcW3d4nUfMqaZh9oYfGwzh3xI+xtwS4Jg9xD5ozw57F7R+Xdx6mnSQHrHMfuYA/rrnp3sZm4tOY90j8iAfvt53taNZAe8M+zr3VuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KtEhRybYDqcBNblXmPmTzyI+VjohBbo03Yf6vj8/u8c4Xtv2rEbx6Y79Z/wDE/r+Xe7rR9mX6sny/W8qd2kYySEszGpJNSTnn0pGRs7ku8ArYMh0Dyzda69Yx6dsDRpSNvkPE/wCZzc9kdh5e0ZbbR6yP6O8/guJqtZHAN9z3Pb9J0e10aH6vZJT+ZjuzHxJz1Ts/s3FoYcGMe89T7z+A83n1EsxuSaZntDsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVWSypChlmYKiipZjQAe5yE5iAMpGgOZKYxMjQeS+ZPPLXHKx0UlIujTdGb/V8B79flnnnbftWct49PsOsup/q9w8+fud7o+zBH1ZOfd+t5t13OcQ7hl3lzylca2RcTVis67uRu3so/j0+edH2L7O5NeeOXph39T/V/Xy97gavXxwbDc/jm9rsNPt9MhFrZIEjHh1J8Se5z1DSaPHpIcGMUPxue8vOZcsspuW6NzKa3Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYqkfmW3+s6Xdxdf3TMPmvxfwzVduYfF0uSP8ARJ/0vq/Q5Ojlw5Inz+/Z8654u9a918iXHraTGneJ3T8eX8c9Y9ks3iaQD+aSPtv9LzPacOHKfMA/oZjnSuvdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdir//R+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV8yahb/Vbqe1/33I6fcSM8K1mHwcsod0iPkaezxT44g94D0L8trikt1an9pUcf7EkH9YzsvYjNUskO8A/Kx+l1PbEdon3vWc9DdE7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FUJfX0GnQtdXriONe5/UB3OY+q1cNLAzyGgPxt3lsx4pZDUdy8W8x+b59ZJtrasVn/L+0/+t/T9eeX9t+0k9d6IemHd1l/W/V970Wj0EcO53P3e5huc07B6L5b8jvd8b3WAUg6rF0Zvn4D8flnadieyss1ZNRtHpHqff3D7fc6nWdpCHphue/ueuwwpbosMChI1FFVRQAZ6NjxxxxEYigOQDoJSMjZVMmh2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KpbqmrW2jwm5vn4j9lR9pj4AZg6/tHFoYceQ13DqfID8ebdgwSzGovEfMHmi511+Dfu7UH4YgfxbxOeWdsdvZe0DR2h0j+k95+wPSaXRRwDvPexpVLkIgJYmgA6k5pIxMjQcwmnqflvyLTjfa4PdYP8Amv8Ap9/hnfdieyfLJqR7of8AFf8AE/PudJrO0/4cfz/V+t6iqhAFUAACgA7Z3oAAoOkJtvCrsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdiqnLGJkaF/sspU/IimQyQE4mJ6ikxNG3zBIhidon+0pIPzGeDzgYEg9NntAbFvV/wAtrjlDdWp/ZdHH+yBB/VnoPsRmuE4dxB+Yr9Do+2Ibg+8PTM7p0zsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9L7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXz/wCcbf6vq9yB0Yq4/wBkoJ/HPH/aXD4Wrn50fmAfveq7PlxYgjPIdx6OrJH/AL9jdPw5fwzJ9ks3h6sD+cCP99+hr7UjxYr7iP1fpe6Z6u8y7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYqx7XvMlroUf7487gj4IlO59z4D3+7NN2v23i7Oj6t5HlEc/j3Dz+VuXpdHLOduXe8P1fWrrWpvrF61QPsoPsqPYfxzyvtHtPLr58WQ+4dB7vxb0mDTxwiooG1tZr2Vba1QySsaBVzEwaeeeQhAEk9A2zmICzsHsvlvyXDpfG81Ckt31A6qny8T7/AHeOemdiezENJWTLUp/7GP6z5/Lvee1naJy+mOw+0s6zrHWOxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KsT8xebLfRAYI6S3ZGyA7L7sf4df15z3bXtDj7PHCPVPu7v636uZ+1ztJoZZ9zsO/9TxPUNSuNUmN1fOXc/cB4Adhnlus1uTWT48hs/d5DuD0mLDHEKi1p+nXGqTC1skLyH7gPEnsMdHosmrnwYxZ+7zPcFy5o4hcntnl3ylb6IBPLSW8I3cjZfZR/Hr8umeo9i+zuPQDil6p9/Qf1f18/dyec1evln2Gw7v1stzonAdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdir5z8x2/1bU7uLoPVZh8m+IfrzxXtrD4WpyR/pE/Pf9L12klxY4nyZL+Xdx6eoSQHpJCfvUg/qrm89jM3DqJR74/aCP0W4fa0bgD3F7PnpzzrsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/T+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV41+Y1vwvobgdJIqfSpP8CM8z9tMPDnjPvj9xP6w9D2RO4EdxYr5fuPqupWs3QCVAfkTQ/gc5/sfN4Wpxy/pD5E0XO1UOLHIeRfR+e2PIOxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV555k87x2PKy0kiS46NJ1VPl4n8Pn0zje2/amOnvHg3l1l0j7u8/YPPk7bR9mmfqnsO7qXkM88lzI09wxeRjVmY1JOeb5csssjKRsnmS7+MREUE10XQLrXJfTtVpGD8cjfZX+p9s2PZfZGXtCVQGw5yPIft8mjU6qOAWfk9x0TQLXQovTtVrIR8cjfab+g9s9U7L7IxdnxqA3POR5n9Q8nmtTqpZzZ+Sd5tXGdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVQl+JGtZhASspjfgR1DUND9+Y+sEjilwmjwmj51s2Yq4hfKw+ZWZnYu5JYmpJ3JOeFykZGzzeyApkPl7y3Pr8hEZCQIR6kh7ewHc5uexuxJ9pS22iOZ/QB1LiavWR04359A9x0rSLbR4RbWKcR+0x3Zj4k56roOzsWhhwYxXeep95/Hk81nzyzG5Jnmc0uxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KvDvP1v6OqmT/fsaP93w/wAM8q9r8PBqr/nRB/3v6Hpey53jruJ/X+lLvKNx9X1e1fszFD/sgR+s5hezmbwtXA95r/TAhu18eLEfxyfQWexPKOxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV//9T7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXmv5k2/K3trr+SRk/4IV/41zh/bfDeOE+4kf6YX/vXcdjz9RHlfy/teSIxRg67EGo+jPO4yMTYd8Rb1aD8yoztc2jD3RwfwIGeg4vbeJ+vGR7jf3gOjl2OekvsTeD8wNLl/vPVj/1kr/xEnNji9sNLPnxR94/US48uysg5Ufim8HmvSbj7F3GP9eq/8SAzY4vaDSZOWQfG4/7oBolocsf4T9/3JvDfW1z/ALzzRyf6jg/qzZYtVjy/RIH3EH7nHljlHmCPgisvYOxV2KuxV2KuxV2KuxV2KuxV2KuxVQubmK0ja4unCRKKlmNAMqz544ImcyABzJZQgZmhuXjvmTzrLqXKy0ysVr0LdGf+g9vv8M817b9qJaq8eG4w6n+KX6h5fPueg0fZwx+qe5+wMCzkXaM58t+TJtU43moVitOoHRn+XgPf7vHOr7E9mJ6ysmW4w+2Xu7h5/LvdbrO0Ri9Mdz9gey2trDZRLbWiCOJRQKuemafTwwREIAADoHnpzMzZ3KIy5g7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq+ZL+3+q3U1r/AL7kdPuJGeFazD4OWUO6RHyNPZ4p8cQe8B6H+W1xSS6tT+0qOPoJB/WM7L2IzVLJDvAPysfpDqe2IbRPvD1jPQ3ROxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV5T+ZNvR7W6HcOh+ihH6znn3tvh3xz94+4j7y7zsee0h7i84sp/qtxFcj/dciv/wJrnFaXL4OSM+4g/I27fJHiiR3h9O9dxnuzxjsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf//V+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2Ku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rHde8y2uhJ+9PO4I+CJTufc+A/zGaXtftzF2dH1byPKI5/HuH4Dl6XRyznbYd7xDVtZutam+sXrVp9lB9lR4AZ5X2j2nl18+PIfcOg9w/BelwaeOEVFBWtpNeyrbWiGSVjQKuY2n089RIQgCSegbJ5BAXLYPZfLfkyHSuN5qFJbvqB1VPl4n3+7xz0zsT2Yho6yZalP7I+7vPn8u957WdonL6Y7D7SznOrdY7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FWM+cbf6xpFyo6qFcf7FgT+GaL2lw+LpJjuo/Ig/c5vZ8+HKPk+f88fepe/8Ak64+saRbE9UDIf8AYsQPwpnsHs1m8XSQ8rHyJ/RTy3aEOHKfmyfN64TsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/1fv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVeMfmLb+nqEVwOkkI+9Sf4UzzH20w8OojLvj9oJ/RT0XZM7gR3FjPl24+ranaS9B6qqfkxof15o+xc3hanHL+kB89v0uZq4cWOQ8n0bntTyLsVdirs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Oed+2+Gpwn3gj5G/0u+7HlsR7vx9jANNuPql3Bc/77lRvuIOcfoc3g5YT7pA/Iu0zQ44kd4L6Zz3R412Koa8g+tQS2x6SIyf8EKZTqcXi45Q7wR8xTPHLhkD3F8xEU2PXPCCKezdirasVPJTQ+IxBI3CkWmUGtahbf3F1Mo8BI1PurTM7F2nnxfTOQ/zi0y08JcwPkm0HnTWIdvrHMeDop/Glc2OL2o1eP8Ajv3gH9FtEuzsUun2lN4PzFv02nihcewZT+s/qzY4vbTPH6oxPzH6f0OPLsiB5EpvB+ZUZ2ubRh7o4P4EDNli9t4n68ZHulf3gNEuxz0l9ibwfmBpcv8AeerH/rJX/iJObHF7Y6WfPiHvH6iXHl2VkHKj8U3g816TcfYukH+vVf8AiQGbHF7Q6TJyyD43H7wGiWhyx/hP3/cm8N9bXP8AvPNHJ/qOD+o5scWrx5folE+4g/c48sUo8wR8EVmQwdirsVdirsVdirsVYb5j83waMDbW1Jbz+X9lP9b+n6s5rtv2kx6H0Q9U+7pH+t+rn7nYaPQSzbnYff7ni19fz6lM11euZJG7nt7Adhnl+q1eTVTM8hsn8bdwejx4o4xUdlXTNLudXmFrYoWbueyjxJ7DLNDoMmtnwYxZ+weZLHNnjhFye3eXvK1toSiXaW6I+KQjp7KOw/E56n2N2Bj7PF/VPrL9Ee77z9jzer1ss+3Id362UZvnCdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9X7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq+evNlv8AVtWuk7F+f/BgN/HPG/aHD4WryDvN/wCmAP6Xq9DPixR91fLZNvy/uPR1T0v9+xOv0ijfwzYex+bg1XD/ADokfdL9DR2rG8d9xH6nt+eqPNuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KoK/1C30yE3V64SMePUnwA7nMXWazHpIceQ0PxsO8tmLFLKai8O8zeZn1+RVVPTtoySin7Rr3J/gPxzyrt3tyXaUgAKiOQ6+8/q+96XR6Macd5PNi/XYZoXNfTdhI0trDLKCrtGhYEUIJAqDnuukmZ4oylsTEE3308blFSIHeUXmQ1uxVJZ/LumXJJmtIqnqQoU/eKZrM3Yumy/Vjj8BX3U5EdXkjykUon8iaRL9iN4/8AUc/8bVzW5fZLST5Aj3E/ptyI9p5R1v4JRP8Alvat/vPcyJ/rqG/VxzXZfYjEfonIe8A/dwuRHtiXUD8fNKJ/y3ul/wB57mJ/9YMv6uWa3L7E5R9E4n3gj/im+PbEeoP4+SUT+RNXi+xGkn+o4/42pmuy+yerhyAPuI/TTkR7TxHrXwSify7qdv8A3lpN81QsPwrmuy9i6nHzxy+Av7rb46vHLlIJVJDJCeMyMh8GBH68188Use0gR7xTeJCXJTyCXYq7FUZBqN3bf7zzyx/6rsP1HMnFrcuL6JyHuJDXLDGXMA/BN4PN2rwfYumI/wAsK36wc2OL2j1ePlM/Gj94LRLQYpdP0JvB+YWpx7SrDIPdSD+BGbHF7ZamP1CJ94P6CHHl2TjPKwm8P5lN0uLQH3SSn4EfxzZYvbg/x4/lL9BH6WiXY/dL7E3h/MTTn2mjmjPyBH4Gv4ZscXtnp5fUJD4A/p/Q48uycg5EFN4fOWkT7C5CnwdWH4kUzY4vabSZP4694I/RTRLs/LHp9zD/ADJ56MnKx0QkL0afuf8AV8Pn93jnN9t+1ZlePTHbrP8A4n9fy73YaPsyvVk+X63mBJYlmNSepzhCb3LuWU+XvKtzrjCZqxWgO8hHX2Ud/n0H4Zv+xvZ/J2geI+mHWXf5R7/fyH2OFq9dHBtzPd+t7dpumW2kwi1sUCIOp7sfEnuc9S0Wgx6OHBjFD7T5k9Xm82aWU3JH5mNTsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf//W+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KvFfzDt/T1FJx0khU/SCR+qmeX+2eHh1Al/OiPmCR91PR9kzvHXcWP8Alm4+raraS9P3oX/gvh/jmn7DzeFqscv6QH+m9P6XK1kOLHIeX3bvorPaHknYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYqxvX/M1roScXPqXJHwxA7/M+AzSdr9u4uzhR3l0iPvPcPwHM0uilnPcO94hqusXWszfWb16n9lRsqjwAzyvtDtLLrp8eQ+4dB7g9Jg08cIqKFtLOa/lW1s0MkrdAP8+mY+m009RIQxiyegZ5Mgxi5bB7N5b8mw6Txu72kt31H8qfLxPv92endiezMNFWTJ6p/ZH3efn8nntZ2gcvpjsPvZvnUutdirsVdirsVdirsVdirsVWsoccXAI8DgMRLYpBpLZ9E0+4/vrWFj48Fr99K5g5eytPl+qET/mj726OpnHlI/NKJ/JWjzbiDgfFHYfhWma7L7L6Sf8ABXuJ/XTfHtHLHr9gSif8ubF94JpkPuVYfqH681uX2KwS+mUh8j+gN8e15jmAlE/5bSj/AHmulb2dCP1E5rsvsRIfRkB94r7iXIj2wOsftSif8v8AVYv7v0pP9V6f8SAzXZfY/VQ5cMvcf1gN8e1cZ52Ph+pKZ/KurW/27SQ/6lH/AOIk5rsvs/q8fPGfh6v9zbkR12KX8Q+770omsri2/wB6IpI/9dSP15rsulyYvriR7wR97fHJGXIgobKGbsVcAWNBuTiBavTvLfkYycb7WwQvVYe5/wBbw+X3+Gd12J7KGVZNSKHSH/Fd3u+fc6bWdp16cfz/AFPVkRY1EcYCqooABQAZ6DGIiKGwDoyb3K7JIdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf//X+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KvMPzJt6x2t0P2WdD9IBH6jnCe2+G4459xI+dH9Bd12PPeQ9xeWQyGGRZk+0jBh8wa5wGOZhISHQ38ndyHEKfT8biVVkT7LAEfI57xCQmAR1eLIo0vySHYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq848yeeEteVloxDzdGl6qvy8T+Hzziu2/aoYbx6feXWXQe7vP2e92+j7NM/VPl3PJJZXndppmLyMaszGpJzzrJklkJlI2TzJd9GIiKCc6H5eutdk4W44wqfjlb7I/qfbNn2V2Nl7QlUNgOcjyH6z5fc4+p1ccA359z3DRtCtdDi9G0X4z9uQ/ab5+3tnqnZnZOLs+PDjG/Unmfx3PNajUyzm5fJOc2bjuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxVAz6ZZ3P+9FvE/wDrIp/WMxcuhw5frhE+8A/obY5pR5Ej4pRN5Q0if7Vqqn/ILL+ojNbl9nNJk5wA9xI+4t8dflj1b03ynp2lTfW7aMmT9kueXH5e/vh0Ps9p9HPxIDfpZuvd+tc2uyZRwk/Jkmbtw3Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//0Pv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirDPPtv62ktJ/vqRH/Hj/HOY9rsPHpCf5pB/wB7/vnY9lz4ctd4P6/0PDM8pelfRnl24+s6ZaS9T6Sqfmo4n9We1di5vF02OX9ED5bfoeR1cOHJIeadZs3HdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdiqHuruGyia5u3EcSipZsp1Gohp4mczQHUs4YzM1HcvGvMnnObVeVnp9YrToT0Z/n4D2+/PM+2/aaesvHiuMPtl7+4eXz7nodH2cMXqlufsDBs5R2TPfLfkqXUuN7qYMVr1C9Gf+g9/u8c67sT2XlqqyZrjDoP4pfqHnzPTvdXrO0Rj9MNz9gexW9tFaRrb2yBIlFAqigGelYcEcMRCAAA5APPzmZmzuVfLWLsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsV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dirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/V+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV5Z+ZVv8A7yXQ/wAtD+BH8c4H23w/3c/ePuI/S7vsef1D3F5cjtEwkjJV1III2II6EZwMZGBsbEcndkXsWQQebdXg+xdOf9cBv+JA5ucXtFq8fKZ+NH7wXEloMUv4f0JvD+YWpx7SrDIP8pSD+BGbHF7Y6mHMRPvB/QQ0S7KxnlYTeD8ymG1xaA+6SU/Ag/rzY4vbg/x4/lL9BH6XHl2P3S+xN4fzE099po5kPyUj9dfwzZYvbTTy+qMh8Af0/oaJdkzHIgpvD5z0efYXAU+Dqw/GlM2OL2m0mT+OveCP0U48uzssen3JvBq9jc/3FzC58BItfurmxxdpYMv0zif84fraJaeceYPyTAEEVG4zMBtpbwq7FXYq7FXYq7FXYq7FXYqw/wAx+brfRQba3pLefy9l/wBb+nX5ZzfbXtHj0Hoj6p93SP8AW/Vz9zsNJoJZtzsPv9zxW/v7jUpmur1y8jdz2HgB2GeX6vWZNVMzyGyfxQ7g9FixRxCo7L9N0y51aYWtihdz1PZR4k9hktFoMmsnwYxZ+weZPRGbNHELk9t8veVbbQ1ErUluyN5COnso7fPqfwz1Lsb2fx9njiPqn1l3eUe738z9jzmr10s+3Id362VZ0DguxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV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sVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdiqCn020uf96LeKT/AFkU/rGYuXQ4sv1wifeAWyOaUeRI+KUTeUdIn+1aqD/kFl/URmuy+zmkyc4Ae4kfcXIjr8seqUTfl7pkm8TTRn2YEfiDmuy+xuml9JkPiD94b49rZBzopRN+Wo6292R7PH/EH+Ga3L7Dj+DJ84/pB/Q5Ee2O+P2pRP8Al3qMe8MkMg/1iD+Ip+Oa7L7GaiP0mJ+JH6P0t8e1sZ5ghKJvJurwbm2LDxRlb8Aa5rsvs1q8f8F+4g/ptyI9oYpdfvSmbSb62/3otpkHi0bAfqzXZezs+L6oSHvif1N8c8JciPml5FNjmG2uxV2KrkkaM8o2KnxBphjMxNg0pF80ZJqd5LGbaW4laI9UZ2I+4nMmevzTjwSnIjuJJHytrGGINgC/cgQCTQdcxQLbHpnlvyM03G+1sFU6rD0J/wBbwHt18aZ3PYnsoZ1k1Ow6Q6n+t3e7n306bWdp16cfz/U9XjjWJRHEAqKKAAUAHtnoUICAoCgOgdGTe5X5JDsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9D7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FVCa1huNriNH/ANZQf15Vk08Mv1AH3gFlGZjyNJRP5Y0q4/vLSIf6o4/8Rpmuy9g6XJzxx+A4f9zTkR1uSPKR+/70on8g6TL/AHayRf6j1/4lXNbl9kNLPkJR9x/4q2+PamUc6Pw/UlM/5bQN/vPdOv8AroG/URmuy+xED9EyPeAfuMXIj2wesR8/7Uom/Li9X/eeeJ/9bkv8Dmuy+xWYfRKJ99j9Bb49rwPMFl3lzydBo/G6u6S3nj+yn+r7+/6s6PsT2ahoank9U/sj7vPz+VOBrO0Dm2jsPv8AezTOndc7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//0fv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9L7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//T+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV//1Pv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9X7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//W+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV//1/v5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9D7+Yq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FXYq7FX//R+/mKuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV2KuxV//0vv5irsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVdirsVf/9kKZW5kc3RyZWFtCmVuZG9iagoyMyAwIG9iago8PC9UeXBlL1hPYmplY3QvU3VidHlwZS9JbWFnZS9XaWR0aCAxODQyL0hlaWdodCA1OTIvQ29sb3JTcGFjZS9EZXZpY2VSR0IvQml0c1BlckNvbXBvbmVudCA4L1NNYXNrIDMzIDAgUi9MZW5ndGggMTgyMjQvRmlsdGVyL0ZsYXRlRGVjb2RlPj5zdHJlYW0KeJzt2u1xYz22rdk2oP+0Add/e45F2VGVt96jUqYkfmzyARbGiOkAsSZ2AAj++gXwh//5f/4VAAAAAADe4PeTrIdZAAAAAIA3+Pgk62EWAAAAAOCl/nyS9SoLAAAAAPAif32S9TALAAAAAPAi37zKepgFAAAAALjW90+yHmYBAAAAAC50y5OsV1kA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AH4Z9XzFPOYAAAAAAAAAAACKt9iKt9gAADgZ9cRPOVxuogAAAAAAirfYirfYjQE4AAAAHFiwAAAAKV0KZW5kb2JqCjI5IDAgb2JqCjw8L0FzY2VudCAxMjIxL0NhcEhlaWdodCA1OTIvRGVzY2VudCAtNzEwL0ZsYWdzIDM0L0ZvbnRCQm94Wy0xOTIgLTcxMCA3MDIgMTIyMV0vRm9udEZhbWlseShDb3VyaWVyIE5ldykvRm9udEZpbGUyIDM1IDAgUi9Gb250TmFtZS9YUENJVk8rQ291cmllck5ld1BTLUJvbGRNVC9Gb250U3RyZXRjaC9Ob3JtYWwvRm9udFdlaWdodCA3MDAvSXRhbGljQW5nbGUgMC9TdGVtViAxMDAvVHlwZS9Gb250RGVzY3JpcHRvci9YSGVpZ2h0IDQ0Mz4+CmVuZG9iagozMCAwIG9iago8PC9Bc2NlbnQgMTA0MC9DYXBIZWlnaHQgNzE2L0Rlc2NlbnQgLTMyNS9GbGFncyAzMi9Gb250QkJveFstNjY1IC0zMjUgMjAwMCAxMDQwXS9Gb250RmFtaWx5KEFyaWFsKS9Gb250RmlsZTIgMzYgMCBSL0ZvbnROYW1lL0RERVNCQytBcmlhbE1UL0ZvbnRTdHJldGNoL05vcm1hbC9Gb250V2VpZ2h0IDQwMC9JdGFsaWNBbmdsZSAwL1N0ZW1WIDg4L1R5cGUvRm9udERlc2NyaXB0b3IvWEhlaWdodCA1MTk+PgplbmRvYmoKMzEgMCBvYmoKPDwvQXNjZW50IDEwNTYvQ2FwSGVpZ2h0IDcxNi9EZXNjZW50IC0zNzYvRmxhZ3MgMzIvRm9udEJCb3hbLTYyOCAtMzc2IDIwMDAgMTA1Nl0vRm9udEZhbWlseShBcmlhbCkvRm9udEZpbGUyIDM3IDAgUi9Gb250TmFtZS9KTUJDSFErQXJpYWwtQm9sZE1UL0ZvbnRTdHJldGNoL05vcm1hbC9Gb250V2VpZ2h0IDcwMC9JdGFsaWNBbmdsZSAwL1N0ZW1WIDEzNi9UeXBlL0ZvbnREZXNjcmlwdG9yL1hIZWlnaHQgNTE5Pj4KZW5kb2JqCjMyIDAgb2JqCjw8L1R5cGUvRm9udERlc2NyaXB0b3IvRm9udE5hbWUvQXJpYWwvRmxhZ3MgMzIvRm9udEJCb3hbLTY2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MDAnKT4+CmVuZG9iagp4cmVmCjAgNDAKMDAwMDAwMDAwMCA2NTUzNSBmIAowMDAwMDMxNTUyIDAwMDAwIG4gCjAwMDAwMDAwMTUgMDAwMDAgbiAKMDAwMDAwNDM3NCAwMDAwMCBuIAowMDAwMDA0NDYwIDAwMDAwIG4gCjAwMDAwMzEzMzUgMDAwMDAgbiAKMDAwMDAzMTQ2NCAwMDAwMCBuIAowMDAwMDAzMjYzIDAwMDAwIG4gCjAwMDAzOTg0NjkgMDAwMDAgbiAKMDAwMDAwNDE1NyAwMDAwMCBuIAowMDAwMDA0NTUxIDAwMDAwIG4gCjAwMDAwMzAxNzkgMDAwMDAgbiAKMDAwMDAzMDM2MSAwMDAwMCBuIAowMDAwMDMwNzkxIDAwMDAwIG4gCjAwMDAwMzQ0ODggMDAwMDAgbiAKMDAwMDAzNTY3NiAwMDAwMCBuIAowMDAwMDM2ODU5IDAwMDAwIG4gCjAwMDAwMzgwNDYgMDAwMDAgbiAKMDAwMDAzODEzNSAwMDAwMCBuIAowMDAwMDM5MTgyIDAwMDAwIG4gCjAwMDAwMzkyNzYgMDAwMDAgbiAKMDAwMDAzOTM2NiAwMDAwMCBuIAowMDAwMDM5NDU4IDAwMDAwIG4gCjAwMDAyMzM3MDggMDAwMDAgbiAKMDAwMDI1MjEwNCAwMDAwMCBuIAowMDAwMjg0OTA4IDAwMDAwIG4gCjAwMDAyODcxODMgMDAwMDAgbiAKMDAwMDI4NzIwOSAwMDAwMCBuIAowMDAwMjg3MjM1IDAwMDAwIG4gCjAwMDAyODgwNjcgMDAwMDAgbiAKMDAwMDI4ODMzMiAwMDAwMCBuIAowMDAwMjg4NTc5IDAwMDAwIG4gCjAwMDAyODg4MzIgMDAwMDAgbiAKMDAwMDI4ODk4OSAwMDAwMCBuIAowMDAwMzE0NzU4IDAwMDAwIG4gCjAwMDAzMTUyMDcgMDAwMDAgbiAKMDAwMDMzNjg0MyAwMDAwMCBuIAowMDAwMzcwNzM2IDAwMDAwIG4gCjAwMDAzOTg1MzIgMDAwMDAgbiAKMDAwMDM5ODU3OCAwMDAwMCBuIAp0cmFpbGVyCjw8L1NpemUgNDAvUm9vdCAzOCAwIFIvSW5mbyAzOSAwIFIvSUQgWzw3N2EzMDM1OTRiNTkxMjFmYjc4NDRjZWVjZmQxOTRlNj48YTk0ZWJkNTMxYmJjYTc2NjVhYTVlMTdlMWI2Mzc1N2Q+XT4+CnN0YXJ0eHJlZgozOTg3MTQKJSVFT0YK","serie":""}';
							
						$obj = json_decode($response);
						$status = $obj->{'status'};
						$folio = $obj->{'folio'};
						$result_folio = '{"respuesta":"'.$status.'|'.$folio.'"}';		
						$result_folio2 = '{"folio":"'.$folio.'"}';		
						
						if (strpos($result_folio, 'OK') !== false ){
							$conn2 = $this->conectarDBOracle('192.168.171.26');
							$stid2 = oci_parse($conn2, "	UPDATE RPS.DOCUMENT
														SET DOC_NO = $folio,
															TRACKING_NO = $folio,
															FISCAL_DOC_NO = $folio,
															MODIFIED_DATETIME = SYSDATE
														WHERE sid = '$doc_sid' 
														");
					
							$r2 = oci_execute($stid2);
							if (!$r2) {
								$e2 = oci_error($stid2);  // Para errores de oci_execute, pase el gestor de sentencia
								var_dump($e['message']);	
							}else {
								var_dump("Folio ".$folio." updateado en el sid ".$doc_sid);	
							}
						}	
					}

				}
				else
				{
					var_dump("No se encontraron registros ");
				}		

		} catch (Exception $e) {
			var_dump($e['message']);	
		}				
	}

	
	private function getNuevaBoletaPrism() 
	{  	

		try {
			//	var_dump("paso 1");
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select REPORTUSER.PROC_GEN_JSON_DTE_FROM_61(d.sid) TRAMA,to_char(d.sid) sid
											from rps.document d
											where UDF4_STRING = 'S'
											and rownum <= 200
										");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					foreach ($res as $col) {
						$mensaje = $col["TRAMA"];
						$doc_sid = $col["SID"];
						//var_dump($doc_sid);
						
						$curl_tci = curl_init();
						curl_setopt_array($curl_tci, array(
							CURLOPT_URL => 'http://192.168.171.26:8089/intbeflowPRISM/api/DTE',
							CURLOPT_RETURNTRANSFER => true,
							CURLOPT_ENCODING => '',
							CURLOPT_MAXREDIRS => 10,
							CURLOPT_TIMEOUT => 0,
							CURLOPT_FOLLOWLOCATION => true,
							CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							CURLOPT_CUSTOMREQUEST => 'POST',
							CURLOPT_POSTFIELDS => $mensaje,
							CURLOPT_HTTPHEADER => array(
								'Authorization: Basic SW50ZWdyYXRpb25QUkQ6ekFiTEVWYXFhNHl3RXlkR0QxOA==',
								'Content-Type: application/json'
							),
						));
						$response = curl_exec($curl_tci);
						curl_close($curl_tci);
							
						var_dump($response);	
						//var_dump("despues");	
							
						$obj = json_decode($response);
						$status = $obj->{'status'};
						$folio = $obj->{'folio'};
						$result_folio = '{"respuesta":"'.$status.'|'.$folio.'"}';		
						$result_folio2 = '{"folio":"'.$folio.'"}';		
						
						var_dump("Procesanddo SID ". $doc_sid." DTE -->".$folio);
						
						if (strpos($result_folio, 'OK') !== false ){
							
							$conn2 = $this->conectarDBOracle('192.168.171.26');
							$stid2 = oci_parse($conn2, "	UPDATE RPS.DOCUMENT
														SET UDF5_STRING = '$folio'
														WHERE sid = '$doc_sid' 
														");
					
							$r2 = oci_execute($stid2);
							if (!$r2) {
								$e2 = oci_error($stid2);  // Para errores de oci_execute, pase el gestor de sentencia
								var_dump($e['message']);	
							}else {
								//var_dump("Folio ".$folio." updateado nuevos folios en el sid ".$doc_sid);	
								
								$conn = $this->conectarDBOracle();
								$stid = oci_parse($conn, "	select REPORTUSER.PROC_GEN_JSON_PRISM_FROM_61(d.sid) TRAMA,to_char(d.sid) sid
															from rps.document d
															WHERE sid = '$doc_sid' 
														");

								$r = oci_execute($stid);
								if (!$r) {
									$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
									$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
								}
								$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
								if($nrows  > 0)
								{
									foreach ($res as $col) {
										$mensaje = $col["TRAMA"];
										$doc_sid = $col["SID"];
									//	var_dump($doc_sid);
										
										$curl_tci = curl_init();
										curl_setopt_array($curl_tci, array(
											CURLOPT_URL => 'http://192.168.171.26:8089/intbeflowPRISM/api/document',
											CURLOPT_RETURNTRANSFER => true,
											CURLOPT_ENCODING => '',
											CURLOPT_MAXREDIRS => 10,
											CURLOPT_TIMEOUT => 0,
											CURLOPT_FOLLOWLOCATION => true,
											CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
											CURLOPT_CUSTOMREQUEST => 'POST',
											CURLOPT_POSTFIELDS => $mensaje,
											CURLOPT_HTTPHEADER => array(
												'Authorization: Basic SW50ZWdyYXRpb25QUkQ6ekFiTEVWYXFhNHl3RXlkR0QxOA==',
												'Content-Type: application/json'
											),
										));
										$response = curl_exec($curl_tci);
										curl_close($curl_tci);
											
										var_dump($response);	
										
										$conn2 = $this->conectarDBOracle('192.168.171.26');
										$stid2 = oci_parse($conn2, "	UPDATE RPS.DOCUMENT
																	SET UDF4_STRING = 'N'
																	WHERE sid = '$doc_sid' 
																	");
								
										$r2 = oci_execute($stid2);
										if (!$r2) {
											$e2 = oci_error($stid2);  // Para errores de oci_execute, pase el gestor de sentencia
											var_dump($e['message']);	
										}else {
											var_dump("Folio ".$folio." updateado en el sid ".$doc_sid);	
										}
										
										
										$conn2 = $this->conectarDBOracle('192.168.171.26');
										$stid2 = oci_parse($conn2, "	INSERT INTO reportuser.vyv_services_proceso
																	SELECT  '20000'||SID
																	,2
																	,SYSDATE
																	,SYSDATE
																	,'RPS.DOCUMENT'
																	,SID
																	,0
																	,0
																	,'N'
																	,'S'
																	,NULL
																	,NULL
																	,NULL
																	,'00'
																	FROM RPS.DOCUMENT
																	WHERE TRUNC(CREATED_DATETIME) = TRUNC(SYSDATE)
																	AND TRACKING_NO = '$folio'
																	");
																	
								
										$r2 = oci_execute($stid2);
										if (!$r2) {
											$e2 = oci_error($stid2);  // Para errores de oci_execute, pase el gestor de sentencia
											var_dump($e['message']);	
										}else {
											var_dump("Folio ".$folio." updateado en el sid ".$doc_sid);	
										}

									}

								}
								else
								{
									var_dump("No se encontraron registros ");
								}		
							}
						}else{
							var_dump("No se pudo generar el DTE ");
						}
						sleep(1);		
					}

				}
				else
				{
					var_dump("No se encontraron registros ");
				}		

		} catch (Exception $e) {
			var_dump($e['message']);	
		}				
	}

	
	private function invalidarToken($ip)
	{
		try {
			$conn = $this->conectarDBOracleCms($ip);
			$stid = oci_parse($conn, "
				DELETE FROM REPORTUSER.TKPY_RS_PARAMETROS
				WHERE TIPO = 'TOKEN'
			");
			oci_execute($stid);
			$this->escribe_log("Token", "Token invalidado en BBDD para ip=$ip");
		} catch (Exception $e) {
			$this->escribe_log("Token", "Error invalidando token: ".$e->getMessage());
		}
	}

	
	private function esTokenInvalido($httpCode, $response)
	{
		if ($httpCode == 403) return true;

		$json = json_decode($response, true);
		if (json_last_error() === JSON_ERROR_NONE && is_array($json) && isset($json[0])) {
			// Prism suele devolver httpcode y functionname
			if (
				(isset($json[0]["httpcode"]) && intval($json[0]["httpcode"]) == 403) ||
				(isset($json[0]["errormsg"]) && strpos($json[0]["errormsg"], "Forbidden") !== false)
			) {
				return true;
			}
		}
		return false;
	}

	
	private function datosConfPrecios($sbs_no,$store_no) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select su.sid SUBSIDIARY_UID,st.sid STORE_UID,st.sid ORIGINAL_STORE_UID
										,(select address from rps.controller
										where active = 1
										and rownum = 1) ADDRESS
										from rps.store st,rps.subsidiary su
										where st.store_no = $store_no
										and su.sbs_no = $sbs_no
										and SU.SID = ST.SBS_SID ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}

	
	private function datosPreciosValidados($sid, $items = array()) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, " select di.sid DOC_ITEM_SID,
										di.invn_sbs_item_sid SID,
										di.price PRECIO
								from rps.document_item di
								where di.doc_sid = $sid
								order by di.sid ");
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("VerificaPrecios", "Error datosPreciosValidados: ".$e['message']);
				return "";
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows < 1) return "";

			$porItem = array();
			foreach ($res as $row) {
				$itemSid = (string)$row['SID'];
				$docItemSid = (string)$row['DOC_ITEM_SID'];
				$promociones = $this->datosPromocionesProductos($sid, $docItemSid);
				$porItem[$itemSid] = array(
					'SID' => $itemSid,
					'PRECIO' => (string)$row['PRECIO'],
					'PROMOCIONES_APLICADAS' => $promociones
				);
				$this->escribe_log("VerificaPrecios", "Asociado ITEM_SID=$itemSid DOC_ITEM_SID=$docItemSid PRECIO=".$row['PRECIO']." PROMOS=".$promociones);
			}

			// Mantener exactamente el mismo orden del request para compatibilidad con C#.
			$resultado = array();
			if (is_array($items) && count($items) > 0) {
				foreach ($items as $itemOriginal) {
					$parts = explode('|', $itemOriginal);
					$itemSidOriginal = isset($parts[0]) ? (string)$parts[0] : '';
					if ($itemSidOriginal !== '' && isset($porItem[$itemSidOriginal])) {
						$resultado[] = $porItem[$itemSidOriginal];
					}
				}
			} else {
				$resultado = array_values($porItem);
			}
			return $this->convertirJson($resultado);
		} catch (Throwable $e) {
			$this->escribe_log("VerificaPrecios", "Error datosPreciosValidados: ".$e->getMessage()." archivo=".$e->getFile()." linea=".$e->getLine());
			return "";
		}
	}

	private function datosPromocionesProductos($sid, $docItemSid = null) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$whereDocItem = "";
			if ($docItemSid !== null && $docItemSid !== '') {
				$whereDocItem = " and di.sid = '".str_replace("'", "''", $docItemSid)."' ";
			}
			$stid = oci_parse($conn, " select dic.disc_promo_name promo_nombre,
										new_disc_perc promo_porcentaje_dcto,
										prev_price - new_price promo_monto_dcto,
										new_price promo_precio_final
								from rps.document_item di, RPS.document_item_disc dic
								where di.doc_sid = $sid
								$whereDocItem
								and dic.doc_item_sid = di.sid
								order by dic.disc_pos ");
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("VerificaPrecios", "Error datosPromocionesProductos: ".$e['message']);
				return "[]";
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows > 0) return $this->convertirJson($res);
			return "[]";
		} catch (Throwable $e) {
			$this->escribe_log("VerificaPrecios", "Error datosPromocionesProductos: ".$e->getMessage()." archivo=".$e->getFile()." linea=".$e->getLine());
			return "[]";
		}
	}

	
	private function getVerificaPrecios() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") {  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
				return;
			}

			if (!isset($_REQUEST['json'])) {
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				return;
			}

			// ============================
			// Helpers internos
			// ============================
			$esTokenInvalido = function($httpCode, $response) {
				if (intval($httpCode) === 403) return true;

				$json = json_decode($response, true);
				if (json_last_error() === JSON_ERROR_NONE && is_array($json) && isset($json[0])) {
					if (
						(isset($json[0]["httpcode"]) && intval($json[0]["httpcode"]) == 403) ||
						(isset($json[0]["errormsg"]) && stripos($json[0]["errormsg"], "Forbidden") !== false)
					) {
						return true;
					}
				}
				return false;
			};

			$invalidarToken = function($sbs_no, $store_no) {
				try {
					$conn = $this->conectarDBOracle();
					$stid = oci_parse($conn, "
						UPDATE REPORTUSER.TKPY_RS_TOKEN_TIENDA
						SET ACTIVO = 'N', FECHA_MODIFICACION = SYSDATE
						WHERE SBS_NO = :sbs_no AND STORE_NO = :store_no
					");
					oci_bind_by_name($stid, ':sbs_no', $sbs_no);
					oci_bind_by_name($stid, ':store_no', $store_no);
					oci_execute($stid, OCI_COMMIT_ON_SUCCESS);
					$this->escribe_log("VerificaPrecios", "Token invalidado para SBS=$sbs_no STORE=$store_no");
				} catch (Exception $e) {
					$this->escribe_log("VerificaPrecios", "Error invalidando token: ".$e->getMessage());
				}
			};

			// Ejecuta un cURL con retry 1 vez si token inválido
			$curlConRetry = function($ipToken, $sbs_no, $store_no, $url, $method, $body, $logTag) use ($esTokenInvalido, $invalidarToken) {
				$maxIntentos = 2;
				$response = null;
				$err = null;
				$httpCode = null;

				for ($intento = 1; $intento <= $maxIntentos; $intento++) {

					$session = $this->obtenerToken($ipToken, $sbs_no, $store_no);

					$curl = curl_init();
					$opts = [
						CURLOPT_URL => $url,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_ENCODING => "",
						CURLOPT_MAXREDIRS => 10,
						CURLOPT_TIMEOUT => 30,
						CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
						CURLOPT_SSL_VERIFYPEER => false,
						CURLOPT_CUSTOMREQUEST => $method,
						CURLOPT_HTTPHEADER => [
							"Auth-Session: $session",
							"Content-Type: application/json; charset=UTF-8",
							"Accept: application/json,version=2"
						],
					];

					if ($body !== null) {
						$opts[CURLOPT_POSTFIELDS] = $body;
					}

					curl_setopt_array($curl, $opts);

					$response = curl_exec($curl);
					$err = curl_error($curl);
					$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
					curl_close($curl);

					$this->escribe_log($logTag, "Intento $intento HTTP=$httpCode Err=$err Resp=$response");

					if ($err) {
						// error de transporte, no reintento por token
						break;
					}

					if ($esTokenInvalido($httpCode, $response)) {
						$this->escribe_log($logTag, "Token inválido detectado, invalidando y reintentando...");
						$invalidarToken($sbs_no, $store_no);

						if ($intento < $maxIntentos) {
							continue; // reintento con token nuevo
						}
					}

					break; // OK o sin más reintentos
				}

				return [$response, $err, $httpCode];
			};


			// ============================
			// Lógica principal original
			// ============================
			$this->escribe_log("VerificaPrecios", "Llegue a verificar Precios");

			$numero = rand(0, 999);
			$milliseconds = floor(microtime(true)).$numero;

			$stringJson = $_REQUEST['json'];
			$objetoJson = json_decode($stringJson, true);

			$sbs_no   = isset($objetoJson['sbs_no']) ? filter_var($objetoJson['sbs_no'], FILTER_VALIDATE_INT) : false;
			$store_no = isset($objetoJson['store_no']) ? filter_var($objetoJson['store_no'], FILTER_VALIDATE_INT) : false;
			$items    = isset($objetoJson['items']) && is_array($objetoJson['items']) ? $objetoJson['items'] : array();

			if ($sbs_no === false || $sbs_no <= 0 || $store_no === false || $store_no <= 0) {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'sbs_no y store_no deben ser enteros mayores que cero'
				]), 200);
				return;
			}

			$puerto = 20000 + ($sbs_no * 1000) + $store_no;
			if ($puerto > 65535) {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => "Puerto fuera de rango para SBS=$sbs_no STORE=$store_no: $puerto"
				]), 200);
				return;
			}

			// Todos los proxies están publicados en el mismo host; el puerto identifica la tienda.
			$ipToken = '10.105.2.8:'.$puerto;

			$json_conf_precios = $this->datosConfPrecios($sbs_no, $store_no);

			$subsidiary_uid = "";
			$store_uid = "";
			$original_store_uid = "";
			$url_tienda = "";

			$this->escribe_log("VerificaPrecios", $stringJson);
			$this->escribe_log("VerificaPrecios", $json_conf_precios);

			if($json_conf_precios == "" || count($items) == 0){
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => "ok",
					'msg' => "no hay elementos para procesar"
				]), 200);
				return;
			}

			$obj_jsonAux1 = json_decode($json_conf_precios, true);
			$obj_jsonAux2 = $obj_jsonAux1[0];

			$subsidiary_uid     = $obj_jsonAux2["SUBSIDIARY_UID"];
			$store_uid          = $obj_jsonAux2["STORE_UID"];
			$original_store_uid = $obj_jsonAux2["ORIGINAL_STORE_UID"];
			$url_tienda         = $ipToken;

			$mensaje = '[
				{
					"sid": "'.$milliseconds.'",
					"subsidiary_uid": "'.$subsidiary_uid.'",
					"store_uid": "'.$store_uid.'",
					"original_store_uid": "'.$original_store_uid.'",
					"tracking_number": "",
					"fiscal_document_number": 0,
					"pos_flag1": "39 BOLETA ELECT",
					"origin_application": "TEMP",
					"so_cancel_flag": false,
					"receipt_type": 0
				}
			]';

			$url = "http://$url_tienda/v1/rest/document";
			$this->escribe_log("VerificaPrecios", $url );
			$this->escribe_log("VerificaPrecios", $mensaje);

			// 1) Crear documento con retry si token inválido
			list($response, $err, $httpCode) = $curlConRetry($ipToken, $sbs_no, $store_no, $url, "POST", $mensaje, "VerificaPrecios");

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => "error",
					'msg' => $err
				]), 200);
				return;
			}

			if ($httpCode == 403) {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => "error",
					'msg' => "Token inválido incluso tras reintento",
					'detalle' => $response
				]), 200);
				return;
			}

			// 2) Agregar items (cada item también con retry)
			foreach ($items as $item) {
				$parts = explode('|', $item);

				$mensajeItem = '[
					{
						"origin_application": "TEMP",
						"fulfill_store_sid": "'.$store_uid.'",
						"document_sid": "'.$milliseconds.'",
						"invn_sbs_item_sid":"'.$parts[0].'",
						"kit_type": 0,
						"item_type": 1,
						"quantity": '.$parts[1].'
					}
				]';

				$urlItem = "http://$url_tienda/v1/rest/document/$milliseconds/item";

				$this->escribe_log("VerificaPrecios", $urlItem );
				$this->escribe_log("VerificaPrecios", $mensajeItem);

				list($responseItem, $errItem, $httpCodeItem) = $curlConRetry($ipToken, $sbs_no, $store_no, $urlItem, "POST", $mensajeItem, "VerificaPrecios");

				if ($errItem) {
					$this->mostrarRespuesta($this->convertirJson([
						'estado' => "error",
						'msg' => $errItem,
						'detalle' => $responseItem
					]), 200);
					return;
				}

				if ($httpCodeItem == 403) {
					$this->mostrarRespuesta($this->convertirJson([
						'estado' => "error",
						'msg' => "Token inválido al agregar items incluso tras reintento",
						'detalle' => $responseItem
					]), 200);
					return;
				}
			}

			// 3) Obtener precios y promociones
			try {
				// Cada producto incluye solamente sus promociones y se mantiene el orden del request.
				$json_precios_validados = $this->datosPreciosValidados($milliseconds, $items);

				$this->escribe_log("VerificaPrecios", $json_precios_validados);

				// 4) Borrar documento temporal con retry
				$urlDelete = "http://$url_tienda/v1/rest/document/$milliseconds";

				list($responseDel, $errDel, $httpCodeDel) = $curlConRetry($ipToken, $sbs_no, $store_no, $urlDelete, "DELETE", null, "VerificaPrecios");

				// Si falla el delete NO rompo el proceso (solo log)
				if ($errDel || $httpCodeDel == 403) {
					$this->escribe_log("VerificaPrecios", "Warning DELETE doc: HTTP=$httpCodeDel Err=$errDel Resp=$responseDel");
				}

				$this->mostrarRespuesta($this->convertirJson([
					'estado' => "ok",
					'msg' => $json_precios_validados
				]), 200);

			} catch (Exception $e) {
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => "error",
				'msg' => "error"
			]), 200); 
		}	
	}
	
	
}  

$api = new Api();
$api->procesarLLamada();  

?>
