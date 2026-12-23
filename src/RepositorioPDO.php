<?php
interface Repositorio {
    public function bloquear(int $id): array;
    public function buscarClave(string $clave): ?array;
    public function guardar(string $sql,array $datos=[]): int;
}
class RepositorioPDO implements Repositorio {
    public function __construct(public PDO $conexion) {}
    public function filas(string $sql, array $datos=[]): array {
        $s=$this->conexion->prepare($sql); $s->execute($datos); return $s->fetchAll();
    }
    public function fila(string $sql, array $datos=[]): ?array { return $this->filas($sql,$datos)[0]??null; }
    public function guardar(string $sql,array $datos=[]): int {
        $s=$this->conexion->prepare($sql); $s->execute($datos); return $s->rowCount();
    }
    public function cuenta(int $id,bool $bloquear=false): array {
        $c=$this->fila('SELECT id,usuario,rol,sede_id FROM cuenta WHERE id=?'.($bloquear?' FOR UPDATE':''),[$id]);
        if (!$c) throw new ErrorCaso('Cuenta no autorizada.',403); return $c;
    }
    public function expediente(int $id): array {
        $r=$this->fila('SELECT r.*,c.sede_id,c.codigo,c.cliente,c.documento AS documento_origen,c.vence,c.estado AS estado_contrato FROM retorno r JOIN contrato c ON c.id=r.contrato_id WHERE r.id=?',[$id]);
        if (!$r) throw new ErrorCaso('Expediente no disponible.',404); return $r;
    }
    public function bloquear(int $id): array {
        // Se bloquea primero el contrato compartido por todas sus tandas.
        $r=$this->expediente($id);
        $this->fila('SELECT id FROM contrato WHERE id=? FOR UPDATE',[$r['contrato_id']]);
        $this->fila('SELECT id FROM retorno WHERE id=? FOR UPDATE',[$id]);
        // Lectura bloqueante para no usar una instantanea anterior a la espera.
        return $this->fila('SELECT r.*,c.sede_id,c.codigo,c.cliente,c.documento AS documento_origen,c.vence,c.estado AS estado_contrato FROM retorno r JOIN contrato c ON c.id=r.contrato_id WHERE r.id=? FOR UPDATE',[$id]);
    }
    public function buscarClave(string $clave): ?array {
        return $this->fila('SELECT * FROM confirmacion WHERE clave=? FOR UPDATE',[$clave]);
    }
    public function version(int $id,int $v,bool $bloqueo=false): array {
        $s=$bloqueo?' FOR UPDATE':'';
        $cab=$this->fila('SELECT * FROM retorno_version WHERE retorno_id=? AND version=?'.$s,[$id,$v]);
        if (!$cab) throw new ErrorCaso('Version no encontrada.');
        $filas=$this->filas('SELECT serie,fecha_retorno,condicion,descripcion FROM detalle_solicitud WHERE retorno_id=? AND version=? ORDER BY renglon'.$s,[$id,$v]);
        return [$cab,$filas];
    }
    public function guardarVersion(int $id,int $v,int $cuenta,string $fecha,string $documento,string $obs,string $estado,array $filas): void {
        $this->guardar('INSERT INTO retorno_version VALUES (?,?,?,?,?,?,?)',[$id,$v,$cuenta,$fecha,$documento,$obs,$estado]);
        foreach ($filas as $i=>$f) $this->guardar('INSERT INTO detalle_solicitud VALUES (?,?,?,?,?,?,?)',[$id,$v,$i+1,$f['serie'],$f['fecha_retorno'],$f['condicion'],$f['descripcion']]);
    }
    public function movimiento(int $id,int $cuenta,string $fecha,string $accion,int $v,string $motivo=''): void {
        $this->guardar('INSERT INTO movimiento(retorno_id,cuenta_id,fecha,accion,version,motivo) VALUES (?,?,?,?,?,?)',[$id,$cuenta,$fecha,$accion,$v,$motivo]);
    }
    public function origenes(int $contrato,bool $bloqueo=false): array {
        return $this->filas('SELECT o.id,o.pendiente,e.id AS equipo_id,e.serie,e.nombre,e.estado,e.sede_id FROM contrato_equipo o JOIN equipo e ON e.id=o.equipo_id WHERE o.contrato_id=? ORDER BY e.id'.($bloqueo?' FOR UPDATE':''),[$contrato]);
    }
    public function resumen(int $cuenta,int $sede,string $desde,string $hasta): array {
        $s=$this->conexion->prepare('CALL resumen_local(?,?,?,?)'); $s->execute([$cuenta,$sede,$desde,$hasta]);
        $filas=$s->fetchAll(); $s->closeCursor(); return $filas;
    }
}
