<?php
	session_start();
	if (!isset($_SESSION['usuario'])) 	
		header("Location: index.php");

	date_default_timezone_set('America/Lima');
	include_once("conexion/conexionMPV.php");

	if (isset($_GET["id"])) {
		$id = $_GET["id"];
	} else {
		$id = 0;
	}
	if (isset($_GET["rucentrec"])) {
		$rucentrec = $_GET["rucentrec"];
	} else {
		$rucentrec = 0;
	}
	if (isset($_GET["cuo"])) {
		$cuo = $_GET["cuo"];
	} else {
		$cuo = 0;
	}

	// RUC de la Entidad remitente de los datos (SENACE) - OBLIGATORIO
	$vrucentrem = "20556097055"; 
	$vrucentrec = $rucentrec;
	$vcuo = $cuo;
	
	// URL del servicio SOAP HTTPS
	$urlSOAP = "https://ws6.pide.gob.pe/services/PcmIMgdTramite.PcmIMgdTramiteHttpsSoap11Endpoint";
	
	// Verificar que cURL esté disponible
	// cURL puede manejar HTTPS incluso si PHP no tiene soporte SSL nativo
	if (!extension_loaded('curl')) {
		die("ERROR: Se requiere la extensión cURL de PHP. Por favor, habilítela en php.ini");
	}
	
	$usarCurl = true; // Siempre usar cURL
	
	$tramite = null;
	$tramiteArray = array();
	
	try {
		if ($usarCurl) {
			// Usar cURL para hacer la petición SOAP
			// Construir el XML de la petición SOAP (formato exacto según el ejemplo que funciona)
			// Sin declaración XML al inicio, exactamente como el ejemplo
			$soapRequest = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ws="http://ws.wsiopidetramite.segdi.gob.pe/">
   <soapenv:Header/>
   <soapenv:Body>
      <ws:consultarTramiteResponse>
         <request>
            <vrucentrem>' . htmlspecialchars($vrucentrem, ENT_XML1, 'UTF-8') . '</vrucentrem>
            <vrucentrec>' . htmlspecialchars($vrucentrec, ENT_XML1, 'UTF-8') . '</vrucentrec>
            <vcuo>' . htmlspecialchars($vcuo, ENT_XML1, 'UTF-8') . '</vcuo>
         </request>
      </ws:consultarTramiteResponse>
   </soapenv:Body>
</soapenv:Envelope>';
			
			// Configurar cURL para HTTPS
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $urlSOAP);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $soapRequest);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 30);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
			
			// Configuración SSL para HTTPS (cURL puede manejar esto aunque PHP no tenga SSL)
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
			curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
			
			// Headers SOAP - Probar diferentes formatos de SOAPAction
			// En SOAP UI funciona con SOAPAction: "" (cadena vacía entre comillas)
			$soapActions = array(
				array('value' => '""', 'desc' => 'Vacío con comillas (como en SOAP UI)'),
				array('value' => '', 'desc' => 'Sin header SOAPAction'),
				array('value' => '"http://ws.wsiopidetramite.segdi.gob.pe/consultarTramiteResponse"', 'desc' => 'Con namespace completo'),
				array('value' => '"consultarTramiteResponse"', 'desc' => 'Solo el nombre del método'),
				array('value' => 'http://ws.wsiopidetramite.segdi.gob.pe/consultarTramiteResponse', 'desc' => 'Sin comillas')
			);
			
			$exito = false;
			$soapResponse = null;
			$httpCode = 0;
			$soapActionUsado = '';
			$curlError = '';
			
			foreach ($soapActions as $soapActionConfig) {
				$soapAction = $soapActionConfig['value'];
				$desc = $soapActionConfig['desc'];
				
				$headers = array(
					'Content-Type: text/xml; charset=utf-8'
				);
				
				// Agregar SOAPAction solo si no está vacío
				if ($soapAction !== '') {
					$headers[] = 'SOAPAction: ' . $soapAction;
				}
				
				curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
				
				// Ejecutar la petición
				$soapResponse = curl_exec($ch);
				$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
				$curlError = curl_error($ch);
				
				if ($soapResponse === false) {
					continue;
				}
				
				if ($httpCode != 200) {
					// Si es un error diferente a "Operation not found", puede ser otro problema
					if ($httpCode != 500 || strpos($soapResponse, 'Operation not found') === false) {
						// Este puede ser el formato correcto pero hay otro error
						break;
					}
				} else {
					$exito = true;
					$soapActionUsado = $desc;
					break;
				}
			}
			
			curl_close($ch);
			
			if ($soapResponse === false) {
				throw new Exception("Error en cURL: " . $curlError);
			}
			
			if ($httpCode !== 200) {
				// Intentar parsear el error SOAP si existe
				if (strlen($soapResponse) > 0) {
					libxml_use_internal_errors(true);
					$xmlError = @simplexml_load_string($soapResponse);
					if ($xmlError !== false) {
						// Buscar mensajes de error en el XML
						$xmlError->registerXPathNamespace('soap', 'http://schemas.xmlsoap.org/soap/envelope/');
						$faultNodes = $xmlError->xpath('//soap:Fault | //Fault');
						if (!empty($faultNodes)) {
							$fault = $faultNodes[0];
							$faultString = isset($fault->faultstring) ? (string)$fault->faultstring : '';
							$faultCode = isset($fault->faultcode) ? (string)$fault->faultcode : '';
							throw new Exception("Error HTTP $httpCode - SOAP Fault: [$faultCode] $faultString");
						}
					}
				}
				throw new Exception("Error HTTP: Código $httpCode. Respuesta: " . substr($soapResponse, 0, 500));
			}
			
			// Parsear la respuesta XML
			libxml_use_internal_errors(true);
			$xml = simplexml_load_string($soapResponse);
			
			if ($xml === false) {
				$errors = libxml_get_errors();
				libxml_clear_errors();
				throw new Exception("Error al parsear XML: " . print_r($errors, true));
			}
			
			// Registrar namespaces
			$xml->registerXPathNamespace('soap', 'http://schemas.xmlsoap.org/soap/envelope/');
			$xml->registerXPathNamespace('ns2', 'http://ws.wsiopidetramite.segdi.gob.pe/');
			
			// Extraer el objeto return
			$returnNodes = $xml->xpath('//ns2:return | //return');
			
			if (empty($returnNodes)) {
				throw new Exception("No se encontró el elemento 'return' en la respuesta SOAP");
			}
			
			$returnNode = $returnNodes[0];
			
			// Convertir a objeto para procesamiento
			$resultado = new stdClass();
			$resultado->return = new stdClass();
			
			// Extraer todas las propiedades del nodo return
			foreach ($returnNode->children() as $child) {
				$name = $child->getName();
				$value = (string)$child;
				$resultado->return->$name = $value;
			}
			
			$objetoRespuesta = $resultado->return;
			
		} else {
			// Usar SOAP normal (no se usa actualmente, siempre se usa cURL)
			// Preparar los parámetros para la llamada SOAP
			$params = array(
				'request' => array(
					'vrucentrem' => $vrucentrem,
					'vrucentrec' => $vrucentrec,
					'vcuo' => $vcuo
				)
			);
			
			// Llamar al método SOAP
			$resultado = $client->consultarTramiteResponse($params);
			
			// Procesar la respuesta SOAP
			// La respuesta puede venir en diferentes estructuras según el namespace
			$objetoRespuesta = null;
			
			// Intentar diferentes estructuras posibles de la respuesta SOAP
			$estructurasPosibles = array(
				'return',
				'Return',
				'RETURN',
				'consultarTramiteResponseResult',
				'consultarTramiteResponseResponse',
				'ConsultarTramiteResponseResponse'
			);
			
			foreach ($estructurasPosibles as $estructura) {
				if (isset($resultado->$estructura)) {
					$objetoRespuesta = $resultado->$estructura;
					
					// Si dentro de este objeto hay un 'return', usarlo
					if (is_object($objetoRespuesta) && isset($objetoRespuesta->return)) {
						$objetoRespuesta = $objetoRespuesta->return;
					}
					break;
				}
			}
			
			// Si no encontramos ninguna estructura conocida, usar el objeto directamente
			if ($objetoRespuesta === null) {
				$objetoRespuesta = $resultado;
			}
		}
		
		// Mapeo de propiedades SOAP a índices del array
		$propiedadesSOAP = array(
			'vcodres' => 0,      // Código de respuesta
			'vdesres' => 1,      // Descripción/Mensaje
			'vcuo' => 2,         // CUO (puede no estar)
			'vcuoref' => 3,      // CUO referencia (puede no estar)
			'vnumregstd' => 4,   // Número de registro
			'vanioregstd' => 5,  // Año de registro
			'vuniorgstd' => 6,   // Unidad organizacional
			'dfecregstd' => 7,   // Fecha de registro
			'vusuregstd' => 8,   // Usuario de registro
			'bcarstd' => 9,      // Contenido binario
			'vobs' => 10,        // Observaciones (puede no estar)
			'cflgest' => 11      // Flag de estado
		);
		
		// Extraer las propiedades del objeto respuesta
		foreach ($propiedadesSOAP as $propiedad => $indice) {
			if (isset($objetoRespuesta->$propiedad)) {
				$valor = $objetoRespuesta->$propiedad;
				$tramiteArray[$indice] = $valor;
			}
		}
		
		// Rellenar los índices faltantes con valores vacíos
		for ($i = 0; $i < 12; $i++) {
			if (!isset($tramiteArray[$i])) {
				$tramiteArray[$i] = '';
			}
		}
		
		$tramite = $tramiteArray;
		
	} catch (SoapFault $e) {
		header('Content-Type: application/json');
		echo json_encode([
			'status' => false,
			'code' => 4,
			'message' => "Error SOAP: " . $e->getMessage(),
			'data' => ['soap_code' => $e->getCode()]
		]);
		exit;
	} catch (Exception $e) {
		// Detectar si es un error de "Operation not found" (HTTP 500)
		$mensaje = $e->getMessage();
		$esErrorOperacion = (strpos($mensaje, 'Operation not found') !== false || strpos($mensaje, 'SOAP Fault') !== false);
		
		header('Content-Type: application/json');
		echo json_encode([
			'status' => false,
			'code' => $esErrorOperacion ? 6 : 4,
			'message' => $mensaje,
			'data' => null
		]);
		exit;
	}
	
	// Validar que $tramite tenga al menos un elemento
	if (!is_array($tramite) || empty($tramite) || count($tramite) == 0) {
		header('Content-Type: application/json');
		echo json_encode([
			'status' => false,
			'code' => 5,
			'message' => "El método consultarTramiteResponse no retornó datos válidos.",
			'data' => null
		]);
		exit;
	}
	
	// Validar que tenga al menos el índice [0]
	if (!isset($tramite[0])) {
		header('Content-Type: application/json');
		echo json_encode([
			'status' => false,
			'code' => 5,
			'message' => "El array no tiene índice [0]. El método puede no haber retornado el código de respuesta.",
			'data' => null
		]);
		exit;
	}

	// Convertir tramite[0] a string para la comparación
	$codigoRespuesta = strval($tramite[0]);
	if(strcmp($codigoRespuesta, '0000') == 0)
	{		
		$cantidad = count($tramite);
		
		if ($cantidad > 2)
		{
			
			//$vcuo = isset($tramite[2]) ? $tramite[2] : '';
			$vcuoref = isset($tramite[3]) ? $tramite[3] : '';
			$vnumregstd = isset($tramite[4]) ? $tramite[4] : '';
			$vanioregstd = isset($tramite[5]) ? $tramite[5] : '';
			$vuniorgstd = isset($tramite[6]) ? $tramite[6] : '';
			$dfecregstd = isset($tramite[7]) ? $tramite[7] : '';
			$vusuregstd = isset($tramite[8]) ? $tramite[8] : '';		
			$vobs = isset($tramite[10]) ? $tramite[10] : '';
			$cflgest = isset($tramite[11]) ? $tramite[11] : '';
			
			// Convertir la fecha ISO a formato Oracle
			$dfecregstd_oracle = null;
			if (!empty($dfecregstd)) {
				// Intentar parsear la fecha ISO (formato: 2025-11-20T15:42:43-05:00)
				try {
					$fecha = new DateTime($dfecregstd);
					$dfecregstd_oracle = $fecha->format('Y-m-d H:i:s');
				} catch (Exception $e) {
					// Si falla, intentar usar la fecha tal como viene
					$dfecregstd_oracle = str_replace('T', ' ', substr($dfecregstd, 0, 19));
				}
			} else {
				// Si la fecha está vacía, usar NULL
				$dfecregstd_oracle = null;
			}
			
			// Manejar el campo binario de manera segura
			// Proceso: Base64 (SOAP) → decodificar → archivo texto (text/plain con Base64) → decodificar Base64 → PDF
			if (isset($tramite[9]) && !empty($tramite[9])) {
				$bcarstd = $tramite[9];
				
				// Paso 1: Convertir a string si es un objeto
				if (is_object($bcarstd)) {
					// Intentar métodos comunes para obtener el contenido
					if (method_exists($bcarstd, '__toString')) {
						$bcarstd = $bcarstd->__toString();
					} else if (isset($bcarstd->data)) {
						$bcarstd = (string)$bcarstd->data;
					} else if (isset($bcarstd->value)) {
						$bcarstd = (string)$bcarstd->value;
					} else {
						// Intentar convertir directamente
						$bcarstd = (string)$bcarstd;
					}
				}
				
				// Asegurar que es string
				if (!is_string($bcarstd)) {
					$bcarstd = (string)$bcarstd;
				}
				
				// Limpiar espacios en blanco al inicio y final
				$bcarstd = trim($bcarstd);
				
				// Paso 2: Primera decodificación Base64 → archivo de texto (text/plain)
				if (!empty($bcarstd)) {
					// Decodificar Base64 a texto (MIME type: text/plain)
					$archivoTexto = base64_decode($bcarstd, true);
					
					if ($archivoTexto !== false && strlen($archivoTexto) > 0) {
						// Paso 3: El archivo de texto contiene Base64, leer su contenido
						$contenidoBase64 = trim($archivoTexto);
						
						// Paso 4: Segunda decodificación Base64 → PDF (application/pdf)
						$pdfBinario = base64_decode($contenidoBase64, true);
						
						if ($pdfBinario !== false && strlen($pdfBinario) > 0) {
							// El resultado es el PDF final
							$bcarstd = $pdfBinario;
						} else {
							// Si falla la segunda decodificación, usar el texto como está
							$bcarstd = $archivoTexto;
						}
					} else {
						// Si falla la primera decodificación, intentar como texto directo
						$bcarstd = mb_convert_encoding($bcarstd, 'ISO-8859-1', 'UTF-8');
					}
				}
			} else {
				$bcarstd = '';
			}
			
			// NOTA: Se eliminó la línea que sobrescribía $cflgest = 'E'
			// El valor debe venir del array $tramite[11]
			
			/*
			// Valores de prueba (descomentar para testing)
			$vcuoref = 'Test';
			$vnumregstd = '984882';
			$vanioregstd = 2024;
			$vuniorgstd = 'GERENCIA GENERAL';
			$dfecregstd = "TO_TIMESTAMP('2025-11-20 14:45:00', 'YYYY-MM-DD HH24:MI:SS')";
			$vusuregstd = 'LEROMERO';
			$vobs = '';		
			$cflgest = 'E';
			*/

			// Si hay contenido PDF, descargarlo independientemente del estado
			if (!empty($bcarstd)) {
				// Encabezados para forzar descarga
				header('Content-Type: application/pdf');
				header('Content-Disposition: attachment; filename="CargoDocumento.pdf"');
				header('Content-Length: ' . strlen($bcarstd));
				
				// Imprimir el contenido binario
				echo $bcarstd;
				exit;
			}
			
			// Si no hay PDF, procesar según el estado
			if ($cflgest == 'R' || $cflgest == 'O')
			{
				// Actualización deshabilitada temporalmente
				/*
				... lógica de actualización Oracle comentada ...
				*/
				header('Content-Type: application/json');
				echo json_encode([
					'status' => true,
					'code' => 0,
					'message' => "Actualización deshabilitada temporalmente",
					'data'=> null
				]);
				exit;
			} else if($cflgest == 'P') {
				header('Content-Type: application/json');
				echo json_encode([
					'status' => false,
					'code' => 1,
					'message' => "El documento se encuentra en estado Pendiente"
				]);
				exit;
			}
			else {
				// Si no hay PDF y el estado no es R, O o P
				header('Content-Type: application/json');
				echo json_encode([
					'status' => false,
					'code' => 7,
					'message' => "No se encontró contenido PDF para descargar"
				]);
				exit;
			}
		}
		else
		{		
			$vdesres = isset($tramite[1]) ? $tramite[1] : 'Sin descripción';
			header('Content-Type: application/json');
			echo json_encode([
				'status' => false,
				'code' => 2,
				'message' => $vdesres,
				'data' => $vdesres.'|'.$vrucentrem.'|'.$vrucentrec.'|'.$vcuo.'|'.count($tramite)
			]);
			exit;
		}
	}
	else
	{		
		$vdesres = isset($tramite[1]) ? $tramite[1] : 'Sin descripción de error';
		header('Content-Type: application/json');
		echo json_encode([
			'status' => false,
			'code' => 3,
			'message' => $vdesres
		]);
		exit;
	}
 ?>