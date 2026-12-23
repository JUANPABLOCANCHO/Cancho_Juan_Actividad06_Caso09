<?php
abstract class Reporte {
    public function __construct(protected RepositorioPDO $repo) {}
    public function filtrar(int $id,int $sede,string $desde,string $hasta): array {
        $a=$this->repo->cuenta($id);
        if ($a['rol']!=='auditoria' || (int)$a['sede_id']!==$sede) throw new ErrorCaso('Reporte fuera de su ambito.',403);
        Reglas::fecha($desde.' 00:00:00'); Reglas::fecha($hasta.' 00:00:00');
        if ($desde>$hasta) throw new ErrorCaso('Rango de fechas incorrecto.');
        return $this->repo->resumen($id,$sede,$desde,$hasta);
    }
    public static function totales(array $filas): array {
        return [array_sum(array_column($filas,'equipos')),array_sum(array_column($filas,'recargo_centimos'))];
    }
    abstract public function renderizar(array $filas): string;
}
class ReporteHTML extends Reporte {
    public function renderizar(array $filas): string {
        $html='<table><thead><tr><th>Sede</th><th>Fecha</th><th>Estado de retorno</th><th>Equipos</th><th>Recargo (S/)</th></tr></thead><tbody>';
        foreach($filas as $f) {
            $html.='<tr>';
            foreach([$f['sede'],$f['fecha'],$f['estado'],$f['equipos'],number_format($f['recargo_centimos']/100,2,'.','')] as $v) $html.='<td>'.htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8').'</td>';
            $html.='</tr>';
        }
        [$n,$s]=self::totales($filas);
        return $html.'<tr class="total"><td colspan="3">Total</td><td>'.$n.'</td><td>'.number_format($s/100,2,'.','').'</td></tr></tbody></table>';
    }
}
class ReporteCSV extends Reporte {
    public function renderizar(array $filas): string {
        $fp=fopen('php://temp','r+'); fputcsv($fp,['sede','fecha','estado','equipos','recargo_soles'],',','"','');
        foreach($filas as $f) fputcsv($fp,[$f['sede'],$f['fecha'],$f['estado'],$f['equipos'],number_format($f['recargo_centimos']/100,2,'.','')],',','"','');
        [$n,$s]=self::totales($filas); fputcsv($fp,['TOTAL','','',$n,number_format($s/100,2,'.','')],',','"','');
        rewind($fp); $texto=stream_get_contents($fp); fclose($fp); return $texto;
    }
}
