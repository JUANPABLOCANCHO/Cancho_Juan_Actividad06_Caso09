# Secuencia - Confirmar retorno

```mermaid
sequenceDiagram
    participant N as Navegador
    participant C as Controlador
    participant S as ServicioRetorno
    participant R as RepositorioPDO
    participant M as MySQL
    N->>C: POST id, version, clave, huella
    C->>S: confirmar(cuenta, solicitud)
    S->>R: cuenta y expediente
    R->>M: Leer sede y autor
    break Rol, sede o autor sin permiso
        S-->>C: 403 sin cambios
        C-->>N: Acceso denegado
    end
    S->>M: BEGIN
    S->>R: bloquear(id)
    R->>M: FOR UPDATE contrato y retorno
    S->>R: Releer cuenta y buscarClave
    break Misma clave y peticion
        S->>M: COMMIT sin nuevas escrituras
        S-->>C: Comprobante original
        C-->>N: 303
    end
    S->>R: Version y origenes vigentes
    R->>M: FOR UPDATE detalle y equipos
    break Clave cambiada, version antigua o serie invalida
        S->>M: ROLLBACK
        C-->>N: 409
    end
    alt Faltan series
        S->>R: Contrato Abierto
    else Ultima serie
        S->>R: Contrato Cerrado
    end
    S->>R: Guardar confirmacion, detalle, version e historial
    R->>M: INSERT y UPDATE
    alt Falla de escritura
        S->>M: ROLLBACK
        C-->>N: 500
    else Exito
        S->>M: COMMIT
        C-->>N: 303 consultar resultado
    end
```

El bloqueo del contrato se toma antes de revisar las series pendientes. Se vuelve a validar la cuenta dentro de la transacción. La clave confirmada se revisa antes de la versión para permitir el reintento idéntico.
