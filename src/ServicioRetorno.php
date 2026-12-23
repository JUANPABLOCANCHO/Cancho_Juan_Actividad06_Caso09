<?php
class ServicioRetorno {
    public function __construct(private RepositorioPDO $repo, private int $tolerancia=15) {
        if (!in_array($tolerancia,[15,20],true)) throw new InvalidArgumentException('Tolerancia no valida.');
    }
    public function validarAlcance(array $cuenta,array $r,?string $rol=null): void {
        if ((int)$cuenta['sede_id'] !== (int)$r['sede_id'] || ($rol!==null && $cuenta['rol']!==$rol))
            throw new ErrorCaso('No tiene permiso para esta sede u operacion.',403);
        if ($rol==='encargado' && (int)$cuenta['id']===(int)$r['autor_id'])
            throw new ErrorCaso('No puede decidir sobre su propia solicitud.',403);
        if ($rol==='asistente' && isset($r['autor_id']) && (int)$cuenta['id']!==(int)$r['autor_id'])
            throw new ErrorCaso('Solo el autor puede reenviar la solicitud.',403);
    }
    private function transaccion(callable $operacion): mixed {
        $db=$this->repo->conexion; $db->beginTransaction();
        try { $r=$operacion(); $db->commit(); return $r; }
        catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e instanceof PDOException && in_array((int)($e->errorInfo[1]??0),[1062,1213,1205],true))
                throw new ErrorCaso('Conflicto de escritura. Consulte de nuevo.');
            throw $e;
        }
    }
    private function validarSeries(array $filas,array $origenes,int $sede): array {
        $mapa=[]; foreach ($origenes as $o) $mapa[$o['serie']]=$o;
        $seleccion=[];
        foreach ($filas as $f) {
            $o=$mapa[$f['serie']]??null;
            if (!$o || !(int)$o['pendiente'] || $o['estado']!=='Alquilado' || (int)$o['sede_id']!==$sede)
                throw new ErrorCaso('Serie ajena o no pendiente: '.$f['serie'].'. Tanda rechazada.');
            $seleccion[]=$o;
        }
        return $seleccion;
    }
    public function enviar(int $cuenta,int $contrato,int $id,int $version,string $documento,string $obs,array $filas,string $fecha): int {
        $documento=trim($documento); $obs=trim($obs); $filas=Reglas::detalle($filas); $fecha=Reglas::fecha($fecha);
        if ($documento==='' || strlen($documento)>100 || strlen($obs)>250) throw new ErrorCaso('Documento u observacion incorrectos.');
        return $this->transaccion(function() use($cuenta,$contrato,$id,$version,$documento,$obs,$filas,$fecha) {
            if ($id) { $r=$this->repo->bloquear($id); $contrato=(int)$r['contrato_id']; }
            else {
                $r=$this->repo->fila('SELECT * FROM contrato WHERE id=? FOR UPDATE',[$contrato]);
                if (!$r) throw new ErrorCaso('Contrato no disponible.',404);
            }
            $a=$this->repo->cuenta($cuenta,true); $this->validarAlcance($a,$r,'asistente');
            if ($id && ($r['estado']!=='Por corregir' || (int)$r['version']!==$version)) throw new ErrorCaso('Estado o version no permite reenviar.');
            if (($r['estado_contrato']??$r['estado'])==='Cerrado') throw new ErrorCaso('Contrato cerrado.');
            $this->validarSeries($filas,$this->repo->origenes($contrato,true),(int)$r['sede_id']);
            $v=$id ? $version+1 : 1; $accion=$id?'Reenvio':'Envio';
            if (!$id) {
                $this->repo->guardar("INSERT INTO retorno(contrato_id,autor_id,version,estado) VALUES (?,?,1,'En revision')",[$contrato,$cuenta]);
                $id=(int)$this->repo->conexion->lastInsertId();
            } else $this->repo->guardar("UPDATE retorno SET version=?,estado='En revision' WHERE id=?",[$v,$id]);
            $this->repo->guardarVersion($id,$v,$cuenta,$fecha,$documento,$obs,'En revision',$filas);
            $this->repo->movimiento($id,$cuenta,$fecha,$accion,$v);
            return $id;
        });
    }
    public function corregir(int $cuenta,int $id,int $version,string $motivo,string $fecha): void {
        $motivo=trim($motivo); $fecha=Reglas::fecha($fecha);
        if ($motivo==='' || strlen($motivo)>250) throw new ErrorCaso('Indique el motivo de correccion.');
        $this->transaccion(function() use($cuenta,$id,$version,$motivo,$fecha) {
            $r=$this->repo->bloquear($id); $a=$this->repo->cuenta($cuenta,true); $this->validarAlcance($a,$r,'encargado');
            if ($r['estado']!=='En revision' || (int)$r['version']!==$version) throw new ErrorCaso('Estado o version no permite devolver.');
            [$cab,$filas]=$this->repo->version($id,$version,true); $v=$version+1;
            $this->repo->guardarVersion($id,$v,$cuenta,$fecha,$cab['documento'],$cab['observacion'],'Por corregir',$filas);
            $this->repo->guardar("UPDATE retorno SET version=?,estado='Por corregir' WHERE id=?",[$v,$id]);
            $this->repo->movimiento($id,$cuenta,$fecha,'Correccion',$v,$motivo);
        });
    }
    public function confirmar(int $cuenta,int $id,int $version,string $clave,string $huella,string $fecha): array {
        $a=$this->repo->cuenta($cuenta); $r=$this->repo->expediente($id); $this->validarAlcance($a,$r,'encargado');
        if (!preg_match('/^[a-f0-9]{32,64}$/D',$clave) || !preg_match('/^[a-f0-9]{64}$/D',$huella)) throw new ErrorCaso('Clave o huella incorrecta.');
        $fechaPeticion=$fecha===''?'':Reglas::fecha($fecha);
        $fecha=$fechaPeticion===''?date('Y-m-d H:i:s'):$fechaPeticion;
        return $this->transaccion(function() use($cuenta,$id,$version,$clave,$huella,$fecha,$fechaPeticion) {
            $r=$this->repo->bloquear($id); $a=$this->repo->cuenta($cuenta,true); $this->validarAlcance($a,$r,'encargado');
            // Huella de la peticion: incluye la version, contenido y fecha de control.
            $peticion=hash('sha256',json_encode([$version,$huella,$fechaPeticion],JSON_THROW_ON_ERROR));
            $previa=$this->repo->buscarClave($clave);
            if ($previa) {
                if ((int)$previa['cuenta_id']!==$cuenta || (int)$previa['retorno_id']!==$id || !hash_equals($previa['huella'],$peticion))
                    throw new ErrorCaso('Clave reutilizada con otros datos.');
                return ['id'=>(int)$previa['id'],'total'=>(int)$previa['total_centimos'],'resultado'=>$previa['resultado'],'reintento'=>true];
            }
            if ((int)$r['version']!==$version || $r['estado']!=='En revision') throw new ErrorCaso('Version antigua o expediente ya decidido.');
            if ($r['estado_contrato']!=='Abierto') throw new ErrorCaso('Contrato cerrado.');
            [$cab,$filas]=$this->repo->version($id,$version,true);
            if (!hash_equals(Reglas::huella($version,$cab,$filas),$huella)) throw new ErrorCaso('Contenido de la solicitud cambiado.');
            $filas=Reglas::detalle($filas);
            $origenes=$this->repo->origenes((int)$r['contrato_id'],true);
            $seleccion=$this->validarSeries($filas,$origenes,(int)$r['sede_id']);
            $pendientes=0; foreach($origenes as $o) $pendientes+=(int)$o['pendiente'];
            $resultado=$pendientes===count($filas)?'Cerrado':'Abierto';
            $total=0; $recargos=[];
            foreach($filas as $f) { $recargos[]=Reglas::recargo($r['vence'],$f['fecha_retorno'],$this->tolerancia); }
            $total=array_sum($recargos);
            // Primera escritura; una falla posterior revierte tambien la clave.
            $this->repo->guardar('INSERT INTO confirmacion(retorno_id,cuenta_id,clave,huella,version_origen,fecha,total_centimos,resultado) VALUES (?,?,?,?,?,?,?,?)',[$id,$cuenta,$clave,$peticion,$version,$fecha,$total,$resultado]);
            $comprobante=(int)$this->repo->conexion->lastInsertId();
            foreach($filas as $i=>$f) {
                $o=$seleccion[$i]; $estado=$f['condicion']==='Danado'?'Revision':'Disponible';
                $this->repo->guardar('INSERT INTO devolucion(confirmacion_id,origen_id,fecha_retorno,estado_equipo,descripcion,recargo_centimos) VALUES (?,?,?,?,?,?)',[$comprobante,$o['id'],$f['fecha_retorno'],$estado,$f['descripcion'],$recargos[$i]]);
                $this->repo->guardar('UPDATE contrato_equipo SET pendiente=0 WHERE id=?',[$o['id']]);
                $this->repo->guardar('UPDATE equipo SET estado=? WHERE id=?',[$estado,$o['equipo_id']]);
            }
            $v=$version+1;
            $this->repo->guardarVersion($id,$v,$cuenta,$fecha,$cab['documento'],$cab['observacion'],'Confirmado',$filas);
            $this->repo->guardar("UPDATE retorno SET version=?,estado='Confirmado' WHERE id=?",[$v,$id]);
            $this->repo->guardar('UPDATE contrato SET estado=? WHERE id=?',[$resultado,$r['contrato_id']]);
            $this->repo->movimiento($id,$cuenta,$fecha,'Confirmacion',$v);
            return ['id'=>$comprobante,'total'=>$total,'resultado'=>$resultado,'reintento'=>false];
        });
    }
}
