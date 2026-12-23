# Clases - Retorno de equipos

```mermaid
classDiagram
    class Controlador {
        +ejecutar()
    }
    class ServicioRetorno {
        +validarAlcance()
        +enviar()
        +corregir()
        +confirmar()
    }
    class Repositorio {
        <<interface>>
        +bloquear(id)
        +buscarClave(clave)
        +guardar(sql, datos)
    }
    class RepositorioPDO {
        +PDO conexion
        +filas(sql, datos)
        +version(id, v)
        +origenes(contrato)
    }
    class Reglas {
        +recargo(vence, retorno, tolerancia)$
        +detalle(filas)$
        +huella(version, cabecera, filas)$
    }
    class Reporte {
        <<abstract>>
        +filtrar(cuenta, sede, desde, hasta)
        +renderizar(filas)*
    }
    class ReporteHTML
    class ReporteCSV
    Controlador --> ServicioRetorno
    Controlador --> Reporte
    ServicioRetorno --> RepositorioPDO
    ServicioRetorno --> Reglas
    Repositorio <|.. RepositorioPDO
    Reporte --> RepositorioPDO
    Reporte <|-- ReporteHTML
    Reporte <|-- ReporteCSV
```

Entidades persistidas (tablas MySQL; no son clases PHP adicionales):

```mermaid
erDiagram
    SEDE ||--o{ CUENTA : asigna
    SEDE ||--o{ CONTRATO : pertenece
    SEDE ||--o{ EQUIPO : ubica
    CONTRATO ||--o{ CONTRATO_EQUIPO : incluye
    EQUIPO ||--o{ CONTRATO_EQUIPO : alquila
    CONTRATO ||--o{ RETORNO : tiene
    CUENTA ||--o{ RETORNO : prepara
    RETORNO ||--|{ RETORNO_VERSION : conserva
    RETORNO_VERSION ||--|{ DETALLE_SOLICITUD : contiene
    RETORNO_VERSION ||--o{ MOVIMIENTO : registra
    CUENTA ||--o{ MOVIMIENTO : ejecuta
    RETORNO ||--o| CONFIRMACION : confirma
    CUENTA ||--o{ CONFIRMACION : decide
    CONFIRMACION ||--|{ DEVOLUCION : registra
    CONTRATO_EQUIPO ||--o| DEVOLUCION : origina
```

`UNIQUE(clave)` evita confirmar dos veces la misma clave; `UNIQUE(retorno_id)` impide dos comprobantes para el mismo expediente y `UNIQUE(origen_id)` impide devolver dos veces la misma serie del contrato. Se complementan con bloqueos y versión vigente.
