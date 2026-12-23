<?php
class Controlador {
    private ServicioRetorno $servicio;
    public function __construct(private RepositorioPDO $repo,private array $config) {
        $this->servicio=new ServicioRetorno($repo,(int)$config['tolerancia']);
    }
    private function redirigir(string $url='index.php'): never { header('Location: '.$url,true,303); exit; }
    private function fechaControl(): string {
        $valor=$this->config['reloj_prueba']?($_POST['fecha_control']??''):'';
        return Reglas::fecha($valor!==''?(string)$valor:date('Y-m-d H:i:s'));
    }
    private function detalleFormulario(): array {
        $filas=[];
        foreach (($_POST['serie']??[]) as $i=>$serie) {
            if (trim((string)$serie)==='') continue;
            $filas[]=['serie'=>$serie,'fecha_retorno'=>$_POST['fecha_retorno'][$i]??'', 'condicion'=>$_POST['condicion'][$i]??'', 'descripcion'=>$_POST['descripcion'][$i]??''];
        }
        return $filas;
    }
    public function ejecutar(): void {
        $_SESSION['csrf']??=bin2hex(random_bytes(32));
        $error=''; $mensaje=$_SESSION['mensaje']??''; unset($_SESSION['mensaje']);
        $cuenta=null; $detalle=null; $lista=[]; $contratos=[]; $reporte=null;
        try {
            if ($_SERVER['REQUEST_METHOD']==='POST') {
                if (!is_string($_POST['csrf']??null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) throw new ErrorCaso('Solicitud no autorizada.',403);
                $accion=$_POST['accion']??'';
                if ($accion==='login') {
                    $c=$this->repo->fila('SELECT id,clave_hash FROM cuenta WHERE usuario=?',[(string)($_POST['usuario']??'')]);
                    if (!$c || !password_verify((string)($_POST['clave_usuario']??''),$c['clave_hash'])) throw new ErrorCaso('Usuario o clave incorrectos.',401);
                    session_regenerate_id(true); $_SESSION['cuenta']=(int)$c['id']; $_SESSION['csrf']=bin2hex(random_bytes(32)); $this->redirigir();
                }
                if (!isset($_SESSION['cuenta'])) throw new ErrorCaso('Inicie sesion.',403);
                if ($accion==='salir') { $_SESSION=[]; session_destroy(); $this->redirigir(); }
                $id=(int)($_POST['id']??0); $version=(int)($_POST['version']??0); $actor=(int)$_SESSION['cuenta'];
                if ($accion==='enviar') {
                    $id=$this->servicio->enviar($actor,(int)($_POST['contrato']??0),$id,$version,(string)($_POST['documento']??''),(string)($_POST['observacion']??''),$this->detalleFormulario(),$this->fechaControl());
                    $_SESSION['mensaje']='Solicitud enviada a revision.';
                } elseif ($accion==='corregir') {
                    $this->servicio->corregir($actor,$id,$version,(string)($_POST['motivo']??''),$this->fechaControl());
                    $_SESSION['mensaje']='Solicitud devuelta para correccion.';
                } elseif ($accion==='confirmar') {
                    $r=$this->servicio->confirmar($actor,$id,$version,(string)($_POST['clave']??''),(string)($_POST['huella']??''),$this->config['reloj_prueba']?(string)($_POST['fecha_control']??''):'');
                    $_SESSION['mensaje']=($r['reintento']?'Comprobante original recuperado. ':'Retorno registrado. ').'Comprobante #'.$r['id'].'; contrato '.$r['resultado'].'.';
                } else throw new ErrorCaso('Accion no disponible.',400);
                $this->redirigir('index.php?id='.$id);
            }
        } catch (ErrorCaso $e) { http_response_code($e->getCode()); $error=$e->getMessage().' (HTTP '.$e->getCode().')'; }
        catch (Throwable $e) { error_log((string)$e); http_response_code(500); $error='No se pudo guardar. Operacion revertida. (HTTP 500)'; }
        // Solo se muestran datos autorizados, incluso despues de un POST rechazado.
        try {
            if (isset($_SESSION['cuenta'])) {
                $cuenta=$this->repo->cuenta((int)$_SESSION['cuenta']); $sede=(int)$cuenta['sede_id'];
                $cuenta['sede']=$this->repo->fila('SELECT nombre FROM sede WHERE id=?',[$sede])['nombre'];
                $lista=$this->repo->filas('SELECT r.id,r.estado,r.version,c.codigo,c.cliente,a.usuario AS autor FROM retorno r JOIN contrato c ON c.id=r.contrato_id JOIN cuenta a ON a.id=r.autor_id WHERE c.sede_id=? ORDER BY r.id',[$sede]);
                if ($cuenta['rol']==='asistente') $contratos=$this->repo->filas("SELECT id,codigo,cliente,vence FROM contrato WHERE sede_id=? AND estado='Abierto' ORDER BY codigo",[$sede]);
                $id=(int)($_GET['id']??$_POST['id']??0);
                if ($id) {
                    $r=$this->repo->expediente($id); $this->servicio->validarAlcance($cuenta,$r);
                    [$cab,$filas]=$this->repo->version($id,(int)$r['version']);
                    $detalle=['r'=>$r,'cab'=>$cab,'filas'=>$filas,'huella'=>Reglas::huella((int)$r['version'],$cab,$filas),
                        'origenes'=>$this->repo->origenes((int)$r['contrato_id']),
                        'versiones'=>$this->repo->filas('SELECT v.*,a.usuario FROM retorno_version v JOIN cuenta a ON a.id=v.cuenta_id WHERE retorno_id=? ORDER BY version',[$id]),
                        'historial'=>$this->repo->filas('SELECT m.*,a.usuario FROM movimiento m JOIN cuenta a ON a.id=m.cuenta_id WHERE retorno_id=? ORDER BY m.id',[$id]),
                        'confirmacion'=>$this->repo->fila('SELECT * FROM confirmacion WHERE retorno_id=?',[$id]),
                        'resultado'=>$this->repo->filas('SELECT e.serie,d.* FROM devolucion d JOIN confirmacion f ON f.id=d.confirmacion_id JOIN contrato_equipo o ON o.id=d.origen_id JOIN equipo e ON e.id=o.equipo_id WHERE f.retorno_id=? ORDER BY d.id',[$id])];
                    foreach($detalle['versiones'] as &$v) { [, $v['filas']]=$this->repo->version($id,(int)$v['version']); } unset($v);
                }
                if (isset($_GET['reporte']) || isset($_GET['csv'])) {
                    $desde=(string)($_GET['desde']??'2026-12-22'); $hasta=(string)($_GET['hasta']??'2026-12-22'); $s=(int)($_GET['sede']??$sede);
                    $renderer=isset($_GET['csv'])?new ReporteCSV($this->repo):new ReporteHTML($this->repo);
                    $filas=$renderer->filtrar((int)$cuenta['id'],$s,$desde,$hasta);
                    if (isset($_GET['csv'])) {
                        header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="resumen-retornos.csv"'); echo $renderer->renderizar($filas); exit;
                    }
                    $reporte=$renderer->renderizar($filas);
                }
            } elseif (isset($_GET['id']) || isset($_GET['csv']) || isset($_GET['reporte'])) throw new ErrorCaso('Inicie sesion.',403);
        } catch (ErrorCaso $e) { http_response_code($e->getCode()); $error=$e->getMessage().' (HTTP '.$e->getCode().')'; }
        catch (Throwable $e) { error_log((string)$e); http_response_code(500); $error='No se pudo consultar. (HTTP 500)'; }
        $config=$this->config;
        require __DIR__.'/../vistas/panel.php';
    }
}
