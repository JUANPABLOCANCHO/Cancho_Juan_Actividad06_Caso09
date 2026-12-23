# Casos de uso - Retorno

```mermaid
flowchart LR
    A[Asistente]
    E[Encargado]
    U[Auditoria]
    subgraph Sistema[Retorno de equipos]
        C1([CU01 Consultar expediente])
        C2([CU02 Enviar o reenviar])
        C3([CU03 Registrar retorno])
        C4([CU04 Devolver para correccion])
        C5([CU05 Consultar resumen])
        C6([CU06 Verificar permisos])
        C7([CU07 Exportar CSV])
        B1[Contrato abierto]
        B2[Contrato cerrado]
        C2 -. include .-> C6
        C3 -. include .-> C6
        C4 -. include .-> C6
        C7 -. extend .-> C5
        C3 -->|Faltan series| B1
        C3 -->|Ultima serie| B2
    end
    A --> C1
    A --> C2
    E --> C1
    E --> C3
    E --> C4
    U --> C1
    U --> C5
    U --> C7
```

Las consultas se limitan a la sede de la cuenta. El encargado no puede decidir sobre solicitudes propias; el asistente autor puede reenviar una solicitud devuelta.
