<?php
class ErrorCaso extends RuntimeException {
    public function __construct(string $mensaje, int $codigo = 409) { parent::__construct($mensaje, $codigo); }
}
class Reglas {
    public static function fecha(string $valor): string {
        $valor = str_replace('T',' ',trim($valor));
        if (strlen($valor) === 16) $valor .= ':00';
        $f = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $valor);
        if (!$f || $f->format('Y-m-d H:i:s') !== $valor || substr($valor,0,4) < '1000')
            throw new ErrorCaso('Fecha u hora incorrecta.');
        return $valor;
    }
    public static function recargo(string $vence, string $retorno, int $tolerancia = 15): int {
        $limite = strtotime(self::fecha($vence)) + $tolerancia * 60;
        $segundos = max(0, strtotime(self::fecha($retorno)) - $limite);
        return intdiv($segundos + 3599, 3600) * 1200;
    }
    public static function detalle(array $filas): array {
        if (!$filas || count($filas)>50) throw new ErrorCaso('Ingrese de 1 a 50 series.');
        $series=[]; $salida=[];
        foreach ($filas as $f) {
            $serie = strtoupper(trim((string)($f['serie']??'')));
            $condicion = (string)($f['condicion']??'');
            $descripcion = trim((string)($f['descripcion']??''));
            if (!preg_match('/^[A-Z0-9-]{1,30}$/D',$serie) || isset($series[$serie]))
                throw new ErrorCaso('Serie invalida o repetida: '.$serie);
            if (!in_array($condicion,['Conforme','Danado'],true) || strlen($descripcion)>250 || ($condicion==='Danado' && $descripcion===''))
                throw new ErrorCaso('Indique la condicion y describa el dano de '.$serie.'.');
            $series[$serie]=true;
            $salida[]=['serie'=>$serie,'fecha_retorno'=>self::fecha((string)($f['fecha_retorno']??'')), 'condicion'=>$condicion,'descripcion'=>$descripcion];
        }
        return $salida;
    }
    public static function huella(int $version, array $cabecera, array $filas): string {
        return hash('sha256',json_encode([$version,$cabecera['documento'],$cabecera['observacion'],self::detalle($filas)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
}
