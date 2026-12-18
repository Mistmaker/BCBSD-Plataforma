<?php
require_once __DIR__ . '/../../kconfig/auth.php'; // exige sesión

session_start( );

require '../../kconfig/Db.class.php';    
require '../../kconfig/Obj.conf.php';  


class proceso{
	
 
	
	private $obj;
	private $bd;
	private $bd_cat;
	
	private $ruc;
	public  $sesion;
	public  $hoy;
	private $POST;

	private $ATablaPago;
	private $tabla ;
	private $secuencia;
	
	private $estado_periodo;
	
	//-----------------------------------------------------------------------------------------------------------
	//Constructor de la clase
	//-----------------------------------------------------------------------------------------------------------
	function __construct( ){
		//inicializamos la clase para conectarnos a la bd
		
		$this->obj     = 	new objects;
		$this->bd	   =	new Db ;
		
		$this->bd_cat	   =	 	new Db ;

		$this->ruc       =     $_SESSION['ruc_registro'];
		
		$this->sesion 	 =     trim($_SESSION['email']);
		
		$this->hoy 	     =     date("Y-m-d");     
		
		$this->bd->conectar($_SESSION['us'],'',$_SESSION['ac']);
		 
		
		$this->ATablaPago = array(
		    array( 'campo' => 'id_renpago',   'tipo' => 'NUMBER',   'id' => '0',  'add' => 'N',   'edit' => 'N',   'valor' => '-',   'filtro' => 'N',   'key' => 'S'),
		    array( 'campo' => 'formapago','tipo' => 'VARCHAR2','id' => '1','add' => 'S', 'edit' => 'S', 'valor' => '-', 'key' => 'N'),
		    array( 'campo' => 'tipopago','tipo' => 'VARCHAR2','id' => '2','add' => 'S', 'edit' => 'S', 'valor' => '-', 'key' => 'N'),
		    array( 'campo' => 'monto','tipo' => 'NUMBER','id' => '3','add' => 'S', 'edit' => 'S', 'valor' => '-', 'key' => 'N'),
		    array( 'campo' => 'idbanco','tipo' => 'NUMBER','id' => '4','add' => 'S', 'edit' => 'S', 'valor' => '-', 'key' => 'N'),
		    array( 'campo' => 'cuenta','tipo' => 'VARCHAR2','id' => '5','add' => 'S', 'edit' => 'S', 'valor' => '-', 'key' => 'N'),
		    array( 'campo' => 'fecha_pago','tipo' => 'DATE','id' => '6','add' => 'S', 'edit' => 'S', 'valor' => '-', 'key' => 'N'),
		    array( 'campo' => 'sesion','tipo' => 'VARCHAR2','id' => '7','add' => 'S', 'edit' => 'S', 'valor' => $this->sesion, 'key' => 'N'),
		    array( 'campo' => 'fechad','tipo' => 'DATE','id' => '8','add' => 'S', 'edit' => 'S', 'valor' => '-', 'key' => 'N'),
		    array( 'campo' => 'fcreacion','tipo' => 'DATE','id' => '9','add' => 'S', 'edit' => 'S', 'valor' =>$this->hoy 	, 'key' => 'N'),
		    array( 'campo' => 'id_par_ciu','tipo' => 'NUMBER','id' => '10','add' => 'S', 'edit' => 'N', 'valor' =>'-' 	, 'key' => 'N'),
		    array( 'campo' => 'activo','tipo' => 'VARCHAR2','id' => '11','add' => 'S', 'edit' => 'S', 'valor' =>'N' 	, 'key' => 'N'),
		);
		
		
		
		$this->tabla 	  	  = 'rentas.ren_movimiento_pago';
		
		$this->secuencia 	     = 'rentas.ren_movimiento_pago_id_renpago_seq';
		
	}
	//-----------------------------------------------------------------------------------------------------------
	//Constructor de la clase
	//-----------------------------------------------------------------------------------------------------------
	function div_resultado($accion,$id,$tipo){
		//inicializamos la clase para conectarnos a la bd
		
		if ($tipo == 0){
			
			echo '<script type="text/javascript">accion('.$id.',"'.$accion.'" );</script>';
			
			if ($accion == 'editar')
			    $resultado = '<img src="../../kimages/kedit.png" align="absmiddle" />&nbsp;<b>EDITAR REGISTRO TRANSACCION ?</b>';
			    
				if ($accion == 'del')
				    $resultado = '<img src="../../kimages/kdel.png" align="absmiddle" />&nbsp;<b>ELIMINAR REGISTRO TRANSACCION ?</b>';
				    
		}
		
		if ($tipo == 1){
			
			echo '<script type="text/javascript">accion('.$id.',"'.$accion.'" );</script>';
			
			$resultado = '<img src="../../kimages/ksavee.png" align="absmiddle"/>&nbsp;<b>INFORMACION ACTUALIZADA CON EXITO ['.$id.']</b>';
			
		}
		
		
 		
		return $resultado;
		
	}
 
	//--------------------------------------------------------------------------------
	//--- edicion de registros
	//--------------------------------------------------------------------------------
	function edicion(  $id  ){
		
	    $formapago                 =  $_POST["formapago"];
	    $pagado                    =  $_POST["pagado"];
	    $cuentabanco               =  $_POST["cuentabanco"];
	    $idbanco                   =  $_POST["idbanco"];
	    $fechadeposito             =  $_POST["fechadeposito"];
	    $id_par_ciu                =  $_POST["id_par_ciu"];
	    $fecha_pago                =  $_POST["fecha_pago"];
		$pantalla         		   =  $_POST["efectivo"];
		$bandera = 0;

		
	    $id_renpago                =  $_POST["id_renpago"];

		// pago con varias formas de pago: la primera forma queda en el pago principal
		$partes = $this->partes_pago($pagado, $id_par_ciu);
		if (is_string($partes)) {
		    echo '<b>'.$partes.'</b>';
		    return;
		}
		if (count($partes) > 0) {
		    $formapago     = $partes[0]['forma'];
		    $idbanco       = $partes[0]['idbanco'];
		    $cuentabanco   = $partes[0]['documento'];
		    $fechadeposito = $partes[0]['fechad'];
		}

 
		if (  $pagado > 0 ) 
		{
				$bandera = 1;
		} 
		else
		{
			if (   $pantalla  >=  $pagado  )   
			{
				$bandera   =  1;
				$efectivo  =  0;
			} 
		}
		
	    $this->ATablaPago[1]['valor'] =  $formapago;
	    $this->ATablaPago[6]['valor'] =  $fecha_pago;
	    $this->ATablaPago[2]['valor'] =  'caja';
	    
	    $this->ATablaPago[3]['valor'] =  $pagado;
	    $this->ATablaPago[4]['valor'] =  $idbanco;
	    $this->ATablaPago[5]['valor'] =  $cuentabanco;
	    
	    $this->ATablaPago[8]['valor'] =  $fechadeposito;
	    $this->ATablaPago[10]['valor'] =  $id_par_ciu;
 
	    
	    $result = '<b>INGRESE LA INFORMACION REQUERIDA...MONTO A PAGAR</b>';
	    
	    if ($formapago <> '-') {
	        
         	    if ( $bandera == 1 ) {
        	        
         	        if ($id_renpago > 0  ){
         	            
         	            $this->bd->_UpdateSQL($this->tabla,$this->ATablaPago,$id_renpago);
         	            
         	            $id = $id_renpago;

						 $this->DetallePago( $id,$id_par_ciu,$fecha_pago);

						 $this->guardar_partes( $id,$id_par_ciu,$fecha_pago,$partes);
         	            
         	        }else {
         	            
         	            $id = $this->bd->_InsertSQL($this->tabla,$this->ATablaPago,   $this->secuencia  );

						 $this->DetallePago( $id,$id_par_ciu,$fecha_pago);

						 $this->guardar_partes( $id,$id_par_ciu,$fecha_pago,$partes);
         	            
         	        }
        	        
        	        
        	        $result = $this->div_resultado('editar',$id,1);
        	        
        	    }
	    }else{
	        
	        $result = '<b>INGRESE LA INFORMACION REQUERIDA...FORMA DE PAGO</b>';
	    }
	   
	    
	 
	    echo $result   ;
	}
	
	//--------------------------------------------------------------------------------
	   
	//-----------------------------------------------------------
 
	function AprobarComprobante($id_par_ciu,$id_renpago){
	    
	    $hoy          = date("Y-m-d");

 	    $estado       = 'P';
 	    
 	    
 	    $sql = " UPDATE rentas.ren_movimiento
    			   SET 	estado=".$this->bd->sqlvalue_inyeccion($estado, true).",
                        fechap=".$this->bd->sqlvalue_inyeccion($hoy, true).",
                        carga=".$this->bd->sqlvalue_inyeccion(0, true)."
      			 WHERE carga = 1 and
                       estado = 'E' and
                       sesion_pago=".$this->bd->sqlvalue_inyeccion( trim($this->sesion), true)."  and
                       id_par_ciu =".$this->bd->sqlvalue_inyeccion($id_par_ciu , true);
 	    
 	    
 	    $this->bd->ejecutar($sql);
 	    
 	    
 	  
 	    if ($id_renpago > 0  ) {
 	        
         	    $sql = " UPDATE rentas.ren_movimiento_pago
        						   SET 	activo=".$this->bd->sqlvalue_inyeccion('S', true)."
         						 WHERE id_renpago=".$this->bd->sqlvalue_inyeccion($id_renpago, true)." and  
								       sesion=".$this->bd->sqlvalue_inyeccion( trim($this->sesion), true);
          	   
        	   $this->bd->ejecutar($sql);

			   // partes del pago con varias formas de pago
			   $this->activar_partes($id_renpago);

			   //----- ACTUALIZA SISTEMA DE CATASTRO
			  // $this->Actualiza_catastro($id_renpago);

		    $this->Actualiza_bomberos($id_renpago);

			   
 	    }
	        
 	    $result = '<img src="../../kimages/ksavee.png" align="absmiddle"/>&nbsp;<b>COMPROBANTE EMITIDO CON EXITO [ '.$id_renpago.' ]</b>';
	        
	     echo $result;
	        
	}
//--------------------------
//------------------------------
	function K_comprobante($tipo ){
  
	        
	    $sql = "SELECT   coalesce(factura,0) as secuencia
        	    FROM web_registro
        	    where ruc_registro = ".$this->bd->sqlvalue_inyeccion($this->ruc   ,true);
	    
	        
	    $parametros 			= $this->bd->ejecutar($sql);
	    
	    $secuencia 				= $this->bd->obtener_array($parametros);
	     
	    $contador = $secuencia['secuencia'] + 1;
	    
	    $input = str_pad($contador, 9, "0", STR_PAD_LEFT);
	    
	    
	    $sqlEdit = "UPDATE web_registro
    			   SET 	factura=".$this->bd->sqlvalue_inyeccion($contador, true)."
     			 WHERE ruc_registro=".$this->bd->sqlvalue_inyeccion($this->ruc , true);
	    
	    
	    $this->bd->ejecutar($sqlEdit);
	    
	    return $input ;
	}
 //----------------------
 function Actualiza_catastro($id_renpago){

	$this->bd_cat->conectar_sesion_catastro();

	$sql = "select id_ren_movimiento, enlace
		      from  rentas.ren_movimiento
	         where estado = 'P' and  
			 	   enlace > 0 and 
				   id_renpago =" .$this->bd->sqlvalue_inyeccion($id_renpago,true);


	$stmt1 = $this->bd->ejecutar($sql);
	
	while ($fila=$this->bd->obtener_fila($stmt1)){
		$enlace=   $fila['enlace'] ;
		$this->externo_catastro($enlace);
	}	

}	 
/*
actualiza en bomberos
*/
function Actualiza_bomberos($id_renpago){
 
 
	$sql = "select id_ren_movimiento, enlace,documento
		      from  rentas.ren_movimiento
	         where estado = 'P' and  
			 	   enlace > 0 and 
				   id_renpago =" .$this->bd->sqlvalue_inyeccion($id_renpago,true);


	$stmt1 = $this->bd->ejecutar($sql);
	
	while ($fila=$this->bd->obtener_fila($stmt1)){
		$enlace   =   $fila['enlace'] ;
		$documento=   $fila['documento'] ;
		$this->externo_bomberos($enlace,$documento);
	}	



}	 
//-------------------------
function externo_bomberos($id_emite_externo,$documento){

	// Credenciales: kconfig/config.local.php
	$_cfg_db = kconfig_db('cbsd');
	$servidor = $_cfg_db['host'];
	$base_datos = $_cfg_db['dbname'];
	$usuario = $_cfg_db['user'];
	$password = $_cfg_db['password'];

	$documento1 = trim($documento);
	
	$this->bd_cat->conectar_sesion_externo($servidor, $base_datos, $usuario, $password) ;

 


	$sql = "UPDATE recaudacion.tb_ordenescobro
                      set orden_estado = 'DESPACHADA',
					      fecha_despachado = ".$this->bd_cat->sqlvalue_inyeccion($this->hoy,true).",
						  fk_despacha = 98
                 where orden_id= ".$this->bd_cat->sqlvalue_inyeccion($id_emite_externo,true).' and 
				 	   orden_codigo='.$this->bd_cat->sqlvalue_inyeccion($documento1,true);
	
	$this->bd_cat->ejecutar($sql);  
	
 

					 
						$sql1 = "update  prevencion.tb_definitivoglp    set definitivo_estado = 'PAGADO' where definitivo_codigo =".$this->bd_cat->sqlvalue_inyeccion($documento1,true);
						$this->bd_cat->ejecutar($sql1);  

						$sql2 = "update  prevencion.tb_factibilidadglp  set factibilidad_estado = 'PAGADO' where factibilidad_codigo = ".$this->bd_cat->sqlvalue_inyeccion($documento1,true);
						$this->bd_cat->ejecutar($sql2);  

						$sql3 = "update  prevencion.tb_habitabilidad    set habitabilidad_estado = 'PAGADO' where habitabilidad_codigo = ".$this->bd_cat->sqlvalue_inyeccion($documento1,true);
						$this->bd_cat->ejecutar($sql3);  

						$sql4 = "update  prevencion.tb_inspecciones     set inspeccion_estado = 'PAGADO' where inspeccion_codigo =".$this->bd_cat->sqlvalue_inyeccion($documento1,true);
						$this->bd_cat->ejecutar($sql4);  

						$sql5 = "update  prevencion.tb_ocasionales      set ocasional_estado = 'PAGADO' where ocasional_codigo = ".$this->bd_cat->sqlvalue_inyeccion($documento1,true);
						$this->bd_cat->ejecutar($sql5);  

 
						$sql6 = "update  prevencion.tb_planesemergencia set plan_estado = 'PAGADO' where plan_codigo = ".$this->bd_cat->sqlvalue_inyeccion($documento1,true);
						$this->bd_cat->ejecutar($sql6);  

						$sql = "update  prevencion.tb_vbp set vbp_estado = 'PAGADO' where vbp_codigo = ".$this->bd_cat->sqlvalue_inyeccion($documento1,true);
						$this->bd_cat->ejecutar($sql);  
						

  
						


}	 

//--------------------------
function externo_catastro($id_emite_externo){

  
	$sql = "UPDATE emision.padron_catastral 
                      set estado = 'PAGADO'
                 where id_padron= ".$this->bd_cat->sqlvalue_inyeccion($id_emite_externo,true);
        
	$this->bd_cat->ejecutar($sql);

}	 	
	//--------------------
	function DetallePago($id,$id_par_ciu,$fecha_pago){
	    
	 
	    $sql = "select id_ren_movimiento ,carga ,total,documento
                    from  rentas.view_ren_movimiento_emitido
                    where id_par_ciu =" .$this->bd->sqlvalue_inyeccion($id_par_ciu,true)." and 
                          carga = 1";
 
	    
	    $stmt1 = $this->bd->ejecutar($sql);
	    
	    
 	    
	    while ($fila=$this->bd->obtener_fila($stmt1)){
	        
	        $id_ren_movimiento =   $fila['id_ren_movimiento'] ;
 
 	         
	        $sql = " UPDATE rentas.ren_movimiento
    			   SET 	id_renpago=".$this->bd->sqlvalue_inyeccion($id, true).",
                        fechap=".$this->bd->sqlvalue_inyeccion($fecha_pago, true).",
                    	sesion_pago=".$this->bd->sqlvalue_inyeccion($this->sesion, true)."
      			 WHERE carga = 1 and 
                       estado = 'E' and 
                       id_ren_movimiento=".$this->bd->sqlvalue_inyeccion($id_ren_movimiento , true)." and
                       id_par_ciu =".$this->bd->sqlvalue_inyeccion($id_par_ciu , true);
	        
	        
	        $this->bd->ejecutar($sql);
	        
	    }
	    
	    
	}
	//----/----
	function Reversar($id_renpago){
	    
	    $hoy         = date("Y-m-d");
	    $time        = date("h:i:sa");
 
				
		$ACaja = $this->bd->query_array('par_usuario',
		'caja, supervisor, url,completo,tipourl',
		'email='.$this->bd->sqlvalue_inyeccion($this->sesion,true)
		);
	
		$result = '<img src="../../kimages/ksavee.png" align="absmiddle"/>&nbsp;<b>NO TIENE PERMISOS PARA REALIZAR ESTA OPERACION</b>';

	
	if ($ACaja['supervisor'] == 'S'){

				// partes del pago con varias formas de pago
				$this->reversar_partes($id_renpago, $hoy, $time);
				
				$sql = " UPDATE rentas.ren_movimiento_pago
						SET 	reverso=".$this->bd->sqlvalue_inyeccion('S', true).",
								hora=".$this->bd->sqlvalue_inyeccion($time, true).",
								fecha_reverso=".$this->bd->sqlvalue_inyeccion($hoy, true).",
								sesion_reverso=".$this->bd->sqlvalue_inyeccion($this->sesion, true)."
						WHERE reverso = 'N' and
							id_renpago =".$this->bd->sqlvalue_inyeccion($id_renpago , true);
				
				
				$this->bd->ejecutar($sql);
				
				
		
					$sql = " UPDATE rentas.ren_movimiento
										SET 	sesion_pago=".$this->bd->sqlvalue_inyeccion('', true).",
												id_renpago = 0, carga=0,
												doc_reverso=".$this->bd->sqlvalue_inyeccion($id_renpago, true).",
												estado=".$this->bd->sqlvalue_inyeccion('B', true)."
										WHERE id_renpago=".$this->bd->sqlvalue_inyeccion($id_renpago, true). ' and 
											estado='.$this->bd->sqlvalue_inyeccion('P', true). ' and 
											cierre='.$this->bd->sqlvalue_inyeccion('N', true);

					
					$this->bd->ejecutar($sql);
		
				
					$result = '<img src="../../kimages/ksavee.png" align="absmiddle"/>&nbsp;<b>COMPROBANTE REVERTIDO [ '.$id_renpago.' ]</b>';

				}


	    
	    echo $result;
	    
	}
	/*
	Pago con varias formas de pago (efectivo + transferencia, etc.).
	La pantalla envia partes_pago (JSON): [{"forma","monto","documento","idbanco","fechad"}, ...].
	Se guarda una fila en rentas.ren_movimiento_pago por forma de pago, todas con
	id_ren_movimiento = la emision; la emision (ren_movimiento.id_renpago) apunta a la primera.
	Devuelve array() si es un pago normal, las partes si son validas, o el mensaje de error.
	*/
	function partes_pago($pagado, $id_par_ciu){

	    $txt = isset($_POST['partes_pago']) ? trim($_POST['partes_pago']) : '';
	    if ($txt == '') {
	        return array();
	    }
	    $lista = json_decode($txt, true);
	    if (!is_array($lista) || count($lista) == 0) {
	        return array();
	    }
	    if (count($lista) < 2) {
	        return 'PAGO CON VARIAS FORMAS: INGRESE AL MENOS DOS FORMAS DE PAGO';
	    }

	    $validas = array('efectivo', 'deposito', 'trasferencia', 'cheque');
	    $partes  = array();
	    $suma    = 0;
	    foreach ($lista as $p) {
	        $forma = isset($p['forma']) ? trim($p['forma']) : '';
	        $monto = isset($p['monto']) ? round((float) $p['monto'], 2) : 0;
	        if (!in_array($forma, $validas)) {
	            return 'PAGO CON VARIAS FORMAS: SELECCIONE LA FORMA DE PAGO DE CADA LINEA';
	        }
	        if ($monto <= 0) {
	            return 'PAGO CON VARIAS FORMAS: EL MONTO DE CADA LINEA DEBE SER MAYOR A 0.00';
	        }
	        $fechad = isset($p['fechad']) ? trim($p['fechad']) : '';
	        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechad)) {
	            $fechad = '';
	        }
	        $partes[] = array(
	            'forma'     => $forma,
	            'monto'     => $monto,
	            'documento' => isset($p['documento']) ? substr(trim($p['documento']), 0, 30) : '',
	            'idbanco'   => isset($p['idbanco']) ? (int) $p['idbanco'] : 0,
	            'fechad'    => $fechad
	        );
	        $suma = $suma + $monto;
	    }

	    if (abs(round($suma, 2) - round((float) $pagado, 2)) >= 0.005) {
	        return 'PAGO CON VARIAS FORMAS: LA SUMA DE LAS FORMAS DE PAGO ('.number_format($suma, 2).
	               ') DEBE SER IGUAL AL MONTO A PAGAR ('.number_format((float) $pagado, 2).')';
	    }

	    // se registra contra una sola emision (asi lo leen el cierre de caja y la factura)
	    $x = $this->bd->query_array('rentas.view_ren_movimiento_emitido',
	        'count(*) as numero, max(id_ren_movimiento) as id_ren_movimiento',
	        'id_par_ciu ='.$this->bd->sqlvalue_inyeccion($id_par_ciu, true).' and carga = 1');
	    if ($x['numero'] != 1) {
	        return 'PAGO CON VARIAS FORMAS: SE PERMITE PARA UNA SOLA EMISION. SELECCIONE SOLO UNA Y COBRE LAS DEMAS POR SEPARADO';
	    }
	    $partes[0]['id_ren_movimiento'] = $x['id_ren_movimiento'];

	    return $partes;
	}

	/*
	Guarda las partes del pago: la primera queda en el pago principal ($id) y las demas
	en filas nuevas. Si el pago ya no es dividido, borra las partes que tuviera.
	*/
	function guardar_partes($id, $id_par_ciu, $fecha_pago, $partes){

	    $this->borrar_partes($id);

	    if (count($partes) == 0) {
	        $this->bd->ejecutar('UPDATE rentas.ren_movimiento_pago SET id_ren_movimiento = NULL
	                              WHERE id_renpago = '.$this->bd->sqlvalue_inyeccion($id, true));
	        return;
	    }

	    $id_ren_movimiento = $partes[0]['id_ren_movimiento'];

	    $this->bd->ejecutar('UPDATE rentas.ren_movimiento_pago
	                            SET monto = '.$this->bd->sqlvalue_inyeccion($partes[0]['monto'], true).',
	                                id_ren_movimiento = '.$this->bd->sqlvalue_inyeccion($id_ren_movimiento, true).'
	                          WHERE id_renpago = '.$this->bd->sqlvalue_inyeccion($id, true));

	    for ($i = 1; $i < count($partes); $i++) {
	        $p = $partes[$i];
	        $fechad = ($p['fechad'] == '') ? 'NULL' : $this->bd->sqlvalue_inyeccion($p['fechad'], true);
	        $sql = 'INSERT INTO rentas.ren_movimiento_pago
	                    (formapago, tipopago, monto, idbanco, cuenta, fecha_pago, sesion, fechad, fcreacion,
	                     id_par_ciu, activo, id_ren_movimiento)
	                VALUES ('.
	                    $this->bd->sqlvalue_inyeccion($p['forma'], true).", 'caja', ".
	                    $this->bd->sqlvalue_inyeccion($p['monto'], true).', '.
	                    $this->bd->sqlvalue_inyeccion($p['idbanco'], true).', '.
	                    $this->bd->sqlvalue_inyeccion($p['documento'], true).', '.
	                    $this->bd->sqlvalue_inyeccion($fecha_pago, true).', '.
	                    $this->bd->sqlvalue_inyeccion($this->sesion, true).', '.
	                    $fechad.', '.
	                    $this->bd->sqlvalue_inyeccion($this->hoy, true).', '.
	                    $this->bd->sqlvalue_inyeccion($id_par_ciu, true).", 'N', ".
	                    $this->bd->sqlvalue_inyeccion($id_ren_movimiento, true).')';
	        $this->bd->ejecutar($sql);
	    }
	}

	// condicion: las otras partes del mismo pago dividido que el pago principal $id_renpago
	function where_partes($id_renpago){
	    return 'id_renpago <> '.$this->bd->sqlvalue_inyeccion($id_renpago, true).' and
	            id_ren_movimiento = (select p.id_ren_movimiento from rentas.ren_movimiento_pago p
	                                  where p.id_renpago = '.$this->bd->sqlvalue_inyeccion($id_renpago, true).')';
	}

	function borrar_partes($id_renpago){
	    $this->bd->ejecutar("DELETE FROM rentas.ren_movimiento_pago
	                          WHERE activo = 'N' and coalesce(reverso,'N') = 'N' and ".$this->where_partes($id_renpago));
	}

	function activar_partes($id_renpago){
	    $this->bd->ejecutar("UPDATE rentas.ren_movimiento_pago SET activo = 'S'
	                          WHERE activo = 'N' and coalesce(reverso,'N') = 'N' and
	                                sesion = ".$this->bd->sqlvalue_inyeccion(trim($this->sesion), true)." and ".$this->where_partes($id_renpago));
	}

	function reversar_partes($id_renpago, $hoy, $time){
	    $this->bd->ejecutar("UPDATE rentas.ren_movimiento_pago
	                            SET reverso = 'S',
	                                hora = ".$this->bd->sqlvalue_inyeccion($time, true).",
	                                fecha_reverso = ".$this->bd->sqlvalue_inyeccion($hoy, true).",
	                                sesion_reverso = ".$this->bd->sqlvalue_inyeccion($this->sesion, true)."
	                          WHERE reverso = 'N' and ".$this->where_partes($id_renpago));
	}
 //----------------
	function anular_datos($id_renpago){

	    // partes del pago con varias formas de pago (antes de borrar el pago principal)
	    $this->bd->ejecutar("DELETE FROM rentas.ren_movimiento_pago WHERE ".$this->where_partes($id_renpago));
	    
	      
	    
	    $sql = " delete from  rentas.ren_movimiento_pago
      			 WHERE   id_renpago =".$this->bd->sqlvalue_inyeccion($id_renpago , true);
	    
	    
	    $this->bd->ejecutar($sql);
	    
	    $sql = " UPDATE rentas.ren_movimiento
        						   SET 	sesion_pago=".$this->bd->sqlvalue_inyeccion('', true).",
                                        id_renpago = 0,
										carga= 0,
                                        estado=".$this->bd->sqlvalue_inyeccion('E', true)."
         						 WHERE id_renpago=".$this->bd->sqlvalue_inyeccion($id_renpago, true) ;
	    
	    
	    $this->bd->ejecutar($sql);
	    
	    
	    $result = '<img src="../../kimages/ksavee.png" align="absmiddle"/>&nbsp;<b>COMPROBANTE REVERTIDO [ '.$id_renpago.' ]</b>';
	    
	    echo $result;
	    
	}
///-------------------------------------------
}
///------------------------------------------------------------------------
///------------------------------------------------------------------------
///------------------------------------------------------------------------
///------------------------------------------------------------------------
///------------------------------------------------------------------------
///------------------------------------------------------------------------

$gestion   = 	new proceso;

//------ poner informacion en los campos del sistema
 

    //------ grud de datos insercion
    if (isset($_POST["action"]))	{
    	
    	$action = $_POST["action"];
    	
    	$id =     $_POST["id_par_ciu"];
    	
    	if ( $action== 'editar'){
    	    
    	    $gestion->edicion($id);
    	    
    	}
    	
    	if ( $action== 'add'){
    	    
    	    $gestion->edicion($id);
    	    
    	}
    	
    	
    	if ( $action== 'aprobacion'){
    	    
    	    $id_renpago = $_POST["id_renpago"];
    	    
    	    $gestion->AprobarComprobante($id,$id_renpago);
    	    
    	}
    	
    }

//---------------------------
    if (isset($_GET["accion"]))	{
        
        $id =     $_GET["id"];
        
        $accion = trim($_GET["accion"]);
        
        if ($accion == 'anular'){
            $gestion->anular_datos($id);
        }else{
            $gestion->Reversar($id);
        }
        
        
    }
?>