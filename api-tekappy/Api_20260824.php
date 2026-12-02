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
	
	
	private function tokenBBDD() 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select valor TOKEN
										from REPORTUSER.TKPY_RS_PARAMETROS
										where TIPO = 'TOKEN'
										and ACTIVO = 'S'
										and FECHA >= sysdate - 16/24 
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
	
	
	private function obtenerToken($ip) 
	{  	
		try {	
			$json_token = $this->tokenBBDD($ip);
			if($json_token == "" || ($json_token && json_decode($json_token, true)[0]["TOKEN"] == null)){
				$conn = $this->conectarDBOracleCms($ip);
				$stid = oci_parse($conn, "	DELETE FROM REPORTUSER.TKPY_RS_PARAMETROS
											WHERE TIPO = 'TOKEN'
										 ");
		
				$r = oci_execute($stid);
				
			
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
				
				$pos = strpos($header, "Auth-Nonce:");
				$AuthNonce = trim(str_replace("Auth-Nonce:","",substr($header, $pos,22)));

				$AuthNonceNumerico = intval($AuthNonce,10);
				$AuthNonceResponse =(intval($AuthNonceNumerico/13,10)%99999)*17;

				curl_close($curl);
				


				$url = 'http://'.$ip.'/v1/rest/auth?usr=sysadmin&pwd=3.1416sys';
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
				
				$pos = strpos($header, "Auth-Session:");
				$AuthSession = trim(str_replace("Auth-Session:","",substr($header, $pos,47)));
				curl_close($curl);				

				$conn = $this->conectarDBOracleCms($ip);
				$stid = oci_parse($conn, "	INSERT INTO REPORTUSER.TKPY_RS_PARAMETROS
											(TIPO,VALOR,FECHA,ACTIVO)
											VALUES ('TOKEN','$AuthSession',SYSDATE,'S')
										 ");
		
				$r = oci_execute($stid);
				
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
 
			$invalidarToken = function($ip) {
				try {
					$conn = $this->conectarDBOracleCms($ip);
					$stid = oci_parse($conn, "
						DELETE FROM REPORTUSER.TKPY_RS_PARAMETROS
						WHERE TIPO = 'TOKEN'
					");
					oci_execute($stid);
					$this->escribe_log("VerificaPrecios", "Token invalidado en BBDD para ip=$ip");
				} catch (Exception $e) {
					$this->escribe_log("VerificaPrecios", "Error invalidando token: ".$e->getMessage());
				}
			};
 
			// Ejecuta un cURL con retry 1 vez si token inválido
			$curlConRetry = function($ipToken, $url, $method, $body, $logTag) use ($esTokenInvalido, $invalidarToken) {
				$maxIntentos = 2;
				$response = null;
				$err = null;
				$httpCode = null;
 
				for ($intento = 1; $intento <= $maxIntentos; $intento++) {
 
					$session = $this->obtenerToken($ipToken);
 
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
						$invalidarToken($ipToken);
 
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
 
			$sbs_no   = $objetoJson['sbs_no'];
			$store_no = $objetoJson['store_no'];
			$items    = $objetoJson['items'];
 
			//$ipToken = '192.168.171.26';
			$ipToken = '10.105.2.8';
 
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
			$url_tienda         = $ipToken; //$obj_jsonAux2["ADDRESS"];
 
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
			list($response, $err, $httpCode) = $curlConRetry($ipToken, $url, "POST", $mensaje, "VerificaPrecios");
 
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
 
				list($responseItem, $errItem, $httpCodeItem) = $curlConRetry($ipToken, $urlItem, "POST", $mensajeItem, "VerificaPrecios");
 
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
				$json_precios_validados = $this->datosPreciosValidados($milliseconds); 
				$json_promociones_aplicadas = $this->datosPromocionesProductos($milliseconds);
 
				$json_precios_validados = str_replace(
					"#PROMOCIONES_APLICADAS#", 
					$json_promociones_aplicadas, 
					$json_precios_validados
				);
 
				$this->escribe_log("VerificaPrecios", $json_precios_validados);
 
				// 4) Borrar documento temporal con retry
				$urlDelete = "http://$url_tienda/v1/rest/document/$milliseconds";
 
				list($responseDel, $errDel, $httpCodeDel) = $curlConRetry($ipToken, $urlDelete, "DELETE", null, "VerificaPrecios");
 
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